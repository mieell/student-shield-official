<?php

namespace App\Controllers;

class AdminController extends BaseController
{
    private const COUNSELOR_AUDIT_ENTITY_TYPES = ['vent', 'incident', 'student', 'meeting', 'counselor_note'];
    private const COUNSELOR_AUDIT_USER_ACTIONS = [
        'USER_REGISTERED',
        'STUDENT_APPROVED',
        'STUDENT_REGISTRATION_REJECTED',
        'STUDENT_REGISTRATION_ARCHIVED',
        'GUARDIAN_CONTACT_VERIFIED',
        'GUARDIAN_CONSENT_LINK_GENERATED',
        'GUARDIAN_CONSENT_EMAIL_SENT',
        'AUTO_LOCK_ACCOUNT',
        'AUTO_LOCK_CONFIRMED_REPORTS',
        'UNLOCK_ACCOUNT',
    ];

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper('cookie');

        // Auto-migrate logic removed: schema alterations should be handled by CI4 Migrations.
    }
        private function guardStaffAccess(): bool
    {
        return (bool) (session()->get('isLoggedIn') && (int) session()->get('role') === 1);
    }

    public function dashboard(string $page = 'vents')
    {
        if (session()->get('isLoggedIn') && in_array((int) session()->get('role'), [2, 3], true)) {
            return redirect()->to(\App\Libraries\RoleAccess::home((int) session()->get('role')));
        }
        if (!$this->guardStaffAccess()) {
            return redirect()->to('/admin/login');
        }
        if (!in_array($page, ['vents', 'incidents', 'sessions', 'alerts', 'analytics'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();
        // Each workspace loads its records through the existing staff-only API.
        $data = [];

        // Fetch pending virtual meeting requests (exclude orphaned student_id IS NULL rows)
        $pendingMeetingsCount = 0;
        if ($db->tableExists('virtual_meetings')) {
            $pendingMeetingsCount = $db->table('virtual_meetings vm')
                ->join('users u', 'u.id = vm.student_id AND u.role_id = 0')
                ->where('vm.status', 'requested')
                ->countAllResults();
        }
        $data['pending_meetings_count'] = $pendingMeetingsCount;
        $data['dashboard_page'] = $page;
        $analytics = new \App\Libraries\SchoolAnalytics($db);
        if ($page === 'vents') {
            $data['total_enrolled'] = $analytics->totalEnrolledStudents();
        } elseif ($page === 'analytics') {
            try {
                $filters = \App\Libraries\SchoolAnalytics::filters($this->request->getGet() + ['period' => 'last7']);
                $data['school_activity'] = $analytics->summary($filters);
            } catch (\InvalidArgumentException $e) {
                return $this->response->setStatusCode(422)->setContentType('text/plain')->setBody($e->getMessage());
            }
        }

        return view('admin_dashboard', $data);
    }

    /**
     * API endpoint: returns pending meeting request count and student list for AJAX polling.
     */
    public function getPendingMeetings()
    {
        if (!session()->get('isLoggedIn') || (int) session()->get('role') !== 1) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Unauthorized'])->setStatusCode(401);
        }

        $db = \Config\Database::connect();

        if (!$db->tableExists('virtual_meetings')) {
            return $this->response->setJSON(['status' => 'success', 'count' => 0, 'requests' => []]);
        }

        $requests = $db->table('virtual_meetings vm')
            ->select('vm.id, vm.student_id, vm.created_at as requested_at, u.name as student_name, u.student_id as student_number, u.section')
            ->join('users u', 'u.id = vm.student_id AND u.role_id = 0')
            ->where('vm.status', 'requested')
            ->orderBy('vm.created_at', 'DESC')
            ->get()->getResultArray();

        return $this->response->setJSON([
            'status'   => 'success',
            'count'    => count($requests),
            'requests' => $requests,
        ]);
    }

    /**
     * Display the role-scoped Audit Logs page for counselors (case/guidance) or Super Admins (system-wide).
     */
    public function auditLogs()
    {
        $role = (int) session()->get('role');
        if (!session()->get('isLoggedIn') || !in_array($role, [1, 2], true)) {
            return $this->forbidden();
        }

        $isCounselorView = $role === 1;
        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);

        $exportCategories = \App\Libraries\AuditLogExport::categoriesForRole($role);
        $allowedCategories = array_keys($exportCategories);
        $filterSearch = trim((string) ($this->request->getGet('q') ?? ''));
        $rawCategory = strtoupper(trim((string) ($this->request->getGet('category') ?? 'all')));
        $filterCategory = in_array($rawCategory, $allowedCategories, true) ? $rawCategory : 'all';
        $rawDate = trim((string) ($this->request->getGet('date') ?? ''));
        $filterDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1 ? $rawDate : '';

        $pager = null;
        $logs = [];
        if ($db->tableExists('audit_logs')) {
            $auditModel = new \App\Models\AuditLogModel();
            $select = "audit_logs.id, audit_logs.action, audit_logs.entity_type, audit_logs.entity_id, audit_logs.created_at, users.role_id AS actor_role, CASE WHEN users.role_id = 0 THEN 'Student account' ELSE users.name END AS actor_name";
            if (!$isCounselorView) {
                $select = "audit_logs.id, audit_logs.action, audit_logs.entity_type, audit_logs.entity_id, audit_logs.created_at, audit_logs.ip_address, users.role_id AS actor_role, CASE WHEN users.role_id = 0 THEN 'Student account' ELSE users.name END AS actor_name";
            }

            $auditModel
                ->select($select, false)
                ->join('users', 'users.id = audit_logs.user_id', 'left');

            if ($isCounselorView) {
                // Keep guidance audit view scoped to clinical/student cases and registrations; omit Super Admin account and security logs.
                $auditModel->groupStart()
                    ->whereIn('audit_logs.entity_type', self::COUNSELOR_AUDIT_ENTITY_TYPES)
                    ->orGroupStart()
                        ->where('audit_logs.entity_type', 'user')
                        ->whereIn('audit_logs.action', self::COUNSELOR_AUDIT_USER_ACTIONS)
                    ->groupEnd()
                ->groupEnd();
            }

            if ($filterCategory !== 'all') {
                $auditModel->where('audit_logs.entity_type', strtolower($filterCategory));
            }
            if ($filterDate !== '') {
                $auditModel->where('DATE(audit_logs.created_at) =', $filterDate);
            }
            if ($filterSearch !== '') {
                $auditModel->groupStart()
                    ->like('audit_logs.action', $filterSearch)
                    ->orLike('audit_logs.entity_type', $filterSearch)
                    ->orGroupStart()
                        ->where('users.role_id !=', 0)
                        ->like('users.name', $filterSearch)
                    ->groupEnd();
                if (!$isCounselorView) {
                    $auditModel->orLike('audit_logs.ip_address', $filterSearch);
                }
                if (ctype_digit($filterSearch)) {
                    $auditModel->orWhere('audit_logs.entity_id', (int) $filterSearch);
                }
                $auditModel->groupEnd();
            }

            $logs = $auditModel
                ->orderBy('audit_logs.created_at', 'DESC')
                ->orderBy('audit_logs.id', 'DESC')
                ->paginate(50);

            $pager = $auditModel->pager;
        }

        return view('admin_audit_logs', [
            'logs' => $logs,
            'pager' => $pager,
            'isCounselorView' => $isCounselorView,
            'exportCategories' => $exportCategories,
            'filterSearch' => $filterSearch,
            'filterCategory' => $filterCategory,
            'filterDate' => $filterDate,
        ]);
    }

    /**
     * Download role-scoped Audit Logs as an Excel (.xlsx) workbook filtered by checked categories.
     */
    public function exportAuditLogs()
    {
        $role = (int) session()->get('role');
        if (!session()->get('isLoggedIn') || !in_array($role, [1, 2], true)) {
            return $this->forbidden();
        }

        $requestedCategories = $this->request->getGet('categories');
        $selectedCategories = \App\Libraries\AuditLogExport::resolveSelectedCategories($role, $requestedCategories);
        if ($selectedCategories === []) {
            return redirect()->to('/admin/audit-logs')->with('error', 'Select at least one audit log category to download.');
        }

        $rawDate = trim((string) ($this->request->getGet('date') ?? ''));
        $dateFilter = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1 ? $rawDate : null;

        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $isCounselorView = $role === 1;

        try {
            $rows = \App\Libraries\AuditLogExport::fetchRows($db, $role, $selectedCategories, $dateFilter);
            $workbook = \App\Libraries\AuditLogExport::buildWorkbook($rows, $isCounselorView, $selectedCategories, $dateFilter);
        } catch (\Throwable $e) {
            log_message('error', 'Audit log export failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(503)->setContentType('text/plain')->setBody('Audit log export failed. Please try again later.');
        }

        $this->logAudit('EXPORT_AUDIT_LOGS', $isCounselorView ? 'student' : 'system', 0);

        $prefix = $isCounselorView ? 'StudentShield-Guidance-Audit-Logs-' : 'StudentShield-System-Audit-Logs-';
        $filename = $prefix . \App\Libraries\ManilaTime::now('Y-m-d') . '.xlsx';

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setBody($workbook);
    }

    public function fetchVents()
    {
        if (!session()->get('isLoggedIn') || (int) session()->get('role') !== 1) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        // AJAX endpoint
        $db = \Config\Database::connect();
        $isArchived = $this->request->getGet('archived') == '1';

        $query = $db->table('vent_logs')
            ->select('vent_logs.*, users.name, users.student_id, users.parent_phone, users.parent_email, users.section, users.adviser_name')
            ->join('users', 'users.id = vent_logs.user_id', 'left');

        if ($isArchived) {
            $query->where('vent_logs.deleted_at IS NOT NULL');
        } else {
            $query->where('vent_logs.deleted_at IS NULL');
        }

        $vents = $query->orderBy('vent_logs.created_at', 'DESC')
            ->limit(500)
            ->get()->getResultArray();

        $this->decryptRowsField($vents, 'raw_text');
        $this->redactUnsafeGuardianContacts($vents, 'user_id', $db);
        $sources = [];
        if ($vents) {
            $events = $db->table('audit_logs')->select('entity_id, action')->where('entity_type', 'vent')
                ->whereIn('entity_id', array_column($vents, 'id'))
                ->whereIn('action', ['VENT_ANALYSIS_MODEL', 'VENT_ANALYSIS_GROQ', 'VENT_ANALYSIS_GEMINI', 'VENT_ANALYSIS_LOCAL'])
                ->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($events as $event) {
                $sources[$event['entity_id']] = match ($event['action']) {
                    'VENT_ANALYSIS_MODEL' => 'model',
                    'VENT_ANALYSIS_GROQ' => 'groq',
                    'VENT_ANALYSIS_GEMINI' => 'gemini',
                    default => 'local',
                };
            }
        }
        foreach ($vents as &$vent) {
            $fallbackScreening = \App\Libraries\ScreeningExplanation::decodeScreening($vent['analysis_details'] ?? null);
            $vent['screening_analysis'] = \App\Libraries\ScreeningExplanation::decode($vent['analysis_details'] ?? null);
            $vent['analysis_source'] = $vent['screening_analysis']['source'] ?? $sources[$vent['id']] ?? 'unknown';
            $vent['screening'] = \App\Libraries\SafeSpaceScreening::summarizeForCounselor($vent, $fallbackScreening);
            unset($vent['analysis_details'], $vent['screening_data'], $vent['student_update'], $vent['student_update_read_at']);
        }
        unset($vent);
        $vents = \App\Libraries\VentRiskAnalyzer::recomputeBatchTrajectories($vents);
        return $this->response->setHeader('Cache-Control', 'private, no-store')->setJSON($vents);
    }

    public function resolveVent($id)
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $progress = new \App\Libraries\VentProgress(\Config\Database::connect());
        $dashboard = redirect()->to(site_url('admin/vents'));
        if (!$progress->available()) {
            return $dashboard->with('error', 'Vent tracking is unavailable until the database update is applied.');
        }
        $outcome = $this->request->getPost('resolution_status');
        $update = $this->request->getPost('student_update');
        if (!is_string($outcome) || !is_string($update)) {
            return $dashboard->with('error', 'A resolution and a student update are required.');
        }
        try {
            $closed = $progress->close((int) $id, $outcome, $update);
        } catch (\InvalidArgumentException $e) {
            return $dashboard->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Could not save the vent resolution for entry {id}: {err}', ['id' => (int) $id, 'err' => $e->getMessage()]);
            return $dashboard->with('error', 'The resolution could not be saved. Please try again.');
        }
        if (!$closed) {
            return $dashboard->with('error', 'The vent is archived, unavailable, or already has an outcome.');
        }
        $this->logAudit('RESOLVE', 'vent', (int) $id);
        return $dashboard->with('message', 'Resolution saved and the student can view your update in My vents.');
    }

    public function undoVent($id)
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $progress = new \App\Libraries\VentProgress(\Config\Database::connect());
        $dashboard = redirect()->to(site_url('admin/vents'));
        try {
            $reopened = $progress->reopen((int) $id);
        } catch (\Throwable $e) {
            log_message('error', 'Could not undo vent resolution for entry {id}: {err}', ['id' => (int) $id, 'err' => $e->getMessage()]);
            return $dashboard->with('error', 'Could not undo the vent resolution. Please try again.');
        }
        if (!$reopened) {
            return $dashboard->with('error', 'The vent is archived, unavailable, or already pending.');
        }
        $this->logAudit('UNDO_TO_PENDING', 'vent', (int) $id);
        return $dashboard->with('message', 'Vent resolution undone and returned to pending.');
    }

    public function deleteVent($id)
    {
        return $this->setArchiveState('vent_logs', (int) $id, \App\Libraries\ManilaTime::now(), 'SOFT_DELETE', 'vent', '/admin/dashboard', "Vent Entry #$id archived (soft-deleted).");
    }

    public function deleteMultipleVents()
    {
        return $this->setBulkArchiveState('vent_logs', 'vent_ids', \App\Libraries\ManilaTime::now(), 'BULK_SOFT_DELETE', 'vent', '/admin/dashboard', 'Vents archived (soft-deleted).', 'No vents selected for deletion.');
    }

    public function restoreVent($id)
    {
        return $this->setArchiveState('vent_logs', (int) $id, null, 'RESTORE', 'vent', '/admin/dashboard', "Vent Entry #$id unarchived and restored.");
    }

    public function restoreMultipleVents()
    {
        return $this->setBulkArchiveState('vent_logs', 'vent_ids', null, 'BULK_RESTORE', 'vent', '/admin/dashboard', 'Vents unarchived and restored.', 'No vents selected for restoration.');
    }

    public function fetchIncidents()
    {
        if (!session()->get('isLoggedIn') || (int) session()->get('role') !== 1) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();
        $isArchived = $this->request->getGet('archived') == '1';
        $hasBullyCol = $this->tableHasColumn($db, 'bully_reports', 'bully_student_id');
        $hasVictimCol = $this->tableHasColumn($db, 'bully_reports', 'victim_student_id');
        $hasDeletedCol = $this->tableHasColumn($db, 'bully_reports', 'deleted_at');

        $select = 'bully_reports.*, bully_reports.incident_details as description, bully_reports.reporter_student_id as reporter_id, users.name, users.parent_phone, users.parent_email, users.is_locked as reporter_is_locked';
        if ($hasBullyCol) {
            $select .= ', accused.name as accused_name';
        }
        if ($hasVictimCol) {
            $select .= ', victim.name as victim_name';
        }

        $query = $db->table('bully_reports')
            ->select($select)
            ->join('users', 'users.id = bully_reports.reporter_student_id', 'left');

        if ($hasBullyCol) {
            $query->join('users accused', 'accused.id = bully_reports.bully_student_id', 'left');
        }
        if ($hasVictimCol) {
            $query->join('users victim', 'victim.id = bully_reports.victim_student_id', 'left');
        }

        if ($hasDeletedCol) {
            if ($isArchived) {
                $query->where('bully_reports.deleted_at IS NOT NULL');
            } else {
                $query->where('bully_reports.deleted_at IS NULL');
            }
        }

        $incidents = $query->orderBy('bully_reports.created_at', 'DESC')
            ->limit(500)
            ->get()->getResultArray();

        $this->decryptRowsField($incidents, 'description');
        $this->redactUnsafeGuardianContacts($incidents, 'reporter_student_id', $db);
        $includeRestrictions = $this->request->getGet('include_reporting_restrictions') === '1';
        $restrictedStudents = $includeRestrictions
            ? $db->table('users')->select('id, name')->where('role_id', 0)->where('is_locked', 1)
                ->orderBy('name', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray()
            : [];
        $strikeCounts = $this->activeStrikeCountsByStudent($db, array_merge(
            array_column($incidents, 'reporter_student_id'),
            array_column($restrictedStudents, 'id')
        ));

        foreach ($incidents as &$incident) {
            $descText = is_string($incident['description'] ?? null) ? $incident['description'] : '';
            $accused = trim((string) ($incident['accused_name'] ?? ''));
            if ($accused === '' && preg_match('/^REPORTED AGGRESSOR\(S\):\s*(.+)$/mi', $descText, $match)) {
                $parsed = trim($match[1]);
                if ($parsed !== '' && strcasecmp($parsed, 'N/A') !== 0) {
                    $accused = $parsed;
                }
            }
            $incident['perpetrator_name'] = $accused !== '' ? $accused : null;

            $victim = trim((string) ($incident['victim_name'] ?? ''));
            if ($victim === '' && preg_match('/^TARGETED STUDENT:\s*(.+)$/mi', $descText, $match)) {
                $parsed = trim($match[1]);
                if ($parsed !== '' && strcasecmp($parsed, 'Self') !== 0) {
                    $victim = $parsed;
                }
            }
            $incident['victim_name'] = $victim !== '' ? $victim : null;

            $reporterId = (int) ($incident['reporter_student_id'] ?? 0);
            $incident['reporter_is_locked'] = !empty($incident['reporter_is_locked']) ? 1 : 0;
            $incident['reporter_strike_count'] = $reporterId > 0 ? ($strikeCounts[$reporterId] ?? 0) : 0;
            unset($incident['incident_details'], $incident['accused_name']);
        }
        unset($incident);

        $feed = $incidents;
        if ($includeRestrictions) {
            foreach ($restrictedStudents as &$student) {
                $student['strike_count'] = $strikeCounts[(int) $student['id']] ?? 0;
            }
            unset($student);
            $feed = ['incidents' => $incidents, 'restricted_students' => $restrictedStudents];
        }

        return $this->response->setHeader('Cache-Control', 'private, no-store')->setJSON($feed);
    }

    public function resolveIncident($id)
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $db = \Config\Database::connect();
        $db->table('bully_reports')->where('id', $id)->where('status', 'verified')
            ->where('deleted_at', null)->update(['status' => 'resolved'] + \App\Libraries\ManilaTime::stampFields($db, 'bully_reports', ['updated_at']));
        if ($db->affectedRows() !== 1) {
            return redirect()->to('/admin/incidents')->with('error', 'Only an active, verified report can be closed. Refresh the incidents list to check its status.');
        }
        $this->logAudit('RESOLVE', 'incident', (int) $id);
        return redirect()->to('/admin/incidents')->with('message', "Incident Report #$id closed. Its student-facing status has been updated.");
    }

    /**
     * Stage 2: Counselor Verification — Triggers Automated Parent SMS & Email Blast
     * 
     * This is the thesis core feature: "Automated Parent SMS Alerts"
     * The automation is counselor-gated to prevent fake/malicious reports from 
     * triggering parent panic. The counselor clicks one button, and the entire
     * notification pipeline fires automatically — no typing, no manual selection.
     */
    public function verifyIncident($id)
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $hasDeletedCol = $this->tableHasColumn($db, 'bully_reports', 'deleted_at');

        // Fetch the full report record first
        $reportQuery = $db->table('bully_reports')->where('id', (int) $id);
        if ($hasDeletedCol) {
            $reportQuery->where('deleted_at IS NULL');
        }
        $report = $reportQuery->get()->getRow();
        if (!$report) {
            return redirect()->to('/admin/incidents')->with('error', "Report #$id not found.");
        }

        // Guard against duplicate verification / duplicate parent alerts
        $updateQuery = $db->table('bully_reports')
            ->where('id', (int) $id)
            ->where('status', 'pending_review');
        if ($hasDeletedCol) {
            $updateQuery->where('deleted_at IS NULL');
        }
        $updateQuery->update(['status' => 'verified'] + \App\Libraries\ManilaTime::stampFields($db, 'bully_reports', ['updated_at']));
        if ($db->affectedRows() !== 1) {
            return redirect()->to('/admin/incidents')->with('error', "Incident Report #$id is already reviewed and cannot be verified again.");
        }
        $this->logAudit('VERIFY_AND_ALERT', 'incident', (int) $id);

        // --- Execute Automated Parent SMS & Email Blast (Stage 2) ---
        $smsAccepted = 0;
        $smsUnconfirmed = 0;

        if (!empty($report->victim_student_id)) {
            $this->notifyIncidentParent(
                $db,
                (int) $id,
                (int) $report->victim_student_id,
                'victim',
                'SVBSM Guidance Alert: A verified report indicates your child may be involved in a bullying incident as a victim. Please offer a warm check-in with your child tonight. Our counselors have confirmed the report and are actively investigating.',
                $smsAccepted,
                $smsUnconfirmed
            );
        }

        if (!empty($report->bully_student_id)) {
            $this->notifyIncidentParent(
                $db,
                (int) $id,
                (int) $report->bully_student_id,
                'bully',
                'SVBSM Guidance Alert: A verified report involving your child regarding a disciplinary incident has been confirmed by our guidance team. Our administration is currently investigating. Please contact the school office tomorrow.',
                $smsAccepted,
                $smsUnconfirmed
            );
        }

        return redirect()->to('/admin/incidents')->with('message', "Incident Report #$id VERIFIED. SMS gateway accepted {$smsAccepted} request(s); delivery is not yet confirmed. {$smsUnconfirmed} SMS request(s) were not confirmed. Email notifications were attempted for available contacts.");
    }

    public function rejectIncident($id)
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();

        $outcome = $this->request->getPost('outcome');
        $back = redirect()->to('/admin/incidents');
        if (!in_array($outcome, ['closed_unverified', 'confirmed_false'], true)) {
            return $back->with('error', 'Choose a review outcome for this report.');
        }

        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $hasDeletedCol = $this->tableHasColumn($db, 'bully_reports', 'deleted_at');
        $reportQuery = $db->table('bully_reports')->where('id', (int) $id);
        if ($hasDeletedCol) {
            $reportQuery->where('deleted_at', null);
        }
        $report = $reportQuery->get()->getRow();
        if (!$report) {
            return $back->with('error', "Report #$id not found.");
        }

        $reporterId = (int) $report->reporter_student_id;
        $student = null;
        $totalStrikes = 0;
        $newLock = false;
        $db->transStart();
        if ($outcome === 'confirmed_false' && $reporterId > 0) {
            // Serialize confirmed findings for the same student before counting strikes.
            $sql = 'SELECT id, name, parent_phone, parent_email, is_locked FROM users WHERE id = ? AND role_id = 0';
            $student = $db->query($sql . ($db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : ''), [$reporterId])->getRow();
        }

        $updateQuery = $db->table('bully_reports')->where('id', (int) $id)->where('status', 'pending_review');
        if ($hasDeletedCol) {
            $updateQuery->where('deleted_at', null);
        }
        $updateQuery->update(['status' => $outcome] + \App\Libraries\ManilaTime::stampFields($db, 'bully_reports', ['updated_at']));
        if ($db->affectedRows() !== 1) {
            $db->transComplete();
            return $back->with('error', "Incident Report #$id could not be updated. Refresh the list and check its status.");
        }
        $this->logAudit($outcome === 'confirmed_false' ? 'CONFIRM_FALSE_REPORT' : 'CLOSE_UNVERIFIED_REPORT', 'incident', (int) $id);
        if ($student) {
            $totalStrikes = $this->activeStrikeCountsByStudent($db, [$reporterId])[$reporterId] ?? 0;
            if ($totalStrikes >= 3 && empty($student->is_locked)) {
                $db->table('users')->where('id', $reporterId)->where('role_id', 0)
                    ->update(['is_locked' => 1] + \App\Libraries\ManilaTime::stampFields($db, 'users', ['updated_at']));
                $newLock = $db->affectedRows() === 1;
                if ($newLock) {
                    $this->logAudit('AUTO_LOCK_CONFIRMED_REPORTS', 'user', $reporterId);
                }
            }
        }
        if (!$db->transComplete()) {
            return $back->with('error', "Incident Report #$id could not be updated. Try again.");
        }

        if ($outcome === 'closed_unverified') {
            return $back->with('message', "Incident Report #$id closed as unverified.");
        }

        if ($newLock) {
            if ($student) {
                $this->routeGuardianContact($db, $student, $reporterId);
                $lockMsg = "SVBSM Guidance Alert: Your child ({$student->name}) has had their incident reporting privileges temporarily suspended due to 3 confirmed false reports. To restore access, please visit the Guidance Office for a disciplinary meeting.";
                if (!empty($student->parent_phone))
                    $this->sendLocalSms($student->parent_phone,
                        'SVBSM Guidance: Reporting access for your child was suspended after confirmed false reports. Please contact the Guidance Office.',
                        "incident:{$id}:account-lock-parent");
                if (!empty($student->parent_email))
                    $this->sendLocalEmail($student->parent_email, $lockMsg);
            }
            return $back->with('message', "Incident Report #$id confirmed false. Reporting access was suspended.");
        }
        if ($totalStrikes === 2) {
            if ($student) {
                $this->routeGuardianContact($db, $student, $reporterId);
                $parentMsg = "SVBSM Guidance Notice: Your child ({$student->name}) has received a 2nd warning for filing false incident reports on the StudentShield system. One more violation will result in temporary suspension of their reporting privileges. Please discuss responsible use of the school's safety tools with your child.";
                if (!empty($student->parent_phone))
                    $this->sendLocalSms($student->parent_phone,
                        'SVBSM Guidance: Please contact the Guidance Office about the second warning for false StudentShield reports involving your child.',
                        "incident:{$id}:strike-2-parent");
                if (!empty($student->parent_email))
                    $this->sendLocalEmail($student->parent_email, $parentMsg);
            }
        }

        return $back->with('message', "Incident Report #$id confirmed false.");
    }

    /**
     * Undo a verification or rejection — resets the report back to pending_review.
     * If undoing a false-report rejection brings active strikes below 3, lifts the reporting lock.
     */
    public function undoIncident($id)
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $hasDeletedCol = $this->tableHasColumn($db, 'bully_reports', 'deleted_at');

        $reportQuery = $db->table('bully_reports')->where('id', (int) $id);
        if ($hasDeletedCol) {
            $reportQuery->where('deleted_at IS NULL');
        }
        $report = $reportQuery->get()->getRow();
        if (!$report || !in_array((string) $report->status, ['verified', 'closed_unverified', 'confirmed_false', 'rejected_fake'], true)) {
            return redirect()->to('/admin/incidents')->with('error', "Only an active reviewed report can be reset to Pending Review.");
        }

        $previousStatus = (string) $report->status;
        $reporterId = (int) $report->reporter_student_id;
        $db->transStart();
        if ($previousStatus === 'confirmed_false' && $reporterId > 0 && $db->DBDriver === 'MySQLi') {
            $db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$reporterId]);
        }
        $updateQuery = $db->table('bully_reports')
            ->where('id', (int) $id)
            ->where('status', $previousStatus);
        if ($hasDeletedCol) {
            $updateQuery->where('deleted_at IS NULL');
        }
        $updateQuery->update(['status' => 'pending_review'] + \App\Libraries\ManilaTime::stampFields($db, 'bully_reports', ['updated_at']));
        if ($db->affectedRows() !== 1) {
            $db->transComplete();
            return redirect()->to('/admin/incidents')->with('error', "Incident Report #$id could not be reset. Refresh the list and try again.");
        }
        $this->logAudit('UNDO_TO_PENDING', 'incident', (int) $id);

        $unlockNote = '';
        if ($previousStatus === 'confirmed_false' && $reporterId > 0) {
            $remainingStrikes = $this->activeStrikeCountsByStudent($db, [$reporterId])[$reporterId] ?? 0;
            $latestLockAction = $db->table('audit_logs')->select('action')
                ->where('entity_id', $reporterId)->whereIn('entity_type', ['user', 'student'])
                ->whereIn('action', ['AUTO_LOCK_ACCOUNT', 'AUTO_LOCK_CONFIRMED_REPORTS', 'LOCK_REPORTING', 'UNLOCK_REPORTING', 'AUTO_UNLOCK_REPORTING'])
                ->orderBy('id', 'DESC')->get(1)->getRowArray()['action'] ?? null;
            if ($remainingStrikes < 3 && $latestLockAction === 'AUTO_LOCK_CONFIRMED_REPORTS') {
                $reporter = $db->table('users')
                    ->select('id, is_locked')
                    ->where('id', $reporterId)
                    ->where('role_id', 0)
                    ->get()->getRowArray();
                if ($reporter && !empty($reporter['is_locked'])) {
                    $db->table('users')->where('id', $reporterId)->where('role_id', 0)->update(
                        ['is_locked' => 0] + \App\Libraries\ManilaTime::stampFields($db, 'users', ['updated_at'])
                    );
                    $this->logAudit('AUTO_UNLOCK_REPORTING', 'student', $reporterId);
                    $unlockNote = ' Student reporting privileges were automatically restored (active strikes are now below 3).';
                }
            }
        }

        if (!$db->transComplete()) {
            return redirect()->to('/admin/incidents')->with('error', "Incident Report #$id could not be reset. Try again.");
        }
        return redirect()->to('/admin/incidents')->with('message', "Incident Report #$id has been reset to Pending Review.{$unlockNote}");
    }

    /**
     * Counselor-only endpoint to lift or apply a student's incident reporting lock (users.is_locked).
     */
    public function updateReportingLock($studentId)
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $wantsJson = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'json');
        $locked = $this->request->getPost('locked');
        if (!in_array($locked, ['0', '1'], true)) {
            if ($wantsJson) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'error' => 'Specify whether incident reporting should be locked or unlocked.',
                    'csrf' => csrf_hash(),
                ]);
            }
            return redirect()->to('/admin/incidents')->with('error', 'Invalid reporting lock request.');
        }

        $targetId = (int) $studentId;
        $db = \Config\Database::connect();
        \App\Libraries\ManilaTime::syncDatabaseSession($db);
        $student = $db->table('users')
            ->select('id, name, is_locked')
            ->where('id', $targetId)
            ->where('role_id', 0)
            ->get()->getRowArray();
        if (!$student) {
            if ($wantsJson) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status' => 'error',
                    'error' => 'Student not found.',
                    'csrf' => csrf_hash(),
                ]);
            }
            return redirect()->to('/admin/incidents')->with('error', 'Student account not found.');
        }

        $nextLocked = (int) $locked;
        $db->table('users')
            ->where('id', $targetId)
            ->where('role_id', 0)
            ->update(['is_locked' => $nextLocked] + \App\Libraries\ManilaTime::stampFields($db, 'users', ['updated_at']));

        $this->logAudit($nextLocked === 0 ? 'UNLOCK_REPORTING' : 'LOCK_REPORTING', 'student', $targetId);
        $studentName = (string) ($student['name'] ?? ('Student #' . $targetId));
        $message = $nextLocked === 0
            ? "Incident reporting access restored for {$studentName}."
            : "Incident reporting access paused for {$studentName}.";

        if ($wantsJson) {
            return $this->response
                ->setHeader('Cache-Control', 'private, no-store')
                ->setJSON([
                    'status' => 'success',
                    'is_locked' => $nextLocked,
                    'message' => $message,
                    'csrf' => csrf_hash(),
                ]);
        }

        return redirect()->to('/admin/incidents')->with('message', $message);
    }

    private function sendLocalSms($phone, $message, string $eventKey)
    {
        if (empty($phone))
            return false;

        $result = \Config\Services::smsGateway()->send((string) $phone, (string) $message, $eventKey);
        \App\Libraries\AlertLog::record('SMS (Gateway)', (string) $phone, (string) $message, $result);
        return $result['accepted'];
    }

    private function sendLocalEmail($emailAddress, $messageBody)
    {
        if (empty($emailAddress))
            return false;
        try {
            $email = \Config\Services::email();

            $smtpUser = env('email.SMTPUser', '');
            $smtpPass = env('email.SMTPPass', '');
            if (empty($smtpUser) || empty($smtpPass)) {
                \App\Libraries\AlertLog::record('Email', (string) $emailAddress, (string) $messageBody, ['accepted' => false, 'state' => 'NotConfigured']);
                return false;
            }

            $email->initialize([
                'protocol' => 'smtp',
                'SMTPHost' => env('email.SMTPHost', 'smtp.gmail.com'),
                'SMTPUser' => $smtpUser,
                'SMTPPass' => $smtpPass,
                'SMTPPort' => (int) env('email.SMTPPort', 587),
                'SMTPCrypto' => env('email.SMTPCrypto', 'tls'),
                'SMTPTimeout' => 5,
                'mailType' => 'html',
                'charset' => 'utf-8',
            ]);

            $email->setFrom($smtpUser, 'SVBSM Wellness Team');
            $email->setTo($emailAddress);
            $email->setSubject('StudentShield: Protective Services Notification');
            $email->setMessage("<div style='font-family: Arial; padding: 20px; background: #f9f9f9; border: 1px solid #ddd;'><h3>Counseling Alert</h3><p>" . esc($messageBody, 'html') . "</p></div>");
            $sent = (bool) $email->send(false);
            \App\Libraries\AlertLog::record('Email', (string) $emailAddress, (string) $messageBody, ['accepted' => $sent, 'state' => $sent ? 'Sent' : 'Failed']);
            return $sent;
        } catch (\Exception $e) {
            \App\Libraries\AlertLog::record('Email', (string) $emailAddress, (string) $messageBody, ['accepted' => false, 'state' => 'Failed']);
            return false;
        }
    }

    public function deleteIncident($id)
    {
        return $this->setArchiveState('bully_reports', (int) $id, \App\Libraries\ManilaTime::now(), 'SOFT_DELETE', 'incident', '/admin/incidents', "Incident Report #$id archived (soft-deleted).");
    }

    public function deleteMultipleIncidents()
    {
        return $this->setBulkArchiveState('bully_reports', 'incident_ids', \App\Libraries\ManilaTime::now(), 'BULK_SOFT_DELETE', 'incident', '/admin/incidents', 'Incident Reports archived (soft-deleted).', 'No incidents selected for deletion.');
    }

    public function restoreIncident($id)
    {
        return $this->setArchiveState('bully_reports', (int) $id, null, 'RESTORE', 'incident', '/admin/incidents', "Incident Report #$id unarchived and restored.");
    }

    public function restoreMultipleIncidents()
    {
        return $this->setBulkArchiveState('bully_reports', 'incident_ids', null, 'BULK_RESTORE', 'incident', '/admin/incidents', 'Incident Reports unarchived and restored.', 'No incidents selected for restoration.');
    }

    public function fetchAlertLogs()
    {
        if (!session()->get('isLoggedIn') || (int) session()->get('role') !== 1) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setHeader('Pragma', 'no-cache');

        // Ensure alerts log file exists, otherwise return empty array
        $logFile = \App\Libraries\AlertLog::path();
        if (!file_exists($logFile)) {
            return $this->response->setJSON([]);
        }

        $logsContent = file_get_contents($logFile);
        $logs = json_decode($logsContent, true) ?: [];

        // Sort descending by timestamp
        usort($logs, function ($a, $b) {
            return (\App\Libraries\ManilaTime::unix((string) ($b['timestamp'] ?? '')) ?? 0)
                <=> (\App\Libraries\ManilaTime::unix((string) ($a['timestamp'] ?? '')) ?? 0);
        });

        // Return latest 50
        $logs = array_slice($logs, 0, 50);

        return $this->response->setJSON($logs);
    }

    public function evidence($fileName)
    {
        if (!session()->get('isLoggedIn') || (int) session()->get('role') !== 1) {
            return $this->response->setStatusCode(401)->setBody('Unauthorized');
        }

        $safeName = basename($fileName);
        $path = WRITEPATH . 'uploads/evidence/' . $safeName;
        if (!is_file($path)) {
            return $this->response->setStatusCode(404)->setBody('Evidence not found');
        }

        $rawMime = mime_content_type($path) ?: 'application/octet-stream';
        $mime = strtolower(trim(explode(';', (string) $rawMime)[0]));
        $inlineMimes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'video/mp4',
            'video/webm',
            'video/quicktime',
            'video/ogg',
        ];
        $isSafeInline = in_array($mime, $inlineMimes, true);
        $disposition = $isSafeInline ? 'inline' : 'attachment';
        $headerName = preg_replace('/[^A-Za-z0-9._-]/', '_', $safeName) ?: 'evidence.bin';

        return $this->response
            ->setHeader('Content-Type', $isSafeInline ? $mime : 'application/octet-stream')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $headerName . '"')
            ->setBody(file_get_contents($path));
    }

    public function getStudentProfile($id)
    {
        if (!session()->get('isLoggedIn') || (int) session()->get('role') !== 1) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $db = \Config\Database::connect();

        // 1. Fetch User Data
        $user = $db->table('users')
            ->select('users.id, users.name, users.role_id AS role, users.is_locked, users.created_at,
                      users.student_id, users.section, users.adviser_name, users.grade_level,
                      users.parent_phone,
                      users.parent_email')
            ->where('users.id', $id)
            ->where('users.role_id', 0)
            ->get()->getRowArray();
        if (!$user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'User not found']);
        }

        // Remove sensitive info & apply unsafe guardian contact redaction
        unset($user['password_hash']);
        $guardianSafety = \App\Libraries\GuardianAlertRouting::settings($db, (int) $id);
        $guardianRoute = \App\Libraries\GuardianAlertRouting::resolve($user, $guardianSafety);
        if ($guardianSafety === null || !empty($guardianSafety['unsafe_guardian'])) {
            $user['parent_phone'] = $guardianRoute['phone'];
            $user['parent_email'] = $guardianRoute['email'];
            $user['guardian_unsafe'] = true;
        } else {
            $user['guardian_unsafe'] = false;
        }
        $user['is_locked'] = !empty($user['is_locked']) ? 1 : 0;


        // Fetch the latest entries, then present the chart in chronological order.
        $vents = array_reverse($db->table('vent_logs')
            ->where('user_id', $id)
            ->where('deleted_at IS NULL')
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(30)
            ->get()->getResultArray());
        $vents = \App\Libraries\VentRiskAnalyzer::recomputeBatchTrajectories($vents);

        $encrypter = \Config\Services::encrypter();
        $timelineData = [];
        foreach ($vents as &$vent) {
            try {
                if (ctype_xdigit($vent['raw_text'])) {
                    $vent['raw_text'] = $encrypter->decrypt(hex2bin($vent['raw_text']));
                }
            } catch (\Exception $e) {
            }

            // Format for ApexCharts datetime axis (timestamps in ms)
            $risk = $vent['risk_level'] ?? 'LOW';
            $riskUpper = strtoupper($risk);
            if ($riskUpper === 'CRITICAL')
                $y = 100;
            elseif ($riskUpper === 'HIGH')
                $y = 75;
            elseif ($riskUpper === 'MEDIUM')
                $y = 50;
            else
                $y = 25;

            $timelineData[] = [
                'x'                    => (\App\Libraries\ManilaTime::unix((string) ($vent['created_at'] ?? '')) ?? 0) * 1000,
                'y'                    => $y,
                'risk_label'           => $riskUpper,
                'sentiment'            => $vent['risk_percent'] ?? '0',
                'trajectory'           => $vent['trajectory'] ?? 'INSUFFICIENT_DATA',
                'escalation_prob'      => (float)($vent['escalation_probability'] ?? 0.0),
            ];
        }

        // 3. Fetch Involved Incidents (active records only)
        $hasIncidentDeleted = $this->tableHasColumn($db, 'bully_reports', 'deleted_at');
        $hasBullyStudentId = $this->tableHasColumn($db, 'bully_reports', 'bully_student_id');
        $incidentsQuery = $db->table('bully_reports')
            ->select($hasBullyStudentId
                ? 'id, status, created_at, reporter_student_id, victim_student_id, bully_student_id'
                : 'id, status, created_at, reporter_student_id, victim_student_id');
        if ($hasIncidentDeleted) {
            $incidentsQuery->where('deleted_at IS NULL');
        }
        $incidentsQuery->groupStart()
            ->where('reporter_student_id', $id)
            ->orWhere('victim_student_id', $id);
        if ($hasBullyStudentId) {
            $incidentsQuery->orWhere('bully_student_id', $id);
        }
        $incidents = $incidentsQuery->groupEnd()
            ->orderBy('created_at', 'DESC')
            ->limit(15)
            ->get()->getResultArray();

        $strikeCounts = $this->activeStrikeCountsByStudent($db, [(int) $id]);
        $falseReportStrikes = $strikeCounts[(int) $id] ?? 0;

        // Derive the most-recent trajectory for the counselor badge
        $latestVent = !empty($vents) ? end($vents) : null;
        $currentTrajectory       = $latestVent['trajectory']           ?? 'INSUFFICIENT_DATA';
        $currentEscalationProb   = (float)($latestVent['escalation_probability'] ?? 0.0);

        return $this->response->setHeader('Cache-Control', 'private, no-store')->setJSON([
            'user'                 => $user,
            'guardian_safety'      => $guardianSafety,
            'guardian_route_note'  => $guardianRoute['note'],
            'false_report_strikes' => $falseReportStrikes,
            'csrf'                 => csrf_hash(),
            'timeline'             => $timelineData,
            'vents'                => array_reverse($vents),
            'incidents'            => $incidents,
            'current_trajectory'   => $currentTrajectory,
            'escalation_prob'      => $currentEscalationProb,
        ]);
    }

    /**
     * Counselor-only indicator, derived from the existing approval queue.
     */
    public function pendingRegistrationCount()
    {
        if (!$this->guardStaffAccess()) return $this->forbidden();

        try {
            $count = \Config\Database::connect()->table('users')
                ->where('role_id', 0)->where('registration_status', 'pending')->countAllResults();
            return $this->response->setHeader('Cache-Control', 'no-store')->setJSON(['count' => $count]);
        } catch (\Throwable $e) {
            log_message('error', 'Pending registration count failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(503)->setJSON(['message' => 'Registration updates are unavailable.']);
        }
    }

    public function pendingRegistrations()
    {
        if (!$this->hasRole(1) && !$this->hasRole(2)) return $this->forbidden();

        $db = \Config\Database::connect();

        $registrationStatus = (string) ($this->request->getGet('status') ?? 'pending');
        if (!in_array($registrationStatus, ['pending', 'approved', 'rejected', 'archived'], true)) return $this->response->setStatusCode(422);
        $pendingUsers = [];
        try {
            $pendingUsers = $db->table('users')
                ->select('users.id as user_id, users.name, users.created_at, users.student_id, users.lrn, users.grade_level, users.section, users.parent_phone, users.parent_email,
                    gc.phone as verified_phone, gc.verified_name, gc.guardian_name, gc.response, gc.responded_at, gc.sms_state, gc.requested_at, gc.expires_at')
                ->join('guardian_consents gc', 'gc.user_id = users.id', 'left')
                ->where('users.role_id', 0)
                ->where('users.registration_status', $registrationStatus)
                ->orderBy('users.created_at', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'AdminController::pendingRegistrations query failed: ' . $e->getMessage());
            return $this->response->setStatusCode(503)->setBody('Registrations are unavailable. Check that the guardian consent database update is installed.');
        }

        $this->response->setHeader('Cache-Control', 'private, no-store');
        return view('admin_pending_registrations', [
            'pendingUsers' => $pendingUsers, 'registrationStatus' => $registrationStatus,
            'canVerifyContact' => $this->hasRole(2),
        ]);
    }

    /**
     * Approve a pending student account.
     */
    public function archiveRegistration(int $id)
    {
        if (!$this->hasRole(2)) return $this->forbidden();
        $back = redirect()->to(site_url('admin/pending-registrations'));
        $db = \Config\Database::connect();
        $userUpdate = ['registration_status' => 'archived', 'is_active' => 0, 'remember_token' => null]
            + \App\Libraries\ManilaTime::stampFields($db, 'users', ['updated_at']);
        $db->table('users')->where('id', $id)->where('role_id', 0)->where('registration_status', 'pending')
            ->update($userUpdate);
        if ($db->affectedRows() !== 1) {
            return $back->with('error', 'Only pending student registrations can be archived.');
        }
        \App\Libraries\GuardianConsent::clearTokens($id);
        $this->logAudit('STUDENT_REGISTRATION_ARCHIVED', 'user', $id);
        return $back->with('success', 'Registration archived. Any outstanding consent link is closed.');
    }

    public function approveStudent($userId)
    {
        return $this->decideRegistration((int) $userId, 'approved');
    }

    public function rejectStudent($userId)
    {
        return $this->decideRegistration((int) $userId, 'rejected');
    }

    private function decideRegistration(int $id, string $status)
    {
        if (!$this->hasRole(1)) return $this->forbidden();
        if (strtoupper($this->request->getMethod()) !== 'POST') return $this->response->setStatusCode(405);
        $wantsJson = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'json');
        $errorResponse = function (int $code, string $message) use ($wantsJson) {
            if ($wantsJson) {
                return $this->response->setStatusCode($code)->setJSON(['status' => 'error', 'message' => $message]);
            }
            return redirect()->to('/admin/pending-registrations')->with('error', $message);
        };
        $db = \Config\Database::connect();
        if ($status === 'approved') {
            $db->transBegin();
            try {
                $user = \App\Libraries\GuardianConsent::lockStudent($db, $id);
                $consent = $db->table('guardian_consents')->where('user_id', $id)->where('response', 'accepted')->get()->getRowArray();
                if (!$user || !$consent) {
                    $db->transRollback();
                    return $errorResponse(409, 'A pending registration needs accepted guardian consent before approval.');
                }
            } catch (\Throwable $e) {
                $db->transRollback();
                return $errorResponse(503, 'Guardian consent could not be checked.');
            }
        }
        $userUpdate = [
            'registration_status' => $status,
            'is_active' => $status === 'approved' ? 1 : 0,
            'remember_token' => null,
        ] + \App\Libraries\ManilaTime::stampFields($db, 'users', ['updated_at']);
        if ($status === 'approved') $userUpdate['parent_phone'] = $consent['phone'];
        $db->table('users')->where('id', $id)->where('role_id', 0)->where('registration_status', 'pending')
            ->update($userUpdate);
        if ($db->affectedRows() !== 1 || ($status === 'approved' && (!$db->transStatus() || !$db->transCommit()))) {
            if ($status === 'approved') $db->transRollback();
            return $errorResponse(409, 'Registration could not be updated.');
        }
        \App\Libraries\GuardianConsent::clearTokens($id);
        $this->logAudit($status === 'approved' ? 'STUDENT_APPROVED' : 'STUDENT_REGISTRATION_REJECTED', 'user', $id);
        if ($wantsJson) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Registration ' . $status . '.']);
        }
        return redirect()->to('/admin/pending-registrations')->with('success', 'Registration ' . $status . '.');
    }

    /**
     * Batch-count active false-report strikes per student ID to avoid N+1 queries.
     *
     * @param array<int|string|null> $studentIds
     * @return array<int, int>
     */
    private function activeStrikeCountsByStudent($db, array $studentIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn (int $v) => $v > 0)));
        if ($ids === []) {
            return [];
        }
        $query = $db->table('bully_reports')
            ->select('reporter_student_id, COUNT(*) AS strike_count')
            ->whereIn('reporter_student_id', $ids)
            ->where('status', 'confirmed_false');
        if ($this->tableHasColumn($db, 'bully_reports', 'deleted_at')) {
            $query->where('deleted_at IS NULL');
        }
        $rows = $query->groupBy('reporter_student_id')->get()->getResultArray();
        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['reporter_student_id']] = (int) $row['strike_count'];
        }
        return $counts;
    }

    private function tableHasColumn($db, string $table, string $column): bool
    {
        try {
            return in_array($column, $db->getFieldNames($table), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function redactUnsafeGuardianContacts(array &$rows, string $userIdKey, $db): void
    {
        if ($rows === []) {
            return;
        }

        $safetyByUser = \App\Libraries\GuardianAlertRouting::settingsForUsers($db, array_column($rows, $userIdKey));
        foreach ($rows as &$row) {
            $uid = (int) ($row[$userIdKey] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $settings = $safetyByUser[$uid] ?? null;
            if ($settings === null) {
                $row['parent_phone'] = null;
                $row['parent_email'] = null;
                continue;
            }
            if (!empty($settings['unsafe_guardian'])) {
                $route = \App\Libraries\GuardianAlertRouting::resolve([
                    'parent_phone' => $row['parent_phone'] ?? null,
                    'parent_email' => $row['parent_email'] ?? null,
                ], $settings);
                $row['parent_phone'] = $route['phone'];
                $row['parent_email'] = $route['email'];
                $row['guardian_unsafe'] = true;
            }
        }
        unset($row);
    }

    private function decryptRowsField(array &$rows, string $field): void
    {
        $encrypter = \Config\Services::encrypter();
        foreach ($rows as &$row) {
            try {
                if (isset($row[$field]) && is_string($row[$field]) && ctype_xdigit($row[$field])) {
                    $row[$field] = $encrypter->decrypt(hex2bin($row[$field]));
                }
            } catch (\Exception $e) {
                // Fallback for older plain-text entries
            }
        }
    }

    private function setArchiveState(
        string $table,
        int $id,
        ?string $deletedAt,
        string $auditAction,
        string $entity,
        string $redirectUrl,
        string $message
    ) {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $db = \Config\Database::connect();
        $db->table($table)->where('id', $id)->update(['deleted_at' => $deletedAt]);
        $this->logAudit($auditAction, $entity, $id);
        return redirect()->to($redirectUrl)->with('message', $message);
    }

    private function setBulkArchiveState(
        string $table,
        string $postKey,
        ?string $deletedAt,
        string $auditAction,
        string $entity,
        string $redirectUrl,
        string $successSuffix,
        string $emptyError
    ) {
        if (!$this->guardStaffAccess()) return $this->forbidden();
        $ids = $this->request->getPost($postKey);
        if (!empty($ids) && is_array($ids)) {
            $db = \Config\Database::connect();
            $db->table($table)->whereIn('id', $ids)->update(['deleted_at' => $deletedAt]);
            $this->logAudit($auditAction, $entity, 0);
            return redirect()->to($redirectUrl)->with('message', count($ids) . ' ' . $successSuffix);
        }
        return redirect()->to($redirectUrl)->with('error', $emptyError);
    }

    private function notifyIncidentParent(
        $db,
        int $incidentId,
        int $studentUserId,
        string $roleLabel,
        string $emailMessage,
        int &$smsAccepted,
        int &$smsUnconfirmed
    ): void {
        $student = $db->table('users')
            ->select('users.*')
            ->where('users.id', $studentUserId)
            ->get()->getRow();
        if (!$student) {
            return;
        }
        $this->routeGuardianContact($db, $student, $studentUserId);
        if (!empty($student->parent_phone)) {
            $accepted = $this->sendLocalSms(
                $student->parent_phone,
                'SVBSM Guidance: A verified incident involving your child needs follow-up. Please contact the Guidance Office.',
                "incident:{$incidentId}:verified-{$roleLabel}-parent"
            );
            $accepted ? $smsAccepted++ : $smsUnconfirmed++;
        }
        if (!empty($student->parent_email)) {
            $this->sendLocalEmail($student->parent_email, $emailMessage);
        }
    }
    private function routeGuardianContact($db, object $student, int $userId): void
    {
        $settings = \App\Libraries\GuardianAlertRouting::settings($db, $userId);
        $route = \App\Libraries\GuardianAlertRouting::resolve((array) $student, $settings);
        $student->parent_phone = $route['phone'];
        $student->parent_email = $route['email'];
        if ($route['blocked']) {
            $this->logAudit('GUARDIAN_OUTREACH_REQUIRED', 'student', $userId);
        }
    }

}
