<?php
namespace App\Controllers;

class UserController extends BaseController
{
    public function index()
    {
        if (!$this->hasRole(2)) return $this->forbidden();
        // Account and guardian contacts are available only to Super Admins.
        $users = \Config\Database::connect()->table('users')
            ->select('id, name, role_id AS role, access_disabled, is_locked, registration_status, created_at')
            ->select("CASE WHEN role_id = 0 THEN student_id END AS student_id,
                CASE WHEN role_id = 0 THEN grade_level END AS grade_level,
                CASE WHEN role_id = 0 THEN section END AS section,
                CASE WHEN role_id = 0 THEN adviser_name END AS adviser_name,
                CASE WHEN role_id = 0 THEN parent_phone END AS parent_phone,
                CASE WHEN role_id = 0 THEN parent_email END AS parent_email,
                CASE WHEN role_id = 0 THEN SUBSTR(lrn, -4) END AS lrn_suffix,
                CASE WHEN role_id <> 0 THEN phone END AS phone,
                CASE WHEN role_id <> 0 THEN email END AS email", false)
            ->orderBy('role_id', 'DESC')->orderBy('name')->get()->getResultArray();
        return view('manage_accounts', ['users' => $users]);
    }

    public function create()
    {
        if (!$this->hasRole(2)) return $this->forbidden();
        return $this->save();
    }

    public function update($id)
    {
        if (!$this->hasRole(2)) return $this->forbidden();
        return $this->save((int) $id);
    }

    private function save(?int $id = null)
    {
        $db = \Config\Database::connect();
        $old = $id ? $db->table('users')->where('id', $id)->get()->getRowArray() : null;
        if ($id && !$old) return $this->response->setStatusCode(404);
        $name = trim((string) $this->request->getPost('name'));
        if ($old && (int) $old['role_id'] === 0) $name = $old['name'];
        $rawRole = (string) $this->request->getPost('role');
        $password = (string) $this->request->getPost('passcode');
        if (!in_array($rawRole, ['0', '1', '2', '3'], true) || $name === '' || mb_strlen($name) > 255) {
            return $this->saveFailure($id, 'Enter a valid account name and role.');
        }
        $role = (int) $rawRole;
        $email = $this->request->getPost($role === 0 ? 'parent_email' : 'email');
        $phone = $this->request->getPost($role === 0 ? 'parent_phone' : 'phone');
        if (($email !== null && !is_string($email)) || ($phone !== null && !is_string($phone))) {
            return $this->saveFailure($id, 'Enter a valid email and mobile number.');
        }
        $email = trim($email ?? '');
        $rawPhone = trim($phone ?? '');
        $phone = self::normalizePhone($rawPhone);
        $existingStaffPhoneUnchanged = $old !== null && $role !== 0 && $rawPhone !== ''
            && trim((string) ($old['phone'] ?? '')) === $rawPhone;
        if ($email !== '' && (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            return $this->saveFailure($id, 'Enter a valid contact email or leave it blank.');
        }
        if ($rawPhone !== '' && !$existingStaffPhoneUnchanged && !self::isValidPhMobile($phone)) {
            return $this->saveFailure($id, 'Enter a Philippine mobile number such as 09123456789 or +639123456789, or leave it blank.');
        }
        if ($existingStaffPhoneUnchanged) {
            $phone = $rawPhone;
        }
        $removeEmail = $this->request->getPost($role === 0 ? 'remove_parent_email' : 'remove_email');
        $removePhone = $this->request->getPost($role === 0 ? 'remove_parent_phone' : 'remove_phone');
        if (!in_array($removeEmail, [null, '0', '1'], true) || !in_array($removePhone, [null, '0', '1'], true)
            || ($removeEmail === '1' && $email !== '') || ($removePhone === '1' && $rawPhone !== '')) {
            return $this->saveFailure($id, 'Choose either a replacement contact or removal.');
        }
        $removeEmail = $removeEmail === '1';
        $removePhone = $removePhone === '1';
        if ($id === null || $password !== '') {
            if (strlen($password) < 8 || strlen($password) > 72
                || !preg_match('/[A-Z]/', $password)
                || !preg_match('/[a-z]/', $password)
                || !preg_match('/[0-9]/', $password)
                || !preg_match('/[\W_]/', $password)) {
                return $this->saveFailure($id, 'Use 8–72 characters with at least one uppercase letter, lowercase letter, number, and special character.');
            }
        }
        if ($id === (int) session()->get('user_id') && $role !== 2) {
            return $this->saveFailure($id, 'You cannot demote your own account.');
        }
        $duplicate = $db->table('users')->where('name', $name);
        if ($id) $duplicate->where('id !=', $id);
        if ($duplicate->countAllResults()) {
            return $this->saveFailure($id, 'Account name already exists.');
        }
        $data = ['name' => $name, 'role_id' => $role, 'remember_token' => null,
            'auth_version' => (int) ($old['auth_version'] ?? 0) + 1];
        if ($password !== '') $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
        if (!$old || (int) $old['role_id'] !== $role) {
            $data['registration_status'] = $role === 0 ? 'pending' : 'approved';
            $data['is_active'] = $role === 0 ? 0 : 1;
        }
        // Inspect table metadata before opening any transaction so SHOW COLUMNS never runs inside a lock.
        $userFields = [];
        try {
            $userFields = $db->getFieldNames('users');
        } catch (\Throwable $e) {
            log_message('warning', 'Unable to inspect users columns before account save: {message}', ['message' => $e->getMessage()]);
        }
        if (in_array('role', $userFields, true)) {
            $data['role'] = $role;
        }
        $timestampData = $id
            ? (in_array('updated_at', $userFields, true) ? ['updated_at' => \App\Libraries\ManilaTime::now()] : [])
            : (in_array('created_at', $userFields, true) ? ['created_at' => \App\Libraries\ManilaTime::now()] : []);

        $inTransaction = false;
        try {
            \App\Libraries\ManilaTime::syncDatabaseSession($db);
            $inTransaction = (bool) $db->transBegin();
            // Read the same account under lock so simultaneous edits use current contacts.
            $saved = $old;
            if ($id && $db->DBDriver === 'MySQLi') {
                $lockedQuery = $db->query('SELECT * FROM users WHERE id = ? FOR UPDATE', [$id]);
                if ($lockedQuery === false) {
                    $dbErr = $db->error();
                    throw new \RuntimeException('Account lock query failed: ' . ($dbErr['message'] ?? 'unknown error'));
                }
                $saved = $lockedQuery->getRowArray();
                if (!$saved || (int) $saved['auth_version'] !== (int) $old['auth_version']) {
                    $this->safeRollback($db, $inTransaction);
                    return $this->saveFailure($id, 'This account changed. Review its details and try again.');
                }
            }
            $emailField = $role === 0 ? 'parent_email' : 'email';
            $phoneField = $role === 0 ? 'parent_phone' : 'phone';
            $savedEmailRaw = trim((string) ($saved[$emailField] ?? ''));
            $savedPhoneRaw = trim((string) ($saved[$phoneField] ?? ''));
            $finalEmail = $removeEmail ? '' : ($email !== '' ? $email : $savedEmailRaw);
            $finalPhone = $removePhone ? '' : ($rawPhone !== '' ? $phone : $savedPhoneRaw);
            $validEmail = $finalEmail !== '' && filter_var($finalEmail, FILTER_VALIDATE_EMAIL) !== false;
            $validPhone = self::isValidPhMobile(self::normalizePhone($finalPhone));
            if (($role === 0 && !$validEmail && !$validPhone) || ($role !== 0 && !$validEmail)) {
                $this->safeRollback($db, $inTransaction);
                return $this->saveFailure($id, $role === 0
                    ? 'Keep at least one valid parent or guardian phone number or email.'
                    : 'A valid staff email is required for OTP verification.');
            }
            $normalizedSavedPhone = self::isValidPhMobile(self::normalizePhone($savedPhoneRaw))
                ? self::normalizePhone($savedPhoneRaw)
                : $savedPhoneRaw;
            $normalizedFinalPhone = self::isValidPhMobile(self::normalizePhone($finalPhone))
                ? self::normalizePhone($finalPhone)
                : $finalPhone;
            $contactsChanged = strcasecmp($finalEmail, $savedEmailRaw) !== 0
                || $normalizedFinalPhone !== $normalizedSavedPhone;
            if ($id && $role === 0 && $contactsChanged && $db->table('guardian_consents')
                ->where('user_id', $id)->where('response', 'accepted')->countAllResults()) {
                $this->safeRollback($db, $inTransaction);
                return $this->saveFailure($id, 'This student has a verified guardian contact. Refer any changes to the Guidance Office.');
            }
            if ($removeEmail || $email !== '') $data[$emailField] = $removeEmail ? null : $email;
            if ($removePhone || $rawPhone !== '') $data[$phoneField] = $removePhone ? null : $phone;
            if ($role === 0 && ((!$id) || ((int) ($saved['role_id'] ?? -1) !== 0 && empty($saved['student_id'])))) {
                $data['student_id'] = self::generateUniqueStudentId($db);
            }
            if ($id) {
                $updated = $db->table('users')->where('id', $id)->update($data + $timestampData);
                if (!$updated) {
                    $dbErr = $db->error();
                    throw new \RuntimeException('Account update failed: ' . ($dbErr['message'] ?? 'unknown error'));
                }
            } else {
                $inserted = $db->table('users')->insert($data + $timestampData);
                if (!$inserted) {
                    $dbErr = $db->error();
                    throw new \RuntimeException('Account insert failed: ' . ($dbErr['message'] ?? 'unknown error'));
                }
                $id = (int) $db->insertID();
                if ($id < 1) throw new \RuntimeException('Account ID not generated');
            }
            if ($inTransaction && (!$db->transStatus() || !$db->transCommit())) {
                $dbErr = $db->error();
                throw new \RuntimeException('Account transaction commit failed: ' . ($dbErr['message'] ?? 'unknown error'));
            }
            $inTransaction = false;
            $this->logAudit(!$old ? 'CREATE_USER' : ((int) $old['role_id'] !== $role ? 'ROLE_CHANGED' : ($password !== '' ? 'PASSWORD_RESET' : 'UPDATE_USER')), 'user', $id);
            if ($old && $contactsChanged) {
                $this->logAudit($removeEmail || $removePhone ? 'CONTACTS_REMOVED' : 'CONTACTS_UPDATED', 'user', $id);
            }
            if ($id === (int) session()->get('user_id')) session()->set('auth_version', $data['auth_version']);
            $successMessage = $role === 0
                ? 'Student account saved. New student accounts require counselor approval.'
                : 'Account saved.';
            return redirect()->to('/admin/users')->with('success', $successMessage);
        } catch (\Throwable $e) {
            $this->safeRollback($db, $inTransaction);
            $dbErr = [];
            try {
                $dbErr = $db->error();
            } catch (\Throwable) {
            }
            log_message('error', 'Account save failed for user {id}: {message} (DB {code}: {db_message}) at {file}:{line}', [
                'id' => $id ?? 'new',
                'message' => $e->getMessage(),
                'code' => $dbErr['code'] ?? 0,
                'db_message' => $dbErr['message'] ?? '',
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
            ]);
            return $this->saveFailure($id, 'Account could not be saved.');
        }
    }

    private function saveFailure(?int $id, string $message)
    {
        $redirect = redirect()->to('/admin/users')->with('error', $message);
        if ($id === null) {
            $safeOld = [];
            foreach (['name', 'role', 'parent_phone', 'parent_email', 'phone', 'email'] as $field) {
                $value = $this->request->getPost($field);
                if (is_string($value)) {
                    $safeOld[$field] = trim($value);
                }
            }
            $redirect->with('create_form_open', true)->with('create_old', $safeOld);
        }
        return $redirect;
    }

    private function safeRollback($db, bool $inTransaction): void
    {
        if (!$inTransaction) {
            return;
        }
        try {
            $db->transRollback();
        } catch (\Throwable $rollbackError) {
            log_message('warning', 'Account save rollback skipped: {message}', ['message' => $rollbackError->getMessage()]);
        }
    }

    private static function normalizePhone(string $raw): string
    {
        $clean = preg_replace('/[\s()\-.\x{00A0}\x{200B}-\x{200F}\x{2010}-\x{2015}\x{2212}]+/u', '', trim($raw));
        if ($clean === null) {
            $clean = '';
        }
        if (str_starts_with($clean, '09')) {
            $clean = '+63' . substr($clean, 1);
        } elseif (str_starts_with($clean, '639')) {
            $clean = '+' . $clean;
        }
        return $clean;
    }

    private static function isValidPhMobile(string $normalized): bool
    {
        return $normalized !== '' && preg_match('/\A\+639\d{9}\z/D', $normalized) === 1;
    }

    private static function generateUniqueStudentId($db): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $candidate = 'SS-' . \App\Libraries\ManilaTime::now('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            if ($db->table('users')->where('student_id', $candidate)->countAllResults() === 0) {
                return $candidate;
            }
        }
        return 'SS-' . \App\Libraries\ManilaTime::now('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    public function access($id)
    {
        if (!$this->hasRole(2)) return $this->forbidden();
        $wantsJson = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'json');
        if ((int) $id === (int) session()->get('user_id')) {
            if ($wantsJson) {
                return $this->response->setStatusCode(409)->setJSON(['message' => 'You cannot disable your own account.']);
            }
            return redirect()->to('/admin/users')->with('error', 'You cannot disable your own account.');
        }
        $disabled = $this->request->getPost('disabled');
        if (!in_array($disabled, ['0', '1'], true)) return $this->response->setStatusCode(422);
        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $user = $db->table('users')->where('id', (int) $id)->get()->getRowArray();
        if (!$user) return $this->response->setStatusCode(404);
        // Enabling system access never approves a pending or rejected student registration.
        $updated = $db->table('users')->where('id', (int) $id)->update([
            'access_disabled' => (int) $disabled,
            'remember_token' => null,
            'auth_version' => (int) $user['auth_version'] + 1,
        ] + \App\Libraries\ManilaTime::stampFields($db, 'users', ['updated_at']));
        if (!$updated) {
            return redirect()->to('/admin/users')->with('error', 'Account access could not be updated.');
        }
        $this->logAudit($disabled === '1' ? 'ACCOUNT_DISABLED' : 'ACCOUNT_ENABLED', 'user', (int) $id);
        return redirect()->to('/admin/users')->with('success', 'Account access updated.');
    }

    public function delete($id)
    {
        if (!$this->hasRole(2)) return $this->forbidden();
        return $this->response->setStatusCode(405)->setJSON(['message' => 'Use account deactivation to retain records.']);
    }

    public function unlock($id)
    {
        if (!$this->hasRole(2)) return $this->forbidden();
        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $student = $db->table('users')->select('id')->where('id', (int) $id)->where('role_id', 0)->get()->getRowArray();
        if (!$student) {
            return redirect()->to('/admin/users')->with('error', 'Student account not found.');
        }
        $db->table('users')->where('id', (int) $id)->where('role_id', 0)->update(
            ['is_locked' => 0] + \App\Libraries\ManilaTime::stampFields($db, 'users', ['updated_at'])
        );
        $this->logAudit('UNLOCK_ACCOUNT', 'user', (int) $id);
        return redirect()->to('/admin/users')->with('success', 'Account reporting lock cleared.');
    }
}
