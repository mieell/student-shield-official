<?php

namespace Tests\Unit;

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CaseSummaryController;
use App\Controllers\UserController;
use App\Controllers\VentController;
use App\Filters\AuthFilter;
use App\Filters\RateLimitFilter;
use App\Libraries\AlertLog;
use App\Libraries\AuditLogExport;
use App\Libraries\RoleAccess;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class BugfixRegressionTest extends CIUnitTestCase
{
    private $dbConn;
    private array $connections = [];
    private ?string $priorAlertsBackup = null;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['url', 'form']);

        $alertFile = AlertLog::path();
        $this->priorAlertsBackup = is_file($alertFile) ? (string) file_get_contents($alertFile) : null;
        @unlink($alertFile);

        $this->dbConn = Database::connect([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBPrefix' => '',
            'DBDebug'  => true,
        ], false);
        $property = new \ReflectionProperty(Database::class, 'instances');
        $property->setAccessible(true);
        $this->connections = $property->getValue();
        $property->setValue(null, ['tests' => $this->dbConn]);

        // Include legacy NOT NULL `role` column alongside `role_id` to mirror migrated live schemas.
        foreach ([
            'users' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, password_hash TEXT, role INTEGER NOT NULL, role_id INTEGER NOT NULL, is_active INTEGER DEFAULT 1, access_disabled INTEGER DEFAULT 0, registration_status TEXT DEFAULT "approved", auth_version INTEGER DEFAULT 1, remember_token TEXT, is_locked INTEGER DEFAULT 0, created_at TEXT, updated_at TEXT, email TEXT, phone TEXT, student_id TEXT UNIQUE, lrn TEXT UNIQUE, grade_level TEXT, section TEXT, parent_email TEXT, parent_phone TEXT, adviser_name TEXT',
            'guardian_consents' => 'user_id INTEGER PRIMARY KEY, verified_by INTEGER, phone TEXT, verified_name TEXT, token_hash TEXT UNIQUE, notice TEXT, requested_at TEXT, expires_at TEXT, sms_state TEXT, response TEXT, guardian_name TEXT, responded_at TEXT',
            'guardian_alert_routes' => 'user_id INTEGER PRIMARY KEY, unsafe_guardian INTEGER DEFAULT 0, alternate_name TEXT, alternate_phone TEXT, alternate_email TEXT, verified_by INTEGER, verified_at TEXT, updated_at TEXT',
            'vent_logs' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, raw_text TEXT, emotions TEXT, risk_percent REAL, risk_level TEXT, trajectory TEXT, escalation_probability REAL, status TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT',
            'bully_reports' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, reporter_student_id INTEGER, reporter_type TEXT, victim_student_id INTEGER, bully_student_id INTEGER, incident_details TEXT, evidence_file TEXT, status TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT',
            'counselor_notes' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, student_id INTEGER, counselor_id INTEGER, note_type TEXT, content TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT',
            'case_status_history' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, student_id INTEGER, status TEXT, remarks TEXT, changed_by INTEGER, created_at TEXT',
            'sms_logs' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, student_id INTEGER, parent_number TEXT, alert_type TEXT, message_content TEXT, sent_status TEXT, timestamp TEXT',
            'email_logs' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, student_id INTEGER, recipient_email TEXT, alert_type TEXT, subject TEXT, message_content TEXT, sent_status TEXT, timestamp TEXT',
            'audit_logs' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, action TEXT, entity_type TEXT, entity_id INTEGER, ip_address TEXT, user_agent TEXT, created_at TEXT',
            'virtual_meetings' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, student_id INTEGER, counselor_id INTEGER, meet_link TEXT, status TEXT, created_at TEXT',
        ] as $table => $fields) {
            $this->dbConn->query("CREATE TABLE $table ($fields)");
        }

        $pw = password_hash('ValidPass!9', PASSWORD_BCRYPT);
        foreach ([
            ['id' => 1, 'name' => 'Staff_Counselor_ABC', 'password_hash' => $pw, 'role' => 1, 'role_id' => 1, 'email' => 'counselor@svbsm.edu.ph', 'phone' => '(02) 8123-4567', 'is_active' => 1, 'registration_status' => 'approved', 'auth_version' => 1, 'created_at' => '2026-11-01 08:00:00'],
            ['id' => 2, 'name' => 'Super_Admin_One', 'password_hash' => $pw, 'role' => 2, 'role_id' => 2, 'email' => 'admin@svbsm.edu.ph', 'phone' => '+639171000002', 'is_active' => 1, 'registration_status' => 'approved', 'auth_version' => 1, 'created_at' => '2026-11-01 08:00:00'],
            ['id' => 3, 'name' => 'Principal_One', 'password_hash' => $pw, 'role' => 3, 'role_id' => 3, 'email' => 'principal@svbsm.edu.ph', 'phone' => '+639171000003', 'is_active' => 1, 'registration_status' => 'approved', 'auth_version' => 1, 'created_at' => '2026-11-01 08:00:00'],
            ['id' => 10, 'name' => 'SECRET_STUDENT_XYZ', 'password_hash' => $pw, 'role' => 0, 'role_id' => 0, 'student_id' => 'SS-10', 'lrn' => '100000000010', 'grade_level' => '8', 'section' => 'A', 'parent_phone' => '09171234567', 'parent_email' => 'parent10@example.test', 'is_active' => 1, 'registration_status' => 'approved', 'is_locked' => 1, 'auth_version' => 1, 'created_at' => '2026-11-02 08:00:00'],
            ['id' => 11, 'name' => 'Victim Student', 'password_hash' => $pw, 'role' => 0, 'role_id' => 0, 'student_id' => 'SS-11', 'lrn' => '100000000011', 'grade_level' => '8', 'section' => 'A', 'parent_phone' => '+639181111111', 'parent_email' => 'unsafe11@example.test', 'is_active' => 1, 'registration_status' => 'approved', 'is_locked' => 1, 'auth_version' => 1, 'created_at' => '2026-11-02 08:00:00'],
            ['id' => 12, 'name' => 'Accused Student', 'password_hash' => $pw, 'role' => 0, 'role_id' => 0, 'student_id' => 'SS-12', 'lrn' => '100000000012', 'grade_level' => '9', 'section' => 'B', 'parent_phone' => '+639182222222', 'parent_email' => 'parent12@example.test', 'is_active' => 0, 'registration_status' => 'pending', 'is_locked' => 0, 'auth_version' => 1, 'created_at' => '2026-11-02 08:00:00'],
        ] as $seedUser) {
            $this->dbConn->table('users')->insert($seedUser);
        }

        $encConfig = new \Config\Encryption();
        $encConfig->key = str_repeat('k', 32);
        \CodeIgniter\Config\Factories::injectMock('config', 'Encryption', $encConfig);
    }

    protected function tearDown(): void
    {
        $property = new \ReflectionProperty(Database::class, 'instances');
        $property->setAccessible(true);
        $property->setValue(null, $this->connections);

        \CodeIgniter\Config\Factories::reset('config');
        Services::resetSingle('encrypter');
        Services::resetSingle('request');
        Services::resetSingle('response');

        $alertFile = AlertLog::path();
        if ($this->priorAlertsBackup !== null) {
            file_put_contents($alertFile, $this->priorAlertsBackup);
        } else {
            @unlink($alertFile);
        }

        $rateDir = WRITEPATH . 'rate_limits/';
        if (is_dir($rateDir)) {
            foreach (glob($rateDir . '*.json') ?: [] as $file) {
                @unlink($file);
            }
        }

        session()->destroy();
        parent::tearDown();
    }

    private function login(int $role, int $userId = null): void
    {
        $uid = $userId ?? ($role === 0 ? 10 : $role);
        session()->set([
            'isLoggedIn'       => true,
            'role'             => $role,
            'user_id'          => $uid,
            'name'             => 'Test User ' . $uid,
            'auth_version'     => 1,
            'last_activity'    => time(),
            'denial_logged_at' => time(),
        ]);
    }

    private function makeRequest(string $path, string $method = 'POST', array $post = [], array $get = [], string $accept = 'application/json'): IncomingRequest
    {
        $config = new \Config\App();
        $config->proxyIPs = [];
        service('superglobals')->setServer('REMOTE_ADDR', '192.0.2.55');
        service('superglobals')->setPostArray($post);
        service('superglobals')->setGetArray($get);
        $request = new IncomingRequest($config, new SiteURI($config, $path), null, new UserAgent());
        $request->setMethod($method);
        if ($accept !== '') {
            $request->setHeader('Accept', $accept);
        }
        Services::injectMock('request', $request);
        return $request;
    }

    private function makeController(string $class, string $path, string $method = 'POST', array $post = [], array $get = [], string $accept = 'application/json')
    {
        Services::resetSingle('response');
        $controller = new $class();
        $controller->initController(
            $this->makeRequest($path, $method, $post, $get, $accept),
            Services::response(),
            Services::logger()
        );
        return $controller;
    }

    public function testSuperAdminCreateAccountSyncsLegacyRoleAndCreatesStudentAtomically(): void
    {
        $this->login(2);

        $staffRes = $this->makeController(UserController::class, 'admin/users/create', 'POST', [
            'name'     => 'New Counselor Two',
            'role'     => '1',
            'email'    => 'counselor2@svbsm.edu.ph',
            'phone'    => '09175551234',
            'passcode' => 'StrongPass!2026',
        ])->create();

        $this->assertSame(302, $staffRes->getStatusCode());
        $this->assertSame('Account saved.', session()->getFlashdata('success'));
        $staffRow = $this->dbConn->table('users')->where('name', 'New Counselor Two')->get()->getRowArray();
        $this->assertNotNull($staffRow);
        $this->assertSame(1, (int) $staffRow['role_id']);
        $this->assertSame(1, (int) $staffRow['role']);
        $this->assertSame(1, (int) $staffRow['is_active']);
        $this->assertSame('approved', $staffRow['registration_status']);
        $this->assertSame('+639175551234', $staffRow['phone']);

        $studentRes = $this->makeController(UserController::class, 'admin/users/create', 'POST', [
            'name'         => 'New Student Account',
            'role'         => '0',
            'parent_phone' => '09185559876',
            'parent_email' => 'guardian.new@example.test',
            'passcode'     => 'StrongPass!2026',
        ])->create();

        $this->assertSame(302, $studentRes->getStatusCode());
        $this->assertStringContainsString('require counselor approval', (string) session()->getFlashdata('success'));
        $studentRow = $this->dbConn->table('users')->where('name', 'New Student Account')->get()->getRowArray();
        $this->assertNotNull($studentRow);
        $this->assertSame(0, (int) $studentRow['role_id']);
        $this->assertSame(0, (int) $studentRow['role']);
        $this->assertSame(0, (int) $studentRow['is_active']);
        $this->assertSame('pending', $studentRow['registration_status']);
        $this->assertStringStartsWith('SS-', (string) $studentRow['student_id']);
        $this->assertSame('+639185559876', $studentRow['parent_phone']);
    }

    public function testSuperAdminCreateValidationFailurePreservesSafeOldInputAndReopensPanel(): void
    {
        $this->login(2);

        $this->makeController(UserController::class, 'admin/users/create', 'POST', [
            'name'     => 'Draft Staff',
            'role'     => '1',
            'email'    => 'draft.staff@svbsm.edu.ph',
            'passcode' => 'weak',
        ])->create();

        $this->assertNotEmpty(session()->getFlashdata('error'));
        $this->assertTrue((bool) session()->getFlashdata('create_form_open'));
        $old = session()->getFlashdata('create_old');
        $this->assertSame('Draft Staff', $old['name'] ?? null);
        $this->assertSame('1', $old['role'] ?? null);
        $this->assertSame('draft.staff@svbsm.edu.ph', $old['email'] ?? null);
        $this->assertArrayNotHasKey('passcode', $old);

        $html = view('manage_accounts', ['users' => []]);
        $this->assertStringContainsString('role-notice--error', $html);
        $this->assertStringContainsString('<details id="accountCreatePanel" class="role-panel account-create" open>', $html);
        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//details[@id="accountCreatePanel"]//input[@name="email"][@value="draft.staff@svbsm.edu.ph"]')->length);
        // Student contact inputs are disabled server-side when role=1 is active.
        $this->assertSame(1, $xpath->query('//details[@id="accountCreatePanel"]//input[@name="parent_phone"][@disabled]')->length);
    }

    public function testSuperAdminUpdateRoleTransitionVerifiedStudentPasswordResetAndLegacyStaffPhone(): void
    {
        $this->login(2);

        // 1. Converting pending Student (#12) -> Staff sets is_active=1 and registration_status=approved.
        $this->makeController(UserController::class, 'admin/users/update/12', 'POST', [
            'name'  => 'Accused Student',
            'role'  => '1',
            'email' => 'promoted@svbsm.edu.ph',
        ])->update(12);
        $promoted = $this->dbConn->table('users')->where('id', 12)->get()->getRowArray();
        $this->assertSame(1, (int) $promoted['role_id']);
        $this->assertSame(1, (int) $promoted['role']);
        $this->assertSame(1, (int) $promoted['is_active']);
        $this->assertSame('approved', $promoted['registration_status']);

        // 2. Verified Student (#10) has unnormalized `09171234567` in DB; submitting `+639171234567` with password reset must succeed.
        $this->dbConn->table('guardian_consents')->insert([
            'user_id'       => 10,
            'verified_by'   => 2,
            'phone'         => '+639171234567',
            'verified_name' => 'Parent Ten',
            'response'      => 'accepted',
        ]);
        $this->makeController(UserController::class, 'admin/users/update/10', 'POST', [
            'name'         => 'SECRET_STUDENT_XYZ',
            'role'         => '0',
            'parent_phone' => '+639171234567',
            'parent_email' => 'parent10@example.test',
            'passcode'     => 'ResetPass!2026',
        ])->update(10);
        $updatedStudent = $this->dbConn->table('users')->where('id', 10)->get()->getRowArray();
        $this->assertTrue(password_verify('ResetPass!2026', (string) $updatedStudent['password_hash']));

        // 3. Staff (#1) with legacy landline `(02) 8123-4567` unchanged can update email cleanly.
        $this->makeController(UserController::class, 'admin/users/update/1', 'POST', [
            'name'  => 'Staff_Counselor_ABC',
            'role'  => '1',
            'email' => 'counselor.updated@svbsm.edu.ph',
            'phone' => '(02) 8123-4567',
        ])->update(1);
        $updatedStaff = $this->dbConn->table('users')->where('id', 1)->get()->getRowArray();
        $this->assertSame('counselor.updated@svbsm.edu.ph', $updatedStaff['email']);
        $this->assertSame('(02) 8123-4567', $updatedStaff['phone']);
    }

    public function testCounselorCanUnlockAndRelockStudentIncidentReportingAndOtherRolesDenied(): void
    {
        $this->assertTrue(RoleAccess::allows(1, 'admin/students/10/reporting-lock'));
        foreach ([0, 2, 3] as $role) {
            $this->assertFalse(RoleAccess::allows($role, 'admin/students/10/reporting-lock'));
        }
        // Keep /admin/users/unlock/* strictly Super Admin only.
        $this->assertFalse(RoleAccess::allows(1, 'admin/users/unlock/10'));
        $this->assertTrue(RoleAccess::allows(2, 'admin/users/unlock/10'));

        foreach ([0, 2, 3] as $role) {
            $this->login($role);
            $res = $this->makeController(AdminController::class, 'admin/students/10/reporting-lock', 'POST', ['locked' => '0'])
                ->updateReportingLock(10);
            $this->assertSame(403, $res->getStatusCode());
        }

        $this->login(1);

        // Staff target rejected with 404.
        $staffTarget = $this->makeController(AdminController::class, 'admin/students/2/reporting-lock', 'POST', ['locked' => '0'])
            ->updateReportingLock(2);
        $this->assertSame(404, $staffTarget->getStatusCode());

        // Invalid lock flag rejected with 422.
        $invalidFlag = $this->makeController(AdminController::class, 'admin/students/10/reporting-lock', 'POST', ['locked' => 'maybe'])
            ->updateReportingLock(10);
        $this->assertSame(422, $invalidFlag->getStatusCode());

        // Unlock student #10 via AJAX.
        $unlockRes = $this->makeController(AdminController::class, 'admin/students/10/reporting-lock', 'POST', ['locked' => '0'])
            ->updateReportingLock(10);
        $this->assertSame(200, $unlockRes->getStatusCode());
        $payload = json_decode((string) $unlockRes->getBody(), true);
        $this->assertSame('success', $payload['status'] ?? null);
        $this->assertSame(0, $payload['is_locked'] ?? null);
        $this->assertSame(0, (int) $this->dbConn->table('users')->where('id', 10)->get()->getRowArray()['is_locked']);
        $unlockAudit = $this->dbConn->table('audit_logs')->where('action', 'UNLOCK_REPORTING')->where('entity_type', 'student')->where('entity_id', 10)->countAllResults();
        $this->assertSame(1, $unlockAudit);

        // Re-lock student #10 via non-JSON form POST redirects to incidents with flash success.
        $relockRes = $this->makeController(AdminController::class, 'admin/students/10/reporting-lock', 'POST', ['locked' => '1'], [], 'text/html')
            ->updateReportingLock(10);
        $this->assertSame(302, $relockRes->getStatusCode());
        $this->assertSame(1, (int) $this->dbConn->table('users')->where('id', 10)->get()->getRowArray()['is_locked']);
        $lockAudit = $this->dbConn->table('audit_logs')->where('action', 'LOCK_REPORTING')->where('entity_type', 'student')->where('entity_id', 10)->countAllResults();
        $this->assertSame(1, $lockAudit);
    }

    public function testOnlyExplicitConfirmedFalseDecisionsAddStrikes(): void
    {
        $this->login(1);
        $this->dbConn->table('users')->where('id', 10)->update([
            'is_locked' => 0, 'parent_phone' => null, 'parent_email' => null,
        ]);
        foreach ([201 => 'rejected_fake', 202 => 'pending_review', 203 => 'pending_review',
            204 => 'pending_review', 205 => 'pending_review'] as $id => $status) {
            $this->dbConn->table('bully_reports')->insert([
                'id' => $id, 'reporter_student_id' => 10, 'status' => $status,
            ]);
        }

        $this->makeController(AdminController::class, 'admin/incident/reject/202')->rejectIncident(202);
        $this->assertSame('pending_review', $this->dbConn->table('bully_reports')->where('id', 202)->get()->getRowArray()['status']);

        $this->makeController(AdminController::class, 'admin/incident/reject/202', 'POST', [
            'outcome' => 'closed_unverified',
        ])->rejectIncident(202);
        $this->assertSame('closed_unverified', $this->dbConn->table('bully_reports')->where('id', 202)->get()->getRowArray()['status']);

        foreach ([203, 204, 205] as $index => $id) {
            $this->makeController(AdminController::class, "admin/incident/reject/$id", 'POST', [
                'outcome' => 'confirmed_false',
            ])->rejectIncident($id);
            $this->assertSame('confirmed_false', $this->dbConn->table('bully_reports')->where('id', $id)->get()->getRowArray()['status']);
            $student = $this->dbConn->table('users')->where('id', 10)->get()->getRowArray();
            $this->assertSame($index === 2 ? 1 : 0, (int) $student['is_locked']);
        }

        $this->assertSame(1, $this->dbConn->table('audit_logs')->where('action', 'CLOSE_UNVERIFIED_REPORT')->countAllResults());
        $this->assertSame(3, $this->dbConn->table('audit_logs')->where('action', 'CONFIRM_FALSE_REPORT')->countAllResults());
        $this->assertSame(0, $this->dbConn->table('sms_logs')->countAllResults());
        $this->assertSame(0, $this->dbConn->table('email_logs')->countAllResults());

        $this->makeController(AdminController::class, 'admin/incident/undo/202')->undoIncident(202);
        $this->assertSame(1, (int) $this->dbConn->table('users')->where('id', 10)->get()->getRowArray()['is_locked']);
        $this->makeController(AdminController::class, 'admin/incident/undo/205')->undoIncident(205);
        $this->assertSame(0, (int) $this->dbConn->table('users')->where('id', 10)->get()->getRowArray()['is_locked']);
    }

    public function testUndoRejectedIncidentAutoUnlocksOnlyWhenActiveStrikesDropBelowThree(): void
    {
        $this->login(1);
        foreach ([201, 202, 203, 204] as $rid) {
            $this->dbConn->table('bully_reports')->insert([
                'id'                  => $rid,
                'reporter_student_id' => 10,
                'status'              => 'confirmed_false',
                'created_at'          => '2026-11-10 10:00:00',
            ]);
        }

        $this->dbConn->table('audit_logs')->insert([
            'user_id' => 1, 'action' => 'AUTO_LOCK_CONFIRMED_REPORTS', 'entity_type' => 'user', 'entity_id' => 10,
        ]);

        // 4 -> 3 active strikes: must stay locked.
        $this->makeController(AdminController::class, 'admin/incident/undo/204')->undoIncident(204);
        $this->assertSame('pending_review', $this->dbConn->table('bully_reports')->where('id', 204)->get()->getRowArray()['status']);
        $this->assertSame(1, (int) $this->dbConn->table('users')->where('id', 10)->get()->getRowArray()['is_locked']);

        // 3 -> 2 active strikes: must auto-unlock and log AUTO_UNLOCK_REPORTING.
        $this->makeController(AdminController::class, 'admin/incident/undo/203')->undoIncident(203);
        $this->assertSame('pending_review', $this->dbConn->table('bully_reports')->where('id', 203)->get()->getRowArray()['status']);
        $this->assertSame(0, (int) $this->dbConn->table('users')->where('id', 10)->get()->getRowArray()['is_locked']);
        $autoAudit = $this->dbConn->table('audit_logs')->where('action', 'AUTO_UNLOCK_REPORTING')->where('entity_id', 10)->countAllResults();
        $this->assertSame(1, $autoAudit);
    }

    public function testIncidentFeedListsRestrictedStudentsIndependentlyOfReportFilters(): void
    {
        $this->login(1);
        $this->dbConn->table('users')->whereIn('id', [2, 11])->update(['is_locked' => 1]);
        $this->dbConn->table('bully_reports')->insertBatch([
            ['reporter_student_id' => 10, 'status' => 'confirmed_false', 'deleted_at' => null],
            ['reporter_student_id' => 10, 'status' => 'confirmed_false', 'deleted_at' => '2026-11-12 12:00:00'],
        ]);

        $expectedRestrictions = [
            ['id' => 10, 'name' => 'SECRET_STUDENT_XYZ', 'strike_count' => 1],
            ['id' => 11, 'name' => 'Victim Student', 'strike_count' => 0],
        ];

        foreach (['0', '1'] as $archived) {
            $response = $this->makeController(AdminController::class, 'admin/api/incidents', 'GET', [], [
                'archived' => $archived,
                'include_reporting_restrictions' => '1',
            ])->fetchIncidents();

            $this->assertSame(200, $response->getStatusCode());
            $feed = json_decode((string) $response->getBody(), true);
            $this->assertCount(1, $feed['incidents']);
            $this->assertSame($expectedRestrictions, $feed['restricted_students']);
        }
    }

    public function testFetchIncidentsReturnsLockStateStrikesAccusedVictimAndStripsCiphertext(): void
    {
        $this->login(1);
        $enc = Services::encrypter();
        $enc1 = bin2hex($enc->encrypt("TARGETED STUDENT: Victim Student\nREPORTED AGGRESSOR(S): Accused Student\n\nINCIDENT DETAILS:\nPushed in hallway."));
        $enc2 = bin2hex($enc->encrypt("TARGETED STUDENT: Someone Else\nREPORTED AGGRESSOR(S): Unknown Senior\n\nINCIDENT DETAILS:\nVerbal threats."));

        $this->dbConn->table('bully_reports')->insertBatch([
            ['id' => 301, 'reporter_student_id' => 10, 'victim_student_id' => 11, 'bully_student_id' => 12, 'incident_details' => $enc1, 'status' => 'confirmed_false', 'created_at' => '2026-11-12 09:00:00'],
            ['id' => 302, 'reporter_student_id' => 10, 'victim_student_id' => 11, 'bully_student_id' => null, 'incident_details' => $enc2, 'status' => 'confirmed_false', 'created_at' => '2026-11-12 10:00:00'],
            ['id' => 303, 'reporter_student_id' => 10, 'victim_student_id' => null, 'bully_student_id' => null, 'incident_details' => $enc2, 'status' => 'confirmed_false', 'created_at' => '2026-11-12 11:00:00'],
        ]);

        $res = $this->makeController(AdminController::class, 'admin/api/incidents', 'GET')->fetchIncidents();
        $this->assertSame(200, $res->getStatusCode());
        $rows = json_decode((string) $res->getBody(), true);
        $this->assertIsArray($rows);
        $this->assertCount(3, $rows);

        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
            $this->assertArrayNotHasKey('incident_details', $row);
        }

        $this->assertSame(1, $byId[301]['reporter_is_locked']);
        $this->assertSame(3, $byId[301]['reporter_strike_count']);
        $this->assertSame('Accused Student', $byId[301]['perpetrator_name']);
        $this->assertSame('Victim Student', $byId[301]['victim_name']);
        $this->assertSame('Unknown Senior', $byId[302]['perpetrator_name']);
        $this->assertSame('Someone Else', $byId[303]['victim_name']);
    }

    public function testStudentProfileAndCaseSummaryRedactUnsafeGuardianExcludeDeletedAndShowReviewer(): void
    {
        $this->login(1);
        $this->dbConn->table('guardian_alert_routes')->insert([
            'user_id'         => 11,
            'unsafe_guardian' => 1,
            'verified_by'     => null,
            'verified_at'     => null,
        ]);
        $this->dbConn->table('bully_reports')->insertBatch([
            ['id' => 401, 'reporter_student_id' => 11, 'status' => 'resolved', 'incident_details' => 'Active report', 'created_at' => '2026-11-12 09:00:00', 'deleted_at' => null],
            ['id' => 402, 'reporter_student_id' => 11, 'status' => 'rejected_fake', 'incident_details' => 'Deleted report', 'created_at' => '2026-11-12 10:00:00', 'deleted_at' => '2026-11-13 00:00:00'],
        ]);
        $this->dbConn->table('audit_logs')->insert([
            'user_id'     => 1,
            'action'      => 'RESOLVE',
            'entity_type' => 'incident',
            'entity_id'   => 401,
            'created_at'  => '2026-11-12 12:00:00',
        ]);

        $profileRes = $this->makeController(AdminController::class, 'admin/api/student-profile/11', 'GET')->getStudentProfile(11);
        $this->assertSame(200, $profileRes->getStatusCode());
        $profile = json_decode((string) $profileRes->getBody(), true);
        $this->assertNull($profile['user']['parent_phone']);
        $this->assertNull($profile['user']['parent_email']);
        $this->assertTrue($profile['user']['guardian_unsafe']);
        $this->assertSame(1, $profile['user']['is_locked']);
        $this->assertSame(0, $profile['false_report_strikes']);
        $this->assertCount(1, $profile['incidents']);
        $this->assertSame(401, (int) $profile['incidents'][0]['id']);

        $caseRes = $this->makeController(CaseSummaryController::class, 'admin/api/case-summary/11', 'GET')->apiData(11);
        $this->assertSame(200, $caseRes->getStatusCode());
        $this->assertStringContainsString('no-store', $caseRes->getHeaderLine('Cache-Control'));
        $case = json_decode((string) $caseRes->getBody(), true);
        $this->assertNull($case['student']['parent_phone']);
        $this->assertNull($case['student']['parent_email']);
        $this->assertTrue($case['student']['guardian_unsafe']);
        $this->assertSame(1, $case['student']['is_locked']);
        $this->assertCount(1, $case['bullyReports']);
        $this->assertSame('Staff_Counselor_ABC', $case['bullyReports'][0]['reviewed_by_name']);
    }

    public function testAuditLogsSearchDoesNotDeAnonymizeStudentsAndIncludesUnlockAccountForCounselors(): void
    {
        $this->dbConn->table('audit_logs')->insertBatch([
            ['user_id' => 10, 'action' => 'USER_LOGIN', 'entity_type' => 'system', 'entity_id' => 10, 'created_at' => '2026-11-14 09:00:00'],
            ['user_id' => 2, 'action' => 'UNLOCK_ACCOUNT', 'entity_type' => 'user', 'entity_id' => 10, 'created_at' => '2026-11-14 09:30:00'],
            ['user_id' => 1, 'action' => 'STAFF_PROFILE_UPDATED', 'entity_type' => 'user', 'entity_id' => 1, 'created_at' => '2026-11-14 10:00:00'],
        ]);

        $this->login(2);
        $studentSearchHtml = (string) $this->makeController(AdminController::class, 'admin/audit-logs', 'GET', [], ['q' => 'SECRET_STUDENT_XYZ'], 'text/html')->auditLogs();
        $this->assertStringNotContainsString('User login', $studentSearchHtml);

        $staffSearchHtml = (string) $this->makeController(AdminController::class, 'admin/audit-logs', 'GET', [], ['q' => 'Staff_Counselor_ABC'], 'text/html')->auditLogs();
        $this->assertStringContainsString('Staff profile updated', $staffSearchHtml);

        $this->assertContains('UNLOCK_ACCOUNT', AuditLogExport::COUNSELOR_USER_ACTIONS);
        $this->login(1);
        $counselorHtml = (string) $this->makeController(AdminController::class, 'admin/audit-logs', 'GET', [], [], 'text/html')->auditLogs();
        $this->assertStringContainsString('Unlock account', $counselorHtml);
    }

    public function testRateLimitFilterDoesNotClearGuardianConsentBucketOnGet200(): void
    {
        $filter = new RateLimitFilter();
        $savedAddr = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.44';
        service('superglobals')->setServer('REMOTE_ADDR', '127.0.0.44');

        $postReq = new IncomingRequest(new \Config\App(), new URI(base_url('guardian-consent')), null, new UserAgent());
        $postReq->setMethod('POST');
        $getReq = new IncomingRequest(new \Config\App(), new URI(base_url('guardian-consent')), null, new UserAgent());
        $getReq->setMethod('GET');

        try {
            for ($i = 0; $i < 10; $i++) {
                $this->assertNull($filter->before($postReq));
            }
            $this->assertNotNull($filter->before($postReq));

            // A GET 200 to /guardian-consent MUST NOT clear the POST rate-limit bucket.
            $ok = Services::response()->setStatusCode(200);
            $filter->after($getReq, $ok);
            $this->assertNotNull($filter->before($postReq));

            // Only a POST 200 clears the bucket.
            $filter->after($postReq, $ok);
            $this->assertNull($filter->before($postReq));
        } finally {
            if ($savedAddr === null) {
                unset($_SERVER['REMOTE_ADDR']);
                service('superglobals')->unsetServer('REMOTE_ADDR');
            } else {
                $_SERVER['REMOTE_ADDR'] = $savedAddr;
                service('superglobals')->setServer('REMOTE_ADDR', $savedAddr);
            }
        }
    }

    public function testVentCooldownIgnoresConsentLogsAndFailedVentSubmitDoesNotLockOutStudent(): void
    {
        // Consent emails/SMS and failed crisis attempts must NOT activate the 1-hour crisis alert cooldown.
        AlertLog::record('Email (Guardian Consent)', 'parent10@example.test', 'Consent link', [
            'status'   => 'Sent',
            'accepted' => true,
        ]);
        AlertLog::record('SMS (Gateway)', '+639171234567', 'Crisis SMS failed', [
            'status'   => 'Failed',
            'accepted' => false,
        ]);

        $ventController = new VentController();
        $cooldownMethod = new \ReflectionMethod(VentController::class, 'isAlertOnCooldown');
        $cooldownMethod->setAccessible(true);
        $this->assertFalse($cooldownMethod->invoke($ventController, 'parent10@example.test'));
        $this->assertFalse($cooldownMethod->invoke($ventController, '+639171234567'));

        // Only an accepted crisis SMS or Email activates cooldown.
        AlertLog::record('SMS (Gateway)', '+639171234567', 'Crisis SMS sent', [
            'status'   => 'Sent',
            'accepted' => true,
        ]);
        $this->assertTrue($cooldownMethod->invoke($ventController, '+639171234567'));

        // Submitting an empty vent via AJAX must fail with 400 and NOT set last_vent_time.
        $this->login(0, 10);
        session()->remove('last_vent_time');
        $ventReq = $this->makeRequest('student/vent/submit', 'POST', ['vent_text' => '   ']);
        $ventReq->setHeader('X-Requested-With', 'XMLHttpRequest');
        Services::resetSingle('response');
        $ventCtrl = new VentController();
        $ventCtrl->initController($ventReq, Services::response(), Services::logger());
        $res = $ventCtrl->submit();
        $ventJson = json_decode((string) $res->getBody(), true);
        $this->assertSame('error', $ventJson['status'] ?? null);
        $this->assertNull(session()->get('last_vent_time'));
    }

    public function testPingSessionEnforcesIdleTimeoutAndAuthVersionAndAuthFilterProtectsStaffRoutes(): void
    {
        $this->assertTrue(RoleAccess::allows(0, 'session/ping'));
        $this->assertTrue(RoleAccess::allows(1, 'session/ping'));

        // Idle timeout exceeded (> 900s) -> 401.
        $this->login(1, 1);
        session()->set('last_activity', time() - 950);
        $expired = $this->makeController(AuthController::class, 'session/ping', 'GET')->pingSession();
        $this->assertSame(401, $expired->getStatusCode());

        // Bumped auth_version in DB -> 401.
        $this->login(1, 1);
        $this->dbConn->table('users')->where('id', 1)->update(['auth_version' => 2]);
        $revoked = $this->makeController(AuthController::class, 'session/ping', 'GET')->pingSession();
        $this->assertSame(401, $revoked->getStatusCode());

        // Unauthenticated browser request to /staff/profile redirects to /admin/login.
        session()->destroy();
        $filter = new AuthFilter();
        $staffReq = $this->makeRequest('staff/profile', 'GET', [], [], 'text/html');
        $redirect = $filter->before($staffReq);
        $this->assertNotNull($redirect);
        $this->assertSame(302, $redirect->getStatusCode());
        $this->assertStringContainsString('/admin/login', (string) $redirect->getHeaderLine('Location'));
    }

    public function testHardenedViewsEscapeDynamicContentAndIncludeSafetyControls(): void
    {
        // 1. admin_pending_registrations escapes flash & student names and avoids broken GET fallback.
        $this->login(1, 1);
        session()->setFlashdata('error', '<script>alert(1)</script>');
        $regHtml = view('admin_pending_registrations', [
            'registrationStatus'      => 'pending',
            'canApproveRegistrations' => true,
            'canVerifyContact'        => false,
            'pendingUsers'            => [[
                'id'            => 10,
                'name'          => "O'Brien <img src=x onerror=alert(1)>",
                'student_id'    => 'SS-10',
                'lrn'           => '100000000010',
                'grade_level'   => '8',
                'section'       => 'A',
                'parent_phone'  => '+639171234567',
                'parent_email'  => 'parent@example.test',
                'created_at'    => '2026-11-12 09:00:00',
                'verified_phone' => '+639171234567',
                'verified_name' => 'Parent Name',
                'response'      => 'accepted',
                'guardian_name' => 'Parent Name',
                'responded_at'  => '2026-11-12 10:00:00',
            ]],
        ]);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $regHtml);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $regHtml);
        $this->assertStringContainsString('data-student-name=', $regHtml);
        $this->assertStringContainsString('textSpan.textContent =', $regHtml);
        $this->assertStringNotContainsString('window.location.href = endpoint', $regHtml);

        // 2. case_summary includes HTML escaping, resolved badge handling, and counselor unlock button.
        $caseHtml = view('case_summary', ['studentId' => 10]);
        $this->assertStringContainsString('function escapeHtml(', $caseHtml);
        $this->assertStringContainsString('btnUnlockReporting', $caseHtml);
        $this->assertStringContainsString('reporting-lock', $caseHtml);
        $this->assertStringContainsString("r.status === 'resolved'", $caseHtml);

        // 3. admin_otp fixes paste order and resets submit button on pageshow.
        $otpHtml = view('admin_otp');
        $this->assertStringContainsString(".replace(/\\D/g, '').slice(0, 6)", $otpHtml);
        $this->assertStringContainsString("addEventListener('pageshow'", $otpHtml);

        // 4. vent_form and bullying_form include sessionIdleModal.
        $this->login(0, 10);
        $this->assertStringContainsString('id="sessionIdleModal"', view('vent_form'));
        $this->assertStringContainsString('id="sessionIdleModal"', view('reports/bullying_form'));

        // 5. guardian_consent resets submitter clones on pageshow.
        $consentHtml = view('guardian_consent', [
            'message'     => '',
            'notice'      => 'Notice text',
            'token'       => null,
            'showLookup'  => false,
            'lookupPhone' => '09171234567',
            'lookupCode'  => 'ABCD-EFGH',
        ]);
        $this->assertStringContainsString('submitterClone', $consentHtml);
        $this->assertStringContainsString("addEventListener('pageshow'", $consentHtml);
    }
}
