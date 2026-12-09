<?php
namespace Tests\Unit;

use App\Controllers\AdminController;
use App\Controllers\UserController;
use App\Controllers\PrincipalController;
use App\Filters\AuthFilter;
use App\Libraries\AuditTrail;
use App\Libraries\RoleAccess;
use App\Libraries\SchoolAnalytics;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class RoleSeparationTest extends CIUnitTestCase
{
    private $rbacDb;
    private array $connections;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['url', 'form']);
        $this->rbacDb = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true], false);
        $property = new \ReflectionProperty(Database::class, 'instances');
        $property->setAccessible(true);
        $this->connections = $property->getValue();
        $property->setValue(null, ['tests' => $this->rbacDb]);
        foreach ([
            'users' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, password_hash TEXT, role_id INTEGER, is_active INTEGER DEFAULT 1, access_disabled INTEGER DEFAULT 0, registration_status TEXT DEFAULT "approved", auth_version INTEGER DEFAULT 1, remember_token TEXT, is_locked INTEGER DEFAULT 0, created_at TEXT, updated_at TEXT, email TEXT, phone TEXT, student_id TEXT UNIQUE, lrn TEXT UNIQUE, grade_level TEXT, section TEXT, parent_email TEXT, parent_phone TEXT, adviser_name TEXT',
            'guardian_consents' => 'user_id INTEGER PRIMARY KEY, verified_by INTEGER, phone TEXT, verified_name TEXT, token_hash TEXT UNIQUE, notice TEXT, requested_at TEXT, expires_at TEXT, sms_state TEXT, response TEXT, guardian_name TEXT, responded_at TEXT',
            'vent_logs' => 'id INTEGER PRIMARY KEY, user_id INTEGER, risk_level TEXT, status TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT, raw_text TEXT, resolution_status TEXT, student_update TEXT, student_update_read_at TEXT',
            'bully_reports' => 'id INTEGER PRIMARY KEY, reporter_student_id INTEGER, victim_student_id INTEGER, status TEXT, created_at TEXT, deleted_at TEXT, incident_details TEXT',
            'audit_logs' => 'id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, action TEXT, entity_type TEXT, entity_id INTEGER, ip_address TEXT, user_agent TEXT, created_at TEXT',
        ] as $table => $fields) $this->rbacDb->query("CREATE TABLE $table ($fields)");
        foreach ([[1, 1], [2, 2], [3, 3], [10, 0], [11, 0], [12, 0]] as [$id, $role]) {
            $this->rbacDb->table('users')->insert(['id' => $id, 'name' => $role ? 'Staff ' . $id : 'PRIVATE_STUDENT_' . $id, 'password_hash' => 'private_hash', 'role_id' => $role, 'created_at' => $id === 11 ? '2026-10-01 10:00:00' : '2026-10-15 10:00:00']);
        }
        foreach ([[10, '7', 'A'], [11, '8', 'B'], [12, '7', 'A']] as [$id, $grade, $section]) $this->rbacDb->table('users')->where('id', $id)->update([
            'student_id' => 'PRIVATE_ID_' . $id, 'grade_level' => $grade, 'section' => $section, 'parent_email' => 'private@example.test']);
        $this->rbacDb->table('users')->where('id', 12)->update(['is_active' => 0, 'registration_status' => 'pending']);
        foreach ([[1, 10, 'CRITICAL', 'Pending', '2026-10-18 09:00:00', null], [2, 10, 'HIGH', 'Reviewed', '2026-10-17 10:00:00', null], [3, 11, 'LOW', 'Pending', '2026-10-10 10:00:00', null], [4, 12, 'HIGH', 'Flagged', '2026-10-18 10:00:00', null], [5, 10, 'CRITICAL', 'Pending', '2026-10-18 10:00:00', '2026-10-18']] as [$id, $student, $risk, $state, $date, $deleted]) {
            $this->rbacDb->table('vent_logs')->insert(['id' => $id, 'user_id' => $student, 'risk_level' => $risk, 'status' => $state, 'created_at' => $date, 'deleted_at' => $deleted, 'raw_text' => 'PRIVATE_TEXT']);
        }
        $this->rbacDb->table('bully_reports')->insert(['id' => 1, 'reporter_student_id' => 11, 'victim_student_id' => 10, 'status' => 'pending_review', 'created_at' => '2026-10-18 11:00:00', 'incident_details' => 'PRIVATE_INCIDENT']);
    }

    protected function tearDown(): void
    {
        \App\Libraries\GuardianConsent::clearTokens(12);
        unset($_ENV['staffLogin.otpEnabled']);
        unset($_ENV['staffLogin.demoOtpBypassEnabled']);
        session()->destroy();
        $property = new \ReflectionProperty(Database::class, 'instances'); $property->setAccessible(true); $property->setValue(null, $this->connections);
        parent::tearDown();
    }

    private function login(int $role): void
    {
        session()->set(['isLoggedIn' => true, 'role' => $role, 'user_id' => $role === 0 ? 10 : $role, 'auth_version' => 1, 'last_activity' => time(), 'denial_logged_at' => time()]);
    }

    private function request(string $path, string $method = 'GET', array $post = [])
    {
        $config = new \Config\App(); $config->proxyIPs = [];
        service('superglobals')->setServer('REMOTE_ADDR', '192.0.2.10');
        service('superglobals')->setPostArray($post);
        $request = new \CodeIgniter\HTTP\IncomingRequest($config, new \CodeIgniter\HTTP\SiteURI($config, $path), null, new \CodeIgniter\HTTP\UserAgent());
        $request->setMethod($method); $request->setHeader('Accept', 'application/json');
        Services::injectMock('request', $request);
        return $request;
    }

    private function controller(string $class, string $path, array $post = [])
    {
        Services::resetSingle('response'); $controller = new $class();
        $controller->initController($this->request($path, 'POST', $post), Services::response(), Services::logger());
        return $controller;
    }

    public function testStudentReportTrackingIsPrivateAndReflectsUpdates(): void
    {
        $this->login(0);
        $this->rbacDb->table('bully_reports')->insert(['id' => 731, 'reporter_student_id' => 10, 'status' => 'pending_review', 'created_at' => '2026-11-01 10:00:00', 'incident_details' => 'SECRET_INVESTIGATION']);
        $this->rbacDb->table('bully_reports')->insert(['id' => 732, 'reporter_student_id' => 11, 'victim_student_id' => 10, 'status' => 'resolved', 'created_at' => '2026-11-01 11:00:00']);
        $response = $this->controller(\App\Controllers\BullyReportController::class, 'report/bullying')->index();
        $html = $response->getBody();
        $this->assertStringContainsString('Report #731', $html);
        $this->assertStringNotContainsString('Report #732', $html);
        $this->assertStringNotContainsString('SECRET_INVESTIGATION', $html);
        $this->assertStringContainsString('Your report was received and is awaiting counselor review.', $html);
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        foreach (['verified' => 'Your counselor is reviewing the report.', 'resolved' => 'The counselor has marked this report as closed.', 'rejected_fake' => 'The counselor did not verify this report.'] as $status => $text) {
            $this->rbacDb->table('bully_reports')->where('id', 731)->update(['status' => $status]);
            $response = $this->controller(\App\Controllers\BullyReportController::class, 'report/bullying')->index();
            $this->assertStringContainsString($text, $response->getBody());
        }
        foreach ([1, 2, 3] as $role) {
            $this->login($role);
            $this->assertSame(403, $this->controller(\App\Controllers\BullyReportController::class, 'report/bullying')->index()->getStatusCode());
        }
    }

    public function testVentResolutionRequiresStudentUpdateAndStaysPrivate(): void
    {
        $config = new \Config\Encryption();
        $config->key = random_bytes(32);
        \CodeIgniter\Config\Factories::injectMock('config', 'Encryption', $config);
        Services::resetSingle('encrypter');
        $ventController = \App\Controllers\VentController::class;
        try {
            $this->login(0);
            $this->assertSame(403, $this->controller(AdminController::class, 'admin/vent/resolve/1')->resolveVent(1)->getStatusCode());
            $this->login(1);
            $this->assertSame(403, $this->controller($ventController, 'student/vent/tracking')->tracking()->getStatusCode());
            foreach ([
                ['resolution_status' => 'Solved', 'student_update' => ' '],
                ['resolution_status' => 'Still Processing', 'student_update' => 'Example'],
                ['resolution_status' => 'Unsolved', 'student_update' => ['Invalid']],
            ] as $invalid) {
                $this->controller(AdminController::class, 'admin/vent/resolve/1', $invalid)->resolveVent(1);
                $this->assertNull($this->rbacDb->table('vent_logs')->where('id', 1)->get()->getRowArray()['resolution_status']);
            }
            $post = ['resolution_status' => 'Unsolved', 'student_update' => 'Please check in with Guidance <tomorrow>.'];
            $this->controller(AdminController::class, 'admin/vent/resolve/5', $post)->resolveVent(5);
            $this->assertNull($this->rbacDb->table('vent_logs')->where('id', 5)->get()->getRowArray()['resolution_status']);
            $this->controller(AdminController::class, 'admin/vent/resolve/1', $post)->resolveVent(1);
            $this->controller(AdminController::class, 'admin/vent/resolve/1', ['resolution_status' => 'Solved', 'student_update' => 'Overwrite'])->resolveVent(1);
            $closed = $this->rbacDb->table('vent_logs')->where('id', 1)->get()->getRowArray();
            $this->assertSame('Reviewed', $closed['status']);
            $this->assertSame('CRITICAL', $closed['risk_level']);
            $this->assertSame('Unsolved', $closed['resolution_status']);
            $this->assertStringNotContainsString('Guidance', $closed['student_update']);

            $this->login(0);
            $html = $this->controller($ventController, 'student/vent/tracking')->tracking()->getBody();
            $this->assertStringContainsString('Vent #1', $html);
            $this->assertStringContainsString('Please check in with Guidance &lt;tomorrow&gt;.', $html);
            $this->assertStringContainsString('New update', $html);
            $this->assertStringContainsString('Still Processing', $html);
            $this->assertStringNotContainsString('Vent #3', $html);
            $this->assertStringNotContainsString('PRIVATE_TEXT', $html);
            session()->set('user_id', 11);
            $this->controller($ventController, 'student/vent/tracking/read/1')->markUpdateRead(1);
            $this->assertNull($this->rbacDb->table('vent_logs')->where('id', 1)->get()->getRowArray()['student_update_read_at']);
            session()->set('user_id', 10);
            $this->controller($ventController, 'student/vent/tracking/read/1')->markUpdateRead(1);
            $this->assertNotNull($this->rbacDb->table('vent_logs')->where('id', 1)->get()->getRowArray()['student_update_read_at']);
        } finally {
            Services::resetSingle('encrypter');
            \CodeIgniter\Config\Factories::reset('config', 'Encryption');
        }
    }

    public function testVentProgressCloseWorksWithoutUpdatedAtColumn(): void
    {
        $config = new \Config\Encryption();
        $config->key = random_bytes(32);
        \CodeIgniter\Config\Factories::injectMock('config', 'Encryption', $config);
        Services::resetSingle('encrypter');
        $db = Database::connect(['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => '', 'DBDebug' => true], false);
        try {
            $db->query('CREATE TABLE vent_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, raw_text TEXT, status TEXT, resolution_status TEXT, student_update TEXT, student_update_read_at TEXT, deleted_at TEXT)');
            $db->table('vent_logs')->insert(['id' => 1, 'user_id' => 10, 'raw_text' => 'abc', 'status' => 'Pending']);
            $progress = new \App\Libraries\VentProgress($db);
            $this->assertTrue($progress->available());
            $this->assertTrue($progress->close(1, 'Solved', 'Guidance session completed.'));
            $row = $db->table('vent_logs')->where('id', 1)->get()->getRowArray();
            $this->assertSame('Reviewed', $row['status']);
            $this->assertSame('Solved', $row['resolution_status']);

            // Counselor can undo a resolved vent back to Pending.
            $this->login(0);
            $this->assertSame(403, $this->controller(AdminController::class, 'admin/vent/undo/1')->undoVent(1)->getStatusCode());
            $this->assertFalse(\App\Libraries\RoleAccess::allows(0, 'admin/vent/undo/1'));
            $this->assertTrue(\App\Libraries\RoleAccess::allows(1, 'admin/vent/undo/1'));

            $this->login(1);
            $this->assertTrue($progress->reopen(1));
            $reopened = $db->table('vent_logs')->where('id', 1)->get()->getRowArray();
            $this->assertSame('Pending', $reopened['status']);
            $this->assertNull($reopened['resolution_status']);
            $this->assertNull($reopened['student_update']);
            $this->assertNull($reopened['student_update_read_at']);
        } finally {
            $db->close();
            Services::resetSingle('encrypter');
            \CodeIgniter\Config\Factories::reset('config', 'Encryption');
        }
    }

    public function testClosingVerifiedReportUpdatesOnlyThatReportAndStudentView(): void
    {
        $this->rbacDb->table('bully_reports')->insert(['id' => 731, 'reporter_student_id' => 10, 'status' => 'verified', 'created_at' => '2026-11-01 10:00:00']);
        $this->rbacDb->table('bully_reports')->insert(['id' => 732, 'reporter_student_id' => 10, 'status' => 'verified', 'deleted_at' => '2026-11-01']);
        $this->login(0);
        $this->assertSame(403, $this->controller(AdminController::class, 'admin/incident/resolve/731')->resolveIncident(731)->getStatusCode());
        $this->login(1);
        $response = $this->controller(AdminController::class, 'admin/incident/resolve/731')->resolveIncident(731);
        $this->assertStringEndsWith('/admin/incidents', $response->getHeaderLine('Location'));
        $this->assertSame('resolved', $this->rbacDb->table('bully_reports')->where('id', 731)->get()->getRowArray()['status']);
        foreach ([1 => 'pending_review', 732 => 'verified'] as $id => $status) {
            $this->controller(AdminController::class, 'admin/incident/resolve/' . $id)->resolveIncident($id);
            $this->assertSame($status, $this->rbacDb->table('bully_reports')->where('id', $id)->get()->getRowArray()['status']);
        }
        $this->login(0);
        $html = $this->controller(\App\Controllers\BullyReportController::class, 'report/bullying')->index()->getBody();
        $this->assertStringContainsString('Closed by counselor', $html);
    }

    public function testIncidentArchiveAndRestoreStayOnIncidents(): void
    {
        $this->login(1);
        foreach (['deleteIncident', 'restoreIncident'] as $method) {
            $response = $this->controller(AdminController::class, 'admin/incident/action/1')->$method(1);
            $this->assertStringEndsWith('/admin/incidents', $response->getHeaderLine('Location'));
        }
        foreach (['deleteMultipleIncidents', 'restoreMultipleIncidents'] as $method) {
            foreach ([[1], []] as $ids) {
                $response = $this->controller(AdminController::class, 'admin/incident/action', ['incident_ids' => $ids])->$method();
                $this->assertStringEndsWith('/admin/incidents', $response->getHeaderLine('Location'));
            }
        }
        $this->assertNull($this->rbacDb->table('bully_reports')->where('id', 1)->get()->getRowArray()['deleted_at']);
    }

    public function testSuperAdminCanArchiveOnlyPendingStudentRegistrations(): void
    {
        $path = 'admin/registrations/12/archive';
        $this->login(1);
        $this->assertFalse(RoleAccess::allows(1, $path));
        $this->assertSame(403, $this->controller(AdminController::class, $path)->archiveRegistration(12)->getStatusCode());
        $this->login(2);
        $this->assertTrue(RoleAccess::allows(2, $path));
        $controller = $this->controller(AdminController::class, $path);
        $controller->archiveRegistration(12);
        $controller->archiveRegistration(10);
        $this->assertSame('archived', $this->rbacDb->table('users')->where('id', 12)->get()->getRowArray()['registration_status']);
        $this->assertSame('approved', $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray()['registration_status']);
    }

    public function testRegistrationNotificationTracksOnlyPendingStudents(): void
    {
        $this->login(1);
        $path = 'admin/api/pending-registrations';
        $this->assertTrue(RoleAccess::allows(1, $path));
        $response = $this->controller(AdminController::class, $path)->pendingRegistrationCount();
        $this->assertSame(['count' => 1], json_decode($response->getBody(), true));
        $this->assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        $this->rbacDb->table('users')->where('id', 12)->update(['registration_status' => 'approved']);
        $this->rbacDb->table('users')->where('id', 2)->update(['registration_status' => 'pending']);
        $response = $this->controller(AdminController::class, $path)->pendingRegistrationCount();
        $this->assertSame(['count' => 0], json_decode($response->getBody(), true));
        $this->rbacDb->table('users')->where('id', 10)->update(['registration_status' => 'pending']);
        $response = $this->controller(AdminController::class, $path)->pendingRegistrationCount();
        $this->assertSame(['count' => 1], json_decode($response->getBody(), true));
        foreach ([0, 2, 3] as $role) {
            $this->login($role);
            $this->assertFalse(RoleAccess::allows($role, $path));
            $this->assertSame(403, $this->controller(AdminController::class, $path)->pendingRegistrationCount()->getStatusCode());
        }
        session()->remove('isLoggedIn');
        $this->assertSame(403, $this->controller(AdminController::class, $path)->pendingRegistrationCount()->getStatusCode());
    }

    public function testStaffProfileIsOwnAccountOnlyWithNoHelp(): void
    {
        foreach ([1, 2, 3] as $role) {
            $this->login($role);
            $this->assertTrue(RoleAccess::allows($role, 'staff/profile'));
            $this->assertFalse(RoleAccess::allows($role, 'staff/help'));
            $this->assertTrue(RoleAccess::allows($role, 'staff/settings'));
            $html = $this->controller(\App\Controllers\StaffAccountController::class, 'staff/profile')->profile();
            $this->assertStringNotContainsString('PRIVATE_STUDENT_', $html);
            $this->assertStringNotContainsString('/staff/help', $html);
        }
        $this->login(0);
        $this->assertFalse(RoleAccess::allows(0, 'staff/profile'));
        $this->assertSame(403, $this->controller(\App\Controllers\StaffAccountController::class, 'staff/profile')->profile()->getStatusCode());
    }

    public function testStaffCanUpdateOnlyTheirOwnNameAndPhone(): void
    {
        foreach ([1, 2, 3] as $role) {
            $this->login($role);
            $this->rbacDb->table('users')->where('id', $role)->update(['password_hash' => password_hash('ProfilePassword!9', PASSWORD_DEFAULT)]);
            $this->controller(\App\Controllers\StaffAccountController::class, 'staff/profile', [
                'name' => 'Updated Staff ' . $role, 'phone' => '09123456789', 'current_password' => 'ProfilePassword!9',
                'user_id' => 10, 'role' => 2, 'email' => 'attacker@example.test',
            ])->updateProfile();
            $user = $this->rbacDb->table('users')->where('id', $role)->get()->getRowArray();
            $this->assertSame('Updated Staff ' . $role, $user['name']);
            $this->assertSame($role, (int) $user['role_id']);
            $this->assertSame($user['name'], session()->get('name'));
            $this->assertSame('09123456789', $user['phone']);
            $this->assertNotSame('attacker@example.test', $user['email']);
        }
        $this->assertSame('PRIVATE_STUDENT_10', $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray()['name']);
    }

    public function testProfileRejectsWrongPasswordDuplicateNameAndStudentRole(): void
    {
        $this->login(1);
        $this->rbacDb->table('users')->where('id', 1)->update(['password_hash' => password_hash('ProfilePassword!9', PASSWORD_DEFAULT)]);
        foreach ([['New name', 'wrong'], ['Staff 2', 'ProfilePassword!9'], ['', 'ProfilePassword!9']] as [$name, $password]) {
            $this->controller(\App\Controllers\StaffAccountController::class, 'staff/profile', ['name' => $name, 'current_password' => $password])->updateProfile();
            $this->assertSame('Staff 1', $this->rbacDb->table('users')->where('id', 1)->get()->getRowArray()['name']);
        }
        $this->login(0);
        $this->assertSame(403, $this->controller(\App\Controllers\StaffAccountController::class, 'staff/profile')->updateProfile()->getStatusCode());
    }

    public function testSuperAdminReceivesMaskedLrnAndGuardianContacts(): void
    {
        $this->rbacDb->table('users')->where('id', 10)->update(['lrn' => '123456789012']);
        $this->login(2);
        $html = $this->controller(UserController::class, 'admin/users')->index();
        $this->assertStringContainsString('9012', $html);
        $this->assertStringNotContainsString('123456789012', $html);
        $this->assertStringContainsString('private@example.test', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function testCreateAccountWorksWithoutOptionalUpdatedAtColumn(): void
    {
        $this->rbacDb->query('ALTER TABLE users DROP COLUMN updated_at');
        $this->login(2);
        $this->controller(UserController::class, 'admin/users/create', ['name' => 'New Counselor', 'role' => '1', 'passcode' => 'ExamplePassword!9', 'email' => 'staff@example.test'])->create();
        $user = $this->rbacDb->table('users')->where('name', 'New Counselor')->get()->getRowArray();
        $this->assertNotNull($user, 'Super Admin must be able to create an account without optional timestamp columns');
        $this->assertSame('staff@example.test', $this->rbacDb->table('users')->where('id', $user['id'])->get()->getRowArray()['email']);
    }

    public function testSuperAdminCanCreateRoleSpecificSmsContacts(): void
    {
        $this->login(2);
        foreach ([0, 1, 2, 3] as $role) {
            $post = ['name' => 'Contact account ' . $role, 'role' => (string) $role, 'passcode' => 'ExamplePassword!9',
                'parent_phone' => '0912 345 6789', 'parent_email' => 'guardian@example.test',
                'phone' => '639987654321', 'email' => 'staff@example.test'];
            $this->controller(UserController::class, 'admin/users/create', $post)->create();
            $user = $this->rbacDb->table('users')->where('name', $post['name'])->get()->getRowArray();
            $this->assertNotNull($user);
            $phoneField = $role === 0 ? 'parent_phone' : 'phone';
            $emailField = $role === 0 ? 'parent_email' : 'email';
            $this->assertSame($role === 0 ? '+639123456789' : '+639987654321', $user[$phoneField]);
            $this->assertSame($role === 0 ? $post['parent_email'] : $post['email'], $user[$emailField]);
            $this->assertSame($role === 0 ? 'pending' : 'approved', $user['registration_status']);
        }
    }

    public function testGuardianUpdatesKeepStudentHistoryAndPreserveOmittedContacts(): void
    {
        $this->login(2);
        $post = ['role' => '0', 'name' => 'Unrequested rename', 'parent_phone' => '(+63) 912-345-6789', 'parent_email' => 'updated@example.test'];
        $this->controller(UserController::class, 'admin/users/update/12', $post)->update(12);
        $student = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 12)->get()->getRowArray();
        $user = $this->rbacDb->table('users')->where('id', 12)->get()->getRowArray();
        $this->assertSame('+639123456789', $student['parent_phone']);
        $this->assertSame('updated@example.test', $student['parent_email']);
        $this->assertSame('PRIVATE_ID_12', $student['student_id']);
        $this->assertSame('7', $student['grade_level']);
        $this->assertSame('PRIVATE_STUDENT_12', $user['name']);
        $this->assertSame('pending', $user['registration_status']);
        $this->assertSame(0, (int) $user['is_active']);
        foreach ([[], ['parent_phone' => '', 'parent_email' => '']] as $contacts) {
            $this->controller(UserController::class, 'admin/users/update/12', ['role' => '0'] + $contacts)->update(12);
            $this->assertSame($student, $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 12)->get()->getRowArray());
        }
        $audit = $this->rbacDb->table('audit_logs')->where('entity_id', 12)->get()->getRowArray();
        $this->assertSame('UPDATE_USER', $audit['action']);
        $this->assertStringNotContainsString('+639123456789', json_encode($audit));
    }

    public function testInvalidGuardianContactsCannotPartiallyUpdateAnAccount(): void
    {
        $this->login(2);
        $before = $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray();
        $profile = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray();
        foreach ([['parent_phone' => '12345'], ['parent_phone' => 'not a phone'], ['parent_phone' => ['09123456789']],
            ['parent_email' => 'invalid email'], ['parent_email' => ['guardian@example.test']],
            ['remove_parent_phone' => ['1']], ['remove_parent_email' => 'invalid']] as $contacts) {
            $this->controller(UserController::class, 'admin/users/update/10', ['role' => '0', 'passcode' => 'NewPassword!9'] + $contacts)->update(10);
            $this->assertSame($before, $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray());
            $this->assertSame($profile, $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray());
        }
        $this->rbacDb->query("CREATE TRIGGER reject_contact_update BEFORE UPDATE OF parent_phone ON users BEGIN SELECT RAISE(ABORT, 'contact update failed'); END");
        $this->controller(UserController::class, 'admin/users/update/10', ['role' => '0', 'passcode' => 'NewPassword!9', 'parent_phone' => '09123456789'])->update(10);
        $this->assertSame($before, $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray());
        $this->assertSame($profile, $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray());
    }

    public function testContactChangesAreRestrictedToSuperAdminAndTargetRole(): void
    {
        $post = ['role' => '0', 'parent_phone' => '09123456789', 'parent_email' => 'new@example.test'];
        foreach ([0, 1, 3] as $role) {
            $this->login($role);
            $this->assertSame(403, $this->controller(UserController::class, 'admin/users/update/10', $post)->update(10)->getStatusCode());
            $this->assertSame(403, $this->controller(UserController::class, 'admin/users')->index()->getStatusCode());
        }
        $this->login(2);
        $original = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray();
        $this->controller(UserController::class, 'admin/users/update/10', ['role' => '1'] + $post)->update(10);
        $this->assertSame($original, $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray());
        $this->assertNull($this->rbacDb->table('users')->where('id', 10)->get()->getRowArray()['email']);
        $this->assertSame(0, (int) $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray()['role_id']);
        $this->controller(UserController::class, 'admin/users/update/10', ['role' => '1', 'name' => 'Converted account', 'phone' => '09123456789', 'email' => 'counselor@example.test'])->update(10);
        $staff = $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray();
        $this->assertSame('+639123456789', $staff['phone']);
        $this->assertSame('counselor@example.test', $staff['email']);
    }

    public function testNewAccountsRequireGuardianContactOrStaffEmail(): void
    {
        $this->login(2);
        $before = $this->rbacDb->table('users')->countAllResults();
        foreach ([0, 1, 2, 3] as $role) {
            $post = ['name' => 'Missing contact ' . $role, 'role' => (string) $role, 'passcode' => 'ExamplePassword!9'];
            $this->controller(UserController::class, 'admin/users/create', $post)->create();
            $this->assertSame($before, $this->rbacDb->table('users')->countAllResults());
            if ($role !== 0) {
                $this->controller(UserController::class, 'admin/users/create', $post + ['phone' => '09123456789'])->create();
                $this->assertSame($before, $this->rbacDb->table('users')->countAllResults());
            }
        }
        $this->controller(UserController::class, 'admin/users/create', ['name' => 'Phone only student', 'role' => '0', 'passcode' => 'ExamplePassword!9', 'parent_phone' => '09123456789'])->create();
        $this->assertSame($before + 1, $this->rbacDb->table('users')->countAllResults());
    }

    public function testExplicitRemovalKeepsRequiredContactsAndRecordsAudit(): void
    {
        $this->login(2);
        $this->rbacDb->table('users')->where('id', 10)->update(['parent_phone' => '+639123456789']);
        $this->controller(UserController::class, 'admin/users/update/10', ['role' => '0', 'remove_parent_phone' => '1'])->update(10);
        $profile = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray();
        $this->assertNull($profile['parent_phone']);
        $this->assertSame('private@example.test', $profile['parent_email']);
        $this->assertSame(1, $this->rbacDb->table('audit_logs')->where('action', 'CONTACTS_REMOVED')->where('entity_id', 10)->countAllResults());
        $before = $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray();
        $this->controller(UserController::class, 'admin/users/update/10', ['role' => '0', 'remove_parent_email' => '1'])->update(10);
        $this->assertSame($profile, $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray());
        $this->assertSame($before, $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray());
        $this->rbacDb->table('users')->where('id', 10)->update(['parent_phone' => '12345']);
        $before = $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray();
        $this->controller(UserController::class, 'admin/users/update/10', ['role' => '0', 'remove_parent_email' => '1'])->update(10);
        $this->assertSame('private@example.test', $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray()['parent_email']);
        $this->assertSame($before, $this->rbacDb->table('users')->where('id', 10)->get()->getRowArray());
        $this->controller(UserController::class, 'admin/users/update/10', ['role' => '0', 'remove_parent_email' => '1', 'parent_phone' => '09123456789'])->update(10);
        $profile = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 10)->get()->getRowArray();
        $this->assertNull($profile['parent_email']);
        $this->assertSame('+639123456789', $profile['parent_phone']);
        $this->rbacDb->table('users')->where('id', 1)->update(['email' => 'staff@example.test', 'phone' => '+639123456789']);
        $post = ['name' => 'Staff 1', 'role' => '1', 'remove_phone' => '1'];
        $this->controller(UserController::class, 'admin/users/update/1', $post)->update(1);
        $staff = $this->rbacDb->table('users')->where('id', 1)->get()->getRowArray();
        $this->assertNull($staff['phone']);
        $this->assertSame('staff@example.test', $staff['email']);
        $this->controller(UserController::class, 'admin/users/update/1', ['name' => 'Staff 1', 'role' => '1', 'remove_email' => '1'])->update(1);
        $this->assertSame($staff, $this->rbacDb->table('users')->where('id', 1)->get()->getRowArray());
    }

    public function testRegistrationRequiresUniqueTwelveDigitLrnAndKeepsLeadingZero(): void
    {
        $post = ['name' => 'Registration fixture', 'lrn' => '012345678901', 'grade_level' => '8', 'section' => 'B', 'parent_contact' => '0917 111-1189', 'password' => 'Example!234A', 'password_confirm' => 'Example!234A', 'terms' => '1'];
        $before = $this->rbacDb->table('users')->countAllResults();
        foreach ([['grade_level' => '11'], ['section' => 'Unknown section'], ['grade_level' => '7', 'section' => 'B'], ['section' => ['B']], ['password' => ['invalid']]] as $invalidPlacement) {
            $this->controller(\App\Controllers\AuthController::class, 'register/process', array_replace($post, $invalidPlacement))->processStudentRegistration();
            $this->assertSame($before, $this->rbacDb->table('users')->countAllResults());
            $old = session()->getFlashdata('_ci_old_input')['post'];
            $this->assertArrayNotHasKey('password', $old);
            $this->assertArrayNotHasKey('password_confirm', $old);
        }
        foreach ([null, '', '   ', 'guardian@example.test', 'invalid contact', '123', ['guardian@example.test']] as $contact) {
            $this->controller(\App\Controllers\AuthController::class, 'register/process', array_replace($post, ['parent_contact' => $contact]))->processStudentRegistration();
            $this->assertSame($before, $this->rbacDb->table('users')->countAllResults());
        }
        foreach (['09171111112', '+63 917 111-1112', '639999999999'] as $contact) {
            $this->controller(\App\Controllers\AuthController::class, 'register/process', array_replace($post, ['parent_contact' => $contact]))->processStudentRegistration();
            $this->assertStringContainsString('six or more identical digits', session()->getFlashdata('error'));
            $this->assertSame($before, $this->rbacDb->table('users')->countAllResults());
        }
        foreach (['', '123', '12345678901x', '1234567890123'] as $invalid) {
            $this->controller(\App\Controllers\AuthController::class, 'register/process', array_replace($post, ['lrn' => $invalid]))->processStudentRegistration();
            $this->assertSame($before, $this->rbacDb->table('users')->countAllResults());
        }
        $response = $this->controller(\App\Controllers\AuthController::class, 'register/process', $post)->processStudentRegistration();
        $this->assertStringEndsWith('/login', $response->getHeaderLine('Location'));
        $student = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('lrn', $post['lrn'])->get()->getRowArray();
        $this->assertSame($post['lrn'], $student['lrn']);
        $this->assertSame('+639171111189', $student['parent_phone']);
        $this->assertStringStartsWith('SS-', $student['student_id']);
        $this->controller(\App\Controllers\AuthController::class, 'register/process', array_replace($post, ['name' => 'Duplicate LRN']))->processStudentRegistration();
        $this->assertSame($before + 1, $this->rbacDb->table('users')->countAllResults());
    }

    public function testRegistrationSavesOptionalGuardianEmailAndRejectsInvalidOptionalEmail(): void
    {
        $post = [
            'name' => 'Hybrid Registration Student',
            'lrn' => '098765432109',
            'grade_level' => '8',
            'section' => 'B',
            'parent_contact' => '09123456789',
            'parent_email' => 'not-an-email',
            'password' => 'Example!234A',
            'password_confirm' => 'Example!234A',
            'terms' => '1',
        ];
        $before = $this->rbacDb->table('users')->countAllResults();

        $this->controller(\App\Controllers\AuthController::class, 'register/process', $post)->processStudentRegistration();
        $this->assertSame($before, $this->rbacDb->table('users')->countAllResults());
        $old = session()->getFlashdata('_ci_old_input')['post'];
        $this->assertSame('not-an-email', $old['parent_email'] ?? null);

        $blankResponse = $this->controller(\App\Controllers\AuthController::class, 'register/process', array_replace($post, [
            'parent_email' => '   ',
        ]))->processStudentRegistration();
        $this->assertStringEndsWith('/login', $blankResponse->getHeaderLine('Location'));
        $blankStudent = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('lrn', $post['lrn'])->get()->getRowArray();
        $this->assertSame('+639123456789', $blankStudent['parent_phone']);
        $this->assertNull($blankStudent['parent_email']);

        $withEmailPost = array_replace($post, [
            'name' => 'Hybrid Registration Student Two',
            'lrn' => '098765432110',
            'parent_email' => '  Parent.Hybrid@Example.COM ',
        ]);
        $emailResponse = $this->controller(\App\Controllers\AuthController::class, 'register/process', $withEmailPost)->processStudentRegistration();
        $this->assertStringEndsWith('/login', $emailResponse->getHeaderLine('Location'));
        $emailStudent = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('lrn', '098765432110')->get()->getRowArray();
        $this->assertSame('+639123456789', $emailStudent['parent_phone']);
        $this->assertSame('parent.hybrid@example.com', $emailStudent['parent_email']);
    }

    public function testEveryRoleIsDeniedOnOtherRolesDirectUrlsAndApis(): void
    {
        $resources = ['admin/api/vents' => [1], 'admin/api/incidents' => [1], 'admin/api/student-profile/10' => [1], 'admin/api/case-summary/10' => [1], 'admin/evidence/test.png' => [1], 'admin/vent/delete/1' => [1], 'admin/approve-student/12' => [1], 'admin/reject-student/12' => [1], 'admin/users' => [2], 'admin/users/access/10' => [2], 'admin/audit-logs' => [1, 2], 'counselor/audit-logs' => [1], 'principal/dashboard' => [3], 'principal/api/analytics' => [3], 'principal/reports/export' => [3], 'student/vent' => [0], 'report-bullying/submit' => [0], 'meeting/join/1' => [0, 1]];
        foreach ([0, 1, 2, 3] as $role) foreach ($resources as $path => $allowed) {
            $this->login($role);
            $response = (new AuthFilter())->before($this->request($path));
            if (in_array($role, $allowed, true)) $this->assertNull($response, "$role should reach $path");
            else $this->assertSame(403, $response->getStatusCode(), "$role should not reach $path");
        }
    }

    public function testSessionAndRememberCookieCannotBypassRevocation(): void
    {
        $this->login(1);
        $this->rbacDb->table('users')->where('id', 1)->update(['role_id' => 2]);
        $this->assertSame(401, (new AuthFilter())->before($this->request('admin/api/vents'))->getStatusCode());
        $this->login(2);
        $this->rbacDb->table('users')->where('id', 2)->update(['auth_version' => 2]);
        $this->assertSame(401, (new AuthFilter())->before($this->request('admin/users'))->getStatusCode());
        $this->assertFalse(RoleAccess::enabled(['role' => 0, 'is_active' => 1, 'registration_status' => 'rejected']));
        $this->assertFalse(RoleAccess::enabled(['role' => 3, 'access_disabled' => 1]));
        session()->destroy();
        $this->rbacDb->table('users')->where('id', 10)->update(['remember_token' => password_hash('token', PASSWORD_BCRYPT), 'registration_status' => 'rejected']);
        $_COOKIE['student_remember'] = base64_encode('10:token');
        try { $this->assertSame(401, (new AuthFilter())->before($this->request('student/vent'))->getStatusCode()); }
        finally { unset($_COOKIE['student_remember']); }
    }

    public function testCounselorDecisionsAreAtomicRetainedAndAudited(): void
    {
        $this->login(2);
        $this->assertSame(403, $this->controller(AdminController::class, 'admin/reject-student/12')->rejectStudent(12)->getStatusCode());
        $this->login(1);
        $this->assertSame(200, $this->controller(AdminController::class, 'admin/reject-student/12')->rejectStudent(12)->getStatusCode());
        $user = $this->rbacDb->table('users')->where('id', 12)->get()->getRowArray();
        $this->assertSame('rejected', $user['registration_status']); $this->assertSame(0, (int) $user['is_active']);
        $this->assertSame(1, $this->rbacDb->table('users')->where('id', 12)->countAllResults());
        $this->assertSame(409, $this->controller(AdminController::class, 'admin/approve-student/12')->approveStudent(12)->getStatusCode());
        $log = $this->rbacDb->table('audit_logs')->get()->getRowArray();
        $this->assertSame('STUDENT_REGISTRATION_REJECTED', $log['action']);
        $this->assertSame('192.0.2.10', $log['ip_address']);
        $this->assertSame(12, (int) $log['entity_id']);
    }

    public function testPrincipalUsesFilteredSqlAggregatesWithoutPrivateFields(): void
    {
        $today = new \DateTimeImmutable('2026-10-18', new \DateTimeZone('Asia/Manila'));
        $analytics = new SchoolAnalytics($this->rbacDb);
        $report = $analytics->summary(SchoolAnalytics::filters(['period' => 'last7'], $today));
        $this->assertSame(4, $report['metrics']['events']);
        $this->assertSame(3, $report['metrics']['vents']);
        $this->assertSame(1, $report['metrics']['bullying']);
        $this->assertSame(2, $report['metrics']['enrolled']);
        $this->assertSame(['label' => '2026-10-18', 'total' => 3, 'vents' => 2, 'bullying' => 1], $report['groups']['trend'][6]);
        $this->assertSame(['label' => '2026-10-12', 'total' => 0, 'vents' => 0, 'bullying' => 0], $report['groups']['trend'][0]);
        $this->assertSame(3, $report['metrics']['today_count']);
        $this->assertSame(2, $report['metrics']['attention']);
        $this->assertSame(2, $report['metrics']['registered']);
        $this->assertSame(1, $report['metrics']['active']);
        $this->assertSame(1, $report['previous_events']);
        $this->assertSame(300.0, $report['change_percent']);
        $this->assertCount(7, $report['groups']['trend']);
        $filtered = $analytics->summary(SchoolAnalytics::filters(['period' => 'last7', 'grade' => '7', 'section' => 'A', 'risk' => 'CRITICAL'], $today));
        $this->assertSame(1, $filtered['metrics']['events']); $this->assertSame(1, $filtered['metrics']['registered']);
        $this->assertSame([['label' => 'CRITICAL', 'total' => 1]], $filtered['groups']['risk']);
        $this->assertStringNotContainsString('PRIVATE_', json_encode($report));
        $this->assertStringNotContainsString('private@example', json_encode($report));
        $bullying = $analytics->summary(SchoolAnalytics::filters(['period' => 'last7', 'category' => 'Bullying'], $today));
        $this->assertSame(1, $bullying['metrics']['events']);
        $this->assertSame([], $bullying['groups']['risk']);
        $empty = $analytics->summary(SchoolAnalytics::filters(['period' => 'last7', 'section' => "' OR 1=1 --"], $today));
        $this->assertSame(0, $empty['metrics']['events']);
        $this->assertSame(2, $empty['metrics']['enrolled']);
        $this->assertSame(300, $empty['metrics']['jhs_population']);
        $this->assertSame(3, $empty['metrics']['registered_overall']);
        $this->assertSame($report['metrics']['active_overall'], $empty['metrics']['active_overall']);
        $this->assertSame($report['metrics']['registered_overall'], $empty['metrics']['registered_overall']);
        $this->rbacDb->table('users')->insert(['id' => 13, 'name' => 'No submissions', 'role_id' => 0, 'access_disabled' => 1]);
        $this->assertSame(3, $analytics->totalEnrolledStudents());
    }

    public function testAnnualAndOverallPeriodsKeepDashboardAndExportCountsAligned(): void
    {
        $today = new \DateTimeImmutable('2026-10-18');
        $analytics = new SchoolAnalytics($this->rbacDb);
        $this->rbacDb->table('vent_logs')->where('id', 1)->update(['created_at' => '2024-12-31 08:00:00']);
        $annual = $analytics->summary(SchoolAnalytics::filters(['period' => 'year'], $today));
        $overall = $analytics->summary(SchoolAnalytics::filters(['period' => 'overall'], $today));

        $this->assertSame('2026-01-01', $annual['filters']['start']);
        $this->assertSame('2026-10-18', $annual['filters']['end']);
        $this->assertSame('2024-12-31', $overall['filters']['start']);
        $this->assertSame($annual['metrics']['events'] + 1, $overall['metrics']['events']);
        $this->assertSame($overall['metrics']['events'], array_sum(array_column($overall['groups']['trend'], 'total')));
        $this->assertNull($overall['previous_events']);
        $this->assertStringContainsString('Annually (year to date)', \App\Libraries\SchoolSummaryWorkbook::build($annual));
        $this->assertStringContainsString('Overall (all time)', \App\Libraries\SchoolSummaryWorkbook::build($overall));
    }

    public function testCounselorCanGenerateAndExportTheSharedAggregateReport(): void
    {
        $this->login(1);
        service('superglobals')->setGetArray(['period' => 'custom', 'start' => '2026-10-01', 'end' => '2026-10-18', 'grade' => '7']);
        try {
            $overview = $this->controller(PrincipalController::class, 'admin/reports')->counselorReports();
            $this->assertSame(302, $overview->getStatusCode());
            $this->assertStringEndsWith('/admin/analytics', $overview->getHeaderLine('Location'));
            $this->assertStringContainsString('no-store', $overview->getHeaderLine('Cache-Control'));

            $export = $this->controller(PrincipalController::class, 'admin/reports/export')->counselorExport();
            $this->assertSame(200, $export->getStatusCode());
            $this->assertStringStartsWith('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $export->getHeaderLine('Content-Type'));
            $this->assertStringContainsString('2026-10-01-to-2026-10-18.xlsx', $export->getHeaderLine('Content-Disposition'));
            $this->assertStringStartsWith('PK', $export->getBody());
            $this->assertSame('EXPORT_AGGREGATE_REPORT', $this->rbacDb->table('audit_logs')->orderBy('id', 'DESC')->get()->getRowArray()['action']);
            $this->assertSame(403, $this->controller(PrincipalController::class, 'principal/reports/export')->export()->getStatusCode());
        } finally {
            service('superglobals')->setGetArray([]);
        }
    }

    public function testCounselorReportRoutesAndControllerRejectOtherRoles(): void
    {
        foreach ([0, 1, 2, 3] as $role) {
            foreach (['admin/reports', 'admin/reports/export'] as $path) {
                $this->assertSame($role === 1, RoleAccess::allows($role, $path));
            }
            if ($role === 1) continue;
            $this->login($role);
            $this->assertSame(403, $this->controller(PrincipalController::class, 'admin/reports')->counselorReports()->getStatusCode());
            $this->assertSame(403, $this->controller(PrincipalController::class, 'admin/reports/export')->counselorExport()->getStatusCode());
        }
    }

    public function testAuditIpDoesNotTrustArbitraryForwardedHeader(): void
    {
        $this->login(2); $request = $this->request('admin/users');
        $request->setHeader('X-Forwarded-For', '203.0.113.99'); $request->setHeader('CF-Connecting-IP', '203.0.113.99');
        AuditTrail::record('UPDATE_USER', 'user', 10);
        $log = $this->rbacDb->table('audit_logs')->get()->getRowArray();
        $this->assertSame('192.0.2.10', $log['ip_address']);
        $this->assertArrayNotHasKey('details', $log);
    }

    public function testAccountScreenAndRoleMenusExcludeCounselingRecords(): void
    {
        $this->login(2);
        $html = $this->controller(UserController::class, 'admin/users')->index();
        $this->assertStringContainsString('private@example', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $this->assertStringContainsString('PRIVATE_ID_', $html);
        $this->assertStringContainsString('PRIVATE_STUDENT_', $html);
        $this->assertStringNotContainsString('PRIVATE_TEXT', $html);
        $this->assertStringNotContainsString('PRIVATE_INCIDENT', $html);
        foreach ([2, 3] as $role) {
            $this->login($role);
            $nav = view('partials/staff_navigation');
            foreach (['admin/vents', 'admin/incidents', 'admin/sessions'] as $path) $this->assertStringNotContainsString($path, $nav);
            $this->assertSame($role === 2, str_contains($nav, 'admin/pending-registrations'));
        }
        $this->login(2);
        $this->assertSame(403, $this->controller(PrincipalController::class, 'principal/api/analytics')->analytics()->getStatusCode());
    }

    public function testDatePresetsAndInvalidRanges(): void
    {
        $today = new \DateTimeImmutable('2026-10-18');
        foreach (['today' => '2026-10-18', 'yesterday' => '2026-10-17', 'last7' => '2026-10-12', 'last30' => '2026-09-19', 'week' => '2026-10-12', 'month' => '2026-10-01'] as $preset => $start) $this->assertSame($start, SchoolAnalytics::filters(['period' => $preset], $today)['start']);
        $this->expectException(\InvalidArgumentException::class);
        SchoolAnalytics::filters(['period' => 'custom', 'start' => '2026-10-19', 'end' => '2026-02-30'], $today);
    }

    public function testPrincipalAccountCreationAndAccountEnableCannotApproveRegistration(): void
    {
        $this->login(2);
        $controller = $this->controller(UserController::class, 'admin/users/create', ['name' => 'Principal account', 'role' => '3', 'passcode' => 'ExamplePassword!9', 'email' => 'principal@example.test']);
        $this->assertSame(302, $controller->create()->getStatusCode());
        $principal = $this->rbacDb->table('users')->where('name', 'Principal account')->get()->getRowArray();
        $this->assertSame(3, (int) $principal['role_id']);
        $this->assertTrue(password_verify('ExamplePassword!9', $principal['password_hash']));
        $this->assertSame('principal@example.test', $this->rbacDb->table('users')->where('id', $principal['id'])->get()->getRowArray()['email']);
        $this->assertNull($principal['student_id']);
        $this->controller(UserController::class, 'admin/users/access/12', ['disabled' => '0'])->access(12);
        $student = $this->rbacDb->table('users')->where('id', 12)->get()->getRowArray();
        $this->assertSame('pending', $student['registration_status']);
        $this->assertFalse(RoleAccess::enabled($student));
        $this->assertSame(409, $this->controller(UserController::class, 'admin/users/access/2', ['disabled' => '1'])->access(2)->getStatusCode());
    }

    public function testControllerGuardsDenyClinicalDataEvenWithoutFrontendOrRouteDispatch(): void
    {
        foreach ([2, 3] as $role) {
            $this->login($role);
            foreach (['fetchVents', 'fetchIncidents', 'fetchAlertLogs', 'getPendingMeetings'] as $method) {
                $this->assertGreaterThanOrEqual(400, $this->controller(AdminController::class, 'admin/api/vents')->$method()->getStatusCode());
            }
            $this->assertGreaterThanOrEqual(400, $this->controller(AdminController::class, 'admin/api/student-profile/10')->getStudentProfile(10)->getStatusCode());
            $this->assertGreaterThanOrEqual(400, $this->controller(\App\Controllers\CaseSummaryController::class, 'admin/api/case-summary/10')->apiData(10)->getStatusCode());
            $this->assertSame(403, $this->controller(\App\Controllers\VirtualMeetingController::class, 'admin/case-summary/10/meeting/start')->start(10)->getStatusCode());
        }
    }

    public function testOtpAccountRecheckRejectsDeactivatedPrincipal(): void
    {
        session()->set(['temp_user_id' => 3, 'temp_role' => 3, 'temp_auth_version' => 1, 'otp' => '654321', 'otp_expires' => time() + 300]);
        $this->rbacDb->table('users')->where('id', 3)->update(['access_disabled' => 1]);
        $response = $this->controller(\App\Controllers\AuthController::class, 'admin/verify-otp', ['otp' => '654321'])->verifyOtp();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertFalse((bool) session()->get('isLoggedIn'));
        $this->assertFalse(session()->has('otp'));
    }

    public function testVerifiedGuardianLinkCanBeUsedOnceAndOnlyCounselorCanApprove(): void
    {
        $token = str_repeat('ab', 16);
        $link = 'guardian-consent/' . $token;
        $send = 'admin/registrations/12/send-consent';
        $this->assertTrue(RoleAccess::allows(2, $send));
        $this->assertFalse(RoleAccess::allows(1, $send));
        $this->login(1);
        $this->assertSame(403, $this->controller(\App\Controllers\GuardianConsentController::class, $send)->send(12)->getStatusCode());
        $this->assertSame(409, $this->controller(AdminController::class, 'admin/approve-student/12')->approveStudent(12)->getStatusCode());
        $this->rbacDb->table('guardian_consents')->insert([
            'user_id' => 12, 'verified_by' => 2, 'phone' => '+639123456789', 'verified_name' => 'Test Guardian',
            'token_hash' => hash('sha256', $token), 'notice' => 'Test consent wording.',
            'expires_at' => date('Y-m-d H:i:s', time() - 10), 'sms_state' => 'Queued',
        ]);
        $public = \App\Controllers\GuardianConsentController::class;
        session()->remove('isLoggedIn');
        $this->assertSame(404, $this->controller($public, $link)->form($token)->getStatusCode());
        $this->rbacDb->table('guardian_consents')->where('user_id', 12)->update(['expires_at' => date('Y-m-d H:i:s', time() + 60)]);
        $form = $this->controller($public, $link)->form($token);
        $this->assertStringContainsString('Test consent wording.', $form->getBody());
        $this->assertStringNotContainsString('PRIVATE_STUDENT_12', $form->getBody());
        $post = ['guardian_name' => 'Test Guardian', 'choice' => 'accepted'];
        $this->assertSame(200, $this->controller($public, $link, $post)->respond($token)->getStatusCode());
        $this->assertSame(404, $this->controller($public, $link, $post)->respond($token)->getStatusCode());
        $this->login(2);
        $this->assertSame(403, $this->controller(AdminController::class, 'admin/approve-student/12')->approveStudent(12)->getStatusCode());
        $this->login(1);
        $response = $this->controller(AdminController::class, 'admin/approve-student/12')->approveStudent(12);
        $this->assertSame(200, $response->getStatusCode());
        $student = $this->rbacDb->table('users')->where('id', 12)->get()->getRowArray();
        $this->assertTrue(RoleAccess::enabled($student));
        $this->assertSame('+639123456789', $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 12)->get()->getRowArray()['parent_phone']);
        $this->assertSame(409, $this->controller(AdminController::class, 'admin/approve-student/2')->approveStudent(2)->getStatusCode());
        $this->assertSame('STUDENT_APPROVED', $this->rbacDb->table('audit_logs')->get()->getRowArray()['action']);
    }

    public function testSuperAdminSendsOnlyAfterConfirmingSchoolRecord(): void
    {
        $this->login(2);
        $path = 'admin/registrations/12/send-consent';
        $gateway = new class extends \App\Libraries\SmsGateway {
            public array $messages = [];

            public function send(string $phone, string $message, string $eventKey): array
            {
                $this->messages[] = [$phone, $message];
                return ['state' => 'Queued'];
            }
        };
        $controller = new class ($gateway) extends \App\Controllers\GuardianConsentController {
            public function __construct(private \App\Libraries\SmsGateway $gateway) {}

            protected function smsGateway(): \App\Libraries\SmsGateway
            {
                return $this->gateway;
            }
        };
        $savedEnv = $_ENV;
        $_ENV['GUARDIAN_CONSENT_NOTICE'] = 'Approved fixture notice.';
        $_ENV['IPROG_SMS_API_TOKEN'] = 'fixture-token';
        try {
            $post = ['verified_phone' => '09123456789', 'verified_name' => 'Test Guardian'];
            $confirmed = $post + ['checked_records' => '1'];
            foreach ([$post, $confirmed, $confirmed] as $index => $fields) {
                $controller->initController($this->request($path, 'POST', $fields), Services::response(), Services::logger());
                $controller->send(12);
                $this->assertCount($index === 0 ? 0 : 1, $gateway->messages);
            }
        } finally {
            $_ENV = $savedEnv;
        }
        [$phone, $message] = $gateway->messages[0];
        $this->assertSame('+639123456789', $phone);
        $this->assertStringNotContainsString('PRIVATE_STUDENT_12', $message);
        $this->assertStringNotContainsString('http://', $message);
        $this->assertStringNotContainsString('https://', $message);
        $this->assertStringNotContainsString('.', $message);
        $this->assertSame(1, preg_match('/enter code ([A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4})$/', $message, $matches));
        $canonicalCode = \App\Libraries\GuardianConsent::normalizeCode($matches[1]);
        $this->assertNotNull($canonicalCode);
        $row = $this->rbacDb->table('guardian_consents')->where('user_id', 12)->get()->getRowArray();
        $this->assertSame(hash('sha256', $canonicalCode), $row['token_hash']);
        $this->assertSame('Queued', $row['sms_state']);
        $this->assertNull($row['response']);

        // Direct segment access must reject 8-char SMS codes; phone+code lookup is required.
        session()->remove('isLoggedIn');
        $public = \App\Controllers\GuardianConsentController::class;
        $this->assertSame(404, $this->controller($public, 'guardian-consent/' . $canonicalCode)->form($canonicalCode)->getStatusCode());
        $this->assertSame(404, $this->controller($public, 'guardian-consent', [
            'guardian_phone' => '09998887777',
            'consent_code' => $matches[1],
        ])->lookup()->getStatusCode());

        $found = $this->controller($public, 'guardian-consent', [
            'guardian_phone' => '09123456789',
            'consent_code' => strtolower(str_replace('-', ' ', $matches[1])),
        ])->lookup();
        $this->assertSame(200, $found->getStatusCode());
        $this->assertStringContainsString('Approved fixture notice.', $found->getBody());
        $this->assertStringNotContainsString('PRIVATE_STUDENT_12', $found->getBody());

        $submitted = $this->controller($public, 'guardian-consent/respond', [
            'guardian_phone' => '+639123456789',
            'consent_code' => $matches[1],
            'guardian_name' => 'Test Guardian',
            'choice' => 'accepted',
        ])->respond();
        $this->assertSame(200, $submitted->getStatusCode());
        $this->assertSame(404, $this->controller($public, 'guardian-consent', [
            'guardian_phone' => '09123456789',
            'consent_code' => $matches[1],
        ])->lookup()->getStatusCode());
    }

    public function testSuperAdminCanResendConsentSmsAfterCooldownAndRejectsUnverified(): void
    {
        $this->login(2);
        $path = 'admin/registrations/12/send-consent';
        $gateway = new class extends \App\Libraries\SmsGateway {
            public array $messages = [];

            public function send(string $phone, string $message, string $eventKey): array
            {
                $this->messages[] = [$phone, $message];
                return ['state' => 'Queued'];
            }
        };
        $controller = new class ($gateway) extends \App\Controllers\GuardianConsentController {
            public function __construct(private \App\Libraries\SmsGateway $gateway) {}

            protected function smsGateway(): \App\Libraries\SmsGateway
            {
                return $this->gateway;
            }
        };
        $savedEnv = $_ENV;
        $_ENV['GUARDIAN_CONSENT_NOTICE'] = 'Approved fixture notice.';
        $_ENV['IPROG_SMS_API_TOKEN'] = 'fixture-token';
        try {
            // Cannot resend using a verified number when no verified consent row exists yet.
            $controller->initController($this->request($path, 'POST', ['use_verified' => '1', 'delivery' => 'sms']), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertCount(0, $gateway->messages);

            // Initial verified SMS send succeeds.
            $controller->initController($this->request($path, 'POST', [
                'verified_phone' => '09123456789',
                'verified_name' => 'Test Guardian',
                'checked_records' => '1',
                'delivery' => 'sms',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertCount(1, $gateway->messages);
            preg_match('/enter code ([A-Z0-9]{4}-[A-Z0-9]{4})/', $gateway->messages[0][1], $firstMatch);
            $firstCode = $firstMatch[1] ?? '';
            $this->assertNotSame('', $firstCode);

            // Immediate resend via use_verified=1 stays blocked during the 5-minute cooldown.
            $controller->initController($this->request($path, 'POST', ['use_verified' => '1', 'delivery' => 'sms']), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertCount(1, $gateway->messages);

            // Once 5 minutes have elapsed, Super Admin can resend without re-entering guardian details.
            $this->rbacDb->table('guardian_consents')->where('user_id', 12)->update([
                'requested_at' => date('Y-m-d H:i:s', time() - 301),
            ]);
            $controller->initController($this->request($path, 'POST', ['use_verified' => '1', 'delivery' => 'sms']), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertCount(2, $gateway->messages);
            preg_match('/enter code ([A-Z0-9]{4}-[A-Z0-9]{4})/', $gateway->messages[1][1], $secondMatch);
            $secondCode = $secondMatch[1] ?? '';
            $this->assertNotSame('', $secondCode);
            $this->assertNotSame($firstCode, $secondCode);

            // Both unexpired SMS codes for the same verified number stay usable until responded.
            $public = \App\Controllers\GuardianConsentController::class;
            session()->remove('isLoggedIn');
            $this->assertSame(200, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09123456789',
                'consent_code' => str_replace('-', "\u{2013}", $firstCode),
            ])->lookup()->getStatusCode());
            $this->assertSame(200, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09123456789',
                'consent_code' => $secondCode,
            ])->lookup()->getStatusCode());

            // Generating a manual replacement link replaces prior manual links while keeping active SMS codes usable.
            $this->login(2);
            $controller->initController($this->request($path, 'POST', ['use_verified' => '1', 'delivery' => 'manual']), Services::response(), Services::logger());
            $controller->send(12);
            $token1 = basename((string) parse_url((string) session()->getFlashdata('manual_consent_link'), PHP_URL_PATH));
            $this->assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $token1);

            $controller->initController($this->request($path, 'POST', ['use_verified' => '1', 'delivery' => 'manual']), Services::response(), Services::logger());
            $controller->send(12);
            $token2 = basename((string) parse_url((string) session()->getFlashdata('manual_consent_link'), PHP_URL_PATH));
            $this->assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $token2);
            $this->assertNotSame($token1, $token2);

            session()->remove('isLoggedIn');
            $this->assertSame(404, $this->controller($public, 'guardian-consent/' . $token1)->form($token1)->getStatusCode());
            $this->assertSame(200, $this->controller($public, 'guardian-consent/' . $token2)->form($token2)->getStatusCode());
            $this->assertSame(200, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09123456789',
                'consent_code' => $firstCode,
            ])->lookup()->getStatusCode());

            // Submitting consent via an active SMS code closes all active SMS codes and manual links at once.
            $this->assertSame(200, $this->controller($public, 'guardian-consent/respond', [
                'guardian_phone' => '09123456789',
                'consent_code' => $firstCode,
                'guardian_name' => 'Test Guardian',
                'choice' => 'accepted',
            ])->respond()->getStatusCode());
            foreach ([$firstCode, $secondCode] as $code) {
                $this->assertSame(404, $this->controller($public, 'guardian-consent', [
                    'guardian_phone' => '09123456789',
                    'consent_code' => $code,
                ])->lookup()->getStatusCode());
            }
            $this->assertSame(404, $this->controller($public, 'guardian-consent/' . $token2)->form($token2)->getStatusCode());
        } finally {
            \App\Libraries\GuardianConsent::clearTokens(12);
            $_ENV = $savedEnv;
        }
    }

    public function testChangingVerifiedPhoneInvalidatesPriorSmsCodesAndManualLinks(): void
    {
        $this->login(2);
        $path = 'admin/registrations/12/send-consent';
        $gateway = new class extends \App\Libraries\SmsGateway {
            public array $messages = [];

            public function send(string $phone, string $message, string $eventKey): array
            {
                $this->messages[] = [$phone, $message];
                return ['state' => 'Queued'];
            }
        };
        $controller = new class ($gateway) extends \App\Controllers\GuardianConsentController {
            public function __construct(private \App\Libraries\SmsGateway $gateway) {}

            protected function smsGateway(): \App\Libraries\SmsGateway
            {
                return $this->gateway;
            }
        };
        $savedEnv = $_ENV;
        $_ENV['GUARDIAN_CONSENT_NOTICE'] = 'Approved fixture notice.';
        $_ENV['IPROG_SMS_API_TOKEN'] = 'fixture-token';
        try {
            $controller->initController($this->request($path, 'POST', [
                'verified_phone' => '09123456789',
                'verified_name' => 'Initial Guardian',
                'checked_records' => '1',
                'delivery' => 'sms',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertCount(1, $gateway->messages);
            preg_match('/enter code ([A-Z0-9]{4}-[A-Z0-9]{4})/', $gateway->messages[0][1], $oldMatch);
            $oldCode = $oldMatch[1] ?? '';
            $this->assertNotSame('', $oldCode);

            $this->rbacDb->table('guardian_consents')->where('user_id', 12)->update([
                'requested_at' => date('Y-m-d H:i:s', time() - 301),
            ]);
            $controller->initController($this->request($path, 'POST', [
                'verified_phone' => '09998887777',
                'verified_name' => 'Updated Guardian',
                'checked_records' => '1',
                'delivery' => 'sms',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertCount(2, $gateway->messages);
            preg_match('/enter code ([A-Z0-9]{4}-[A-Z0-9]{4})/', $gateway->messages[1][1], $newMatch);
            $newCode = $newMatch[1] ?? '';
            $this->assertNotSame('', $newCode);

            $public = \App\Controllers\GuardianConsentController::class;
            session()->remove('isLoggedIn');
            $this->assertSame(404, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09123456789',
                'consent_code' => $oldCode,
            ])->lookup()->getStatusCode());
            $this->assertSame(404, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09998887777',
                'consent_code' => $oldCode,
            ])->lookup()->getStatusCode());
            $this->assertSame(200, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09998887777',
                'consent_code' => $newCode,
            ])->lookup()->getStatusCode());

            // Switching guardian contact with a replacement manual link invalidates prior SMS and older manual links.
            $this->login(2);
            $controller->initController($this->request($path, 'POST', [
                'verified_phone' => '09181112222',
                'verified_name' => 'Backup Guardian',
                'checked_records' => '1',
                'delivery' => 'manual',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $manualToken = basename((string) parse_url((string) session()->getFlashdata('manual_consent_link'), PHP_URL_PATH));
            $this->assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $manualToken);

            session()->remove('isLoggedIn');
            $this->assertSame(404, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09998887777',
                'consent_code' => $newCode,
            ])->lookup()->getStatusCode());
            $this->assertSame(200, $this->controller($public, 'guardian-consent/' . $manualToken)->form($manualToken)->getStatusCode());
        } finally {
            \App\Libraries\GuardianConsent::clearTokens(12);
            $_ENV = $savedEnv;
        }
    }

    public function testSensitiveRoutesKeepAuthAndRegistrationActionsRequirePost(): void
    {
        $routes = service('routes'); $routes->loadRoutes();
        $this->assertFalse($routes->shouldAutoRoute());
        $get = $routes->getRoutes('GET'); $post = $routes->getRoutes('POST');
        foreach (['admin/api/vents', 'admin/api/student-profile/([0-9]+)', 'principal/dashboard', 'principal/api/analytics', 'principal/reports/export', 'admin/users', 'admin/audit-logs'] as $path) {
            $this->assertArrayHasKey($path, $get);
            $this->assertContains('auth', $routes->getFiltersForRoute($path, 'GET'));
        }
        foreach (['admin/approve-student/([0-9]+)', 'admin/reject-student/([0-9]+)', 'admin/registrations/([0-9]+)/send-consent'] as $path) {
            $this->assertArrayNotHasKey($path, $get);
            $this->assertArrayHasKey($path, $post);
            $this->assertContains('auth', $routes->getFiltersForRoute($path, 'POST'));
        }
        $this->assertArrayHasKey('student/vent/tracking', $get);
        $this->assertArrayNotHasKey('student/vent/tracking/read/([0-9]+)', $get);
        $this->assertArrayHasKey('student/vent/tracking/read/([0-9]+)', $post);
        foreach ([0, 1, 2, 3] as $role) {
            $this->assertSame($role === 0, RoleAccess::allows($role, 'student/vent/tracking'));
            $this->assertSame($role === 0, RoleAccess::allows($role, 'student/vent/tracking/read/1'));
        }
        foreach (['GET', 'POST'] as $verb) foreach ($routes->getRoutes($verb) as $pattern => $handler) {
            if (!in_array('auth', $routes->getFiltersForRoute($pattern, $verb), true)) continue;
            $path = str_replace(['([0-9]+)', '([^/]+)', '(.*)', '(.+)'], ['10', 'fixture.png', 'dashboard', 'dashboard'], $pattern);
            $this->assertNotEmpty(array_filter([0, 1, 2, 3], static fn ($role) => RoleAccess::allows($role, $path)), 'Protected route missing from permission policy: ' . $path);
        }
        foreach ([0, 1, 2, 3] as $role) $this->assertFalse(RoleAccess::allows($role, 'admin/unknown-private-resource'));
    }

    public function testBrowserOnWrongDashboardReturnsToOwnWorkspace(): void
    {
        foreach ([1, 2, 3] as $role) {
            $this->login($role);
            $request = $this->request('student/dashboard');
            $request->setHeader('Accept', 'text/html');
            $response = (new AuthFilter())->before($request);
            $this->assertSame(302, $response->getStatusCode());
            $this->assertStringEndsWith(RoleAccess::home($role), $response->getHeaderLine('Location'));
        }
    }

    public function testSharedLoginAcceptsStudentIdAndLeadingZeroLrn(): void
    {
        $this->rbacDb->table('users')->where('id', 10)->update(['password_hash' => password_hash('LoginPassword!9', PASSWORD_DEFAULT)]);
        $this->rbacDb->table('users')->where('id', 10)->update(['lrn' => '012345678901']);
        foreach (['PRIVATE_ID_10', '012345678901'] as $identifier) {
            session()->destroy();
            $response = $this->controller(\App\Controllers\AuthController::class, 'login/authenticate', ['identifier' => $identifier, 'password' => 'LoginPassword!9'])->authenticateStudent();
            $this->assertStringEndsWith('/student/dashboard', $response->getHeaderLine('Location'));
            $this->assertSame(10, (int) session()->get('user_id'));
            $this->assertSame(0, (int) session()->get('role'));
        }
    }

    public function testExistingStudentsCanStillUseRegisteredName(): void
    {
        $this->rbacDb->table('users')->where('id', 10)->update(['password_hash' => password_hash('LoginPassword!9', PASSWORD_DEFAULT)]);
        $response = $this->controller(\App\Controllers\AuthController::class, 'login/authenticate', ['identifier' => 'PRIVATE_STUDENT_10', 'password' => 'LoginPassword!9'])->authenticateStudent();
        $this->assertStringEndsWith('/student/dashboard', $response->getHeaderLine('Location'));
        $this->assertSame(10, (int) session()->get('user_id'));
    }

    public function testSharedLoginSendsEveryStaffRoleThroughOtp(): void
    {
        $_ENV['staffLogin.otpEnabled'] = 'true';
        try {
            foreach ([1, 2, 3] as $role) {
                session()->destroy();
                $this->rbacDb->table('users')->where('id', $role)->update(['password_hash' => password_hash('StaffPassword!9', PASSWORD_DEFAULT)]);
                $this->rbacDb->table('users')->where('id', $role)->update(['email' => 'staff' . $role . '@example.test']);
                foreach (['Staff ' . $role, 'staff' . $role . '@example.test'] as $identifier) {
                    session()->destroy();
                    $response = $this->controller(SharedLoginNoMailController::class, 'login/authenticate', ['identifier' => $identifier, 'password' => 'StaffPassword!9'])->authenticateStudent();
                    $this->assertStringEndsWith('/admin/otp', $response->getHeaderLine('Location'));
                    $this->assertFalse((bool) session()->get('isLoggedIn'));
                    $this->assertSame($role, (int) session()->get('temp_role'));
                }
            }
        } finally {
            unset($_ENV['staffLogin.otpEnabled']);
        }
    }

    public function testAllStaffRolesSkipOtpWhileTemporarilyDisabled(): void
    {
        unset($_ENV['staffLogin.otpEnabled']);
        foreach ([1, 2, 3] as $role) {
            session()->destroy();
            $this->rbacDb->table('users')->where('id', $role)->update(['password_hash' => password_hash('StaffPassword!9', PASSWORD_DEFAULT)]);
            $response = $this->controller(SharedLoginNoMailController::class, 'admin/login/authenticate', ['name' => 'Staff ' . $role, 'password' => 'StaffPassword!9'])->authenticateAdmin();
            $this->assertStringEndsWith(RoleAccess::home($role), $response->getHeaderLine('Location'));
            $this->assertTrue((bool) session()->get('isLoggedIn'));
            $this->assertSame($role, (int) session()->get('user_id'));
            $this->assertFalse(session()->has('otp'));
        }
    }

    public function testAllStaffIncludingNamedAdminAccountsRequireOtpAfterValidPassword(): void
    {
        $_ENV['staffLogin.otpEnabled'] = 'true';
        $_ENV['staffLogin.demoOtpBypassEnabled'] = 'true';

        try {
            foreach ([
                ['id' => 3, 'name' => 'Principal', 'role' => 3],
                ['id' => 1, 'name' => 'Counselor', 'role' => 1],
                ['id' => 2, 'name' => 'Superadmin', 'role' => 2],
                ['id' => 2, 'name' => 'SuperAdmin', 'role' => 2],
            ] as $account) {
                session()->destroy();
                $this->rbacDb->table('users')->where('id', $account['id'])->update([
                    'name' => $account['name'],
                    'access_disabled' => 0,
                    'password_hash' => password_hash('DemoTestPassword!9', PASSWORD_DEFAULT),
                ]);
                if ($account['role'] !== 1) {
                    $this->rbacDb->table('users')->where('id', $account['id'])->update([
                        'email' => 'staff' . $account['id'] . '@example.test',
                    ]);
                }

                $response = $this->controller(SharedLoginNoMailController::class, 'admin/login/authenticate', [
                    'name' => $account['name'],
                    'password' => 'DemoTestPassword!9',
                ])->authenticateAdmin();
                $this->assertStringEndsWith('/admin/otp', $response->getHeaderLine('Location'));
                $this->assertFalse((bool) session()->get('isLoggedIn'));
                $this->assertSame($account['id'], (int) session()->get('temp_user_id'));
                $this->assertSame($account['role'], (int) session()->get('temp_role'));
                $otp = (string) session()->get('otp');
                $this->assertMatchesRegularExpression('/\A[0-9]{6}\z/', $otp);
                $this->assertSame(0, $this->rbacDb->table('audit_logs')->where('action', 'DEMO_LOGIN_OTP_BYPASS')->countAllResults());

                $verified = $this->controller(SharedLoginNoMailController::class, 'admin/verify-otp', ['otp' => $otp])->verifyOtp();
                $this->assertStringEndsWith(RoleAccess::home($account['role']), $verified->getHeaderLine('Location'));
                $this->assertTrue((bool) session()->get('isLoggedIn'));
                $this->assertSame($account['id'], (int) session()->get('user_id'));

                session()->destroy();
                session()->remove(['isLoggedIn', 'user_id', 'role', 'role_name', 'auth_version']);
                $this->controller(SharedLoginNoMailController::class, 'admin/login/authenticate', [
                    'name' => $account['name'],
                    'password' => 'wrong-password',
                ])->authenticateAdmin();
                $this->assertFalse((bool) session()->get('isLoggedIn'));
                $this->assertFalse(session()->has('otp'));

                $this->rbacDb->table('users')->where('id', $account['id'])->update(['access_disabled' => 1]);
                $this->controller(SharedLoginNoMailController::class, 'admin/login/authenticate', [
                    'name' => $account['name'],
                    'password' => 'DemoTestPassword!9',
                ])->authenticateAdmin();
                $this->assertFalse((bool) session()->get('isLoggedIn'));
                $this->assertFalse(session()->has('otp'));
            }
        } finally {
            unset($_ENV['staffLogin.otpEnabled'], $_ENV['staffLogin.demoOtpBypassEnabled']);
        }
    }

    public function testDemoBypassHelperAndEnvSwitchesCannotBypassOtp(): void
    {
        $this->assertFalse(method_exists(\App\Controllers\AuthController::class, 'demoOtpBypassAllowed'));

        $_ENV['staffLogin.otpEnabled'] = 'true';
        $_ENV['staffLogin.demoOtpBypassEnabled'] = 'true';
        try {
            $this->rbacDb->table('users')->where('id', 1)->update(['password_hash' => password_hash('StaffPassword!9', PASSWORD_DEFAULT)]);
            $response = $this->controller(SharedLoginNoMailController::class, 'admin/login/authenticate', ['name' => 'Staff 1', 'password' => 'StaffPassword!9'])->authenticateAdmin();
            $this->assertStringEndsWith('/admin/otp', $response->getHeaderLine('Location'));
            $this->assertFalse((bool) session()->get('isLoggedIn'));
            $this->assertTrue(session()->has('otp'));
        } finally {
            unset($_ENV['staffLogin.otpEnabled'], $_ENV['staffLogin.demoOtpBypassEnabled']);
        }
    }

    public function testSharedLoginRejectsDisabledAndPendingStudents(): void
    {
        $this->rbacDb->table('users')->where('id', 12)->update(['password_hash' => password_hash('LoginPassword!9', PASSWORD_DEFAULT)]);
        $response = $this->controller(\App\Controllers\AuthController::class, 'login/authenticate', ['identifier' => 'PRIVATE_ID_12', 'password' => 'LoginPassword!9'])->authenticateStudent();
        $this->assertFalse((bool) session()->get('isLoggedIn'));
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testStaffLoginQueryRejectsWrongPasswordWithoutSqlError(): void
    {
        foreach ([1, 2, 3] as $role) {
            session()->destroy();
            $response = $this->controller(\App\Controllers\AuthController::class, 'admin/login/authenticate', ['name' => 'Staff ' . $role, 'password' => 'wrong-password'])->authenticateAdmin();
            $this->assertSame(302, $response->getStatusCode());
            $this->assertFalse((bool) session()->get('isLoggedIn'));
        }
    }

    public function testOtpResendContactQueryHandlesRemovedAccountWithoutSqlError(): void
    {
        session()->set(['temp_user_id' => 9999, 'otp' => '123456', 'otp_resend_time' => time() - 61, 'otp_resend_count' => 0]);
        $response = $this->controller(\App\Controllers\AuthController::class, 'admin/resend-otp')->resendOtp();
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/admin/login', $response->getHeaderLine('Location'));
        $this->assertFalse(session()->has('otp'));
    }

    public function testSuperAdminManualLinkFlashesUrlAndStudentMetadata(): void
    {
        $this->login(2);
        $savedNotice = $_ENV['GUARDIAN_CONSENT_NOTICE'] ?? null;
        $_ENV['GUARDIAN_CONSENT_NOTICE'] = 'Approved fixture notice.';
        try {
            $post = [
                'verified_phone' => '09123456789',
                'verified_name' => 'Test Guardian',
                'checked_records' => '1',
                'delivery' => 'manual',
            ];
            $response = $this->controller(\App\Controllers\GuardianConsentController::class, 'admin/registrations/12/send-consent', $post)->send(12);
            $this->assertSame(302, $response->getStatusCode());
            $link = (string) session()->getFlashdata('manual_consent_link');
            $meta = session()->getFlashdata('manual_consent_meta');
            $this->assertStringContainsString('/guardian-consent/', $link);
            $this->assertIsArray($meta);
            $this->assertSame('PRIVATE_STUDENT_12', $meta['student_name'] ?? null);
            $this->assertSame('Test Guardian', $meta['guardian_name'] ?? null);
            $this->assertSame('+639123456789', $meta['phone'] ?? null);
            $this->assertNotEmpty($meta['expires_at'] ?? '');
        } finally {
            if ($savedNotice === null) {
                unset($_ENV['GUARDIAN_CONSENT_NOTICE']);
            } else {
                $_ENV['GUARDIAN_CONSENT_NOTICE'] = $savedNotice;
            }
        }
    }

    public function testCounselorAuditLogsAreScopedToGuidanceEventsAndUseManilaTimestamps(): void
    {
        $this->rbacDb->table('audit_logs')->insertBatch([
            [
                'user_id' => 1,
                'action' => 'VIEW_VENT',
                'entity_type' => 'vent',
                'entity_id' => 101,
                'ip_address' => '203.0.113.55',
                'user_agent' => 'TestBrowser/1.0',
                'created_at' => '2026-11-14 01:05:09',
            ],
            [
                'user_id' => 1,
                'action' => 'USER_REGISTERED',
                'entity_type' => 'user',
                'entity_id' => 10,
                'ip_address' => '203.0.113.55',
                'user_agent' => 'TestBrowser/1.0',
                'created_at' => '2026-11-14 08:15:30',
            ],
            [
                'user_id' => 1,
                'action' => 'SESSION_SCHEDULED',
                'entity_type' => 'meeting',
                'entity_id' => 301,
                'ip_address' => '203.0.113.55',
                'user_agent' => 'TestBrowser/1.0',
                'created_at' => '2026-11-14 09:20:45',
            ],
            [
                'user_id' => 1,
                'action' => 'SAVED_CASE_NOTES',
                'entity_type' => 'counselor_note',
                'entity_id' => 401,
                'ip_address' => '203.0.113.55',
                'user_agent' => 'TestBrowser/1.0',
                'created_at' => '2026-11-14 10:00:00',
            ],
            [
                'user_id' => 2,
                'action' => 'LOGIN_SUCCESS',
                'entity_type' => 'system',
                'entity_id' => 1,
                'ip_address' => '203.0.113.55',
                'user_agent' => 'TestBrowser/1.0',
                'created_at' => '2026-11-14 11:00:00',
            ],
            [
                'user_id' => 2,
                'action' => 'USER_CREATED',
                'entity_type' => 'user',
                'entity_id' => 55,
                'ip_address' => '203.0.113.55',
                'user_agent' => 'TestBrowser/1.0',
                'created_at' => '2026-11-14 11:05:00',
            ],
        ]);

        $this->login(1);
        \Config\Services::resetSingle('response');
        $counselorController = new \App\Controllers\AdminController();
        $counselorController->initController(
            $this->request('admin/audit-logs', 'GET'),
            \Config\Services::response(),
            \Config\Services::logger()
        );
        $counselorHtml = (string) $counselorController->auditLogs();

        $this->assertStringContainsString('Guidance Audit Logs', $counselorHtml);
        $this->assertStringContainsString('Timestamp (PHT)', $counselorHtml);
        $this->assertStringContainsString('1:05:09 AM PHT', $counselorHtml);
        $this->assertStringContainsString('4 entries', $counselorHtml);
        $this->assertStringContainsString('View vent (reference #101)', $counselorHtml);
        $this->assertStringContainsString('User registered (reference #10)', $counselorHtml);
        $this->assertStringContainsString('Session scheduled (reference #301)', $counselorHtml);
        $this->assertStringContainsString('Saved case notes (reference #401)', $counselorHtml);
        $this->assertStringNotContainsString('Login success', $counselorHtml);
        $this->assertStringNotContainsString('User created (reference #55)', $counselorHtml);
        $this->assertStringNotContainsString('203.0.113.55', $counselorHtml);
        $this->assertStringNotContainsString('IP address', $counselorHtml);
        $this->assertStringNotContainsString('System (Login/Logout)', $counselorHtml);

        $this->login(2);
        \Config\Services::resetSingle('response');
        $adminController = new \App\Controllers\AdminController();
        $adminController->initController(
            $this->request('admin/audit-logs', 'GET'),
            \Config\Services::response(),
            \Config\Services::logger()
        );
        $adminHtml = (string) $adminController->auditLogs();

        $this->assertStringContainsString('System Audit Logs', $adminHtml);
        $this->assertStringContainsString('6 entries', $adminHtml);
        $this->assertStringContainsString('Login success', $adminHtml);
        $this->assertStringContainsString('User created (reference #55)', $adminHtml);
        $this->assertStringContainsString('203.0.113.55', $adminHtml);
        $this->assertStringContainsString('IP address', $adminHtml);
        $this->assertStringContainsString('System (Login/Logout)', $adminHtml);
    }

    public function testManilaTimeIgnoresServerTimezoneAndParsesUtcAndNaiveValues(): void
    {
        $previousTz = date_default_timezone_get();

        try {
            date_default_timezone_set('America/New_York');

            $this->assertSame('2023-11-15 06:13:20', \App\Libraries\ManilaTime::now('Y-m-d H:i:s', 1700000000));
            $this->assertSame(1700000000, \App\Libraries\ManilaTime::unix('2023-11-15 06:13:20'));
            $this->assertSame('2026-11-14 01:30:05', \App\Libraries\ManilaTime::format('2026-11-13 17:30:05Z', 'Y-m-d H:i:s'));
            $this->assertSame('Nov 14, 2026 1:30:05 AM', \App\Libraries\ManilaTime::format('2026-11-14T01:30:05+08:00', 'M d, Y g:i:s A'));
            $this->assertSame('Nov 14, 2026 1:05:09 AM', \App\Libraries\ManilaTime::format('2026-11-14 01:05:09', 'M d, Y g:i:s A'));
            $this->assertSame('—', \App\Libraries\ManilaTime::format(null));
            $this->assertSame('N/A', \App\Libraries\ManilaTime::format('not-a-date', 'M d, Y', 'N/A'));

            \App\Libraries\ManilaTime::ensurePhpTimezone();
            $this->assertSame('Asia/Manila', date_default_timezone_get());
        } finally {
            date_default_timezone_set($previousTz ?: 'Asia/Manila');
            \App\Libraries\ManilaTime::ensurePhpTimezone();
        }
    }

    public function testGuardianConsentEmailDeliveryCoexistsWithSmsEnforcesCooldownBlocksReplayAndLogsAudit(): void
    {
        $this->rbacDb->table('users')->where('id', 12)->update(['parent_email' => null]);
        $path = 'admin/registrations/12/send-consent';
        $gateway = new class extends \App\Libraries\SmsGateway {
            public array $messages = [];

            public function send(string $phone, string $message, string $eventKey): array
            {
                $this->messages[] = [$phone, $message];
                return ['state' => 'Queued'];
            }
        };
        $mailState = (object) [
            'configured' => false,
            'succeed' => true,
            'sent' => [],
        ];
        $controller = new class ($gateway, $mailState) extends \App\Controllers\GuardianConsentController {
            public function __construct(
                private \App\Libraries\SmsGateway $gateway,
                private object $mailState
            ) {}

            protected function smsGateway(): \App\Libraries\SmsGateway
            {
                return $this->gateway;
            }

            protected function hasConfiguredEmail(): bool
            {
                return $this->mailState->configured;
            }

            protected function sendConsentEmail(
                string $recipientEmail,
                string $verifiedName,
                string $url,
                string $expiresAt,
                int $studentUserId
            ): bool {
                $this->mailState->sent[] = [
                    'recipient' => $recipientEmail,
                    'verified_name' => $verifiedName,
                    'url' => $url,
                    'expires_at' => $expiresAt,
                    'user_id' => $studentUserId,
                ];
                return $this->mailState->succeed;
            }
        };

        $savedEnv = $_ENV;
        $_ENV['GUARDIAN_CONSENT_NOTICE'] = 'Approved hybrid notice.';
        $_ENV['IPROG_SMS_API_TOKEN'] = 'fixture-token';

        try {
            $this->login(2);

            // Missing SMTP configuration rejects cleanly before creating any consent row.
            $controller->initController($this->request($path, 'POST', [
                'verified_phone' => '09123456789',
                'verified_name' => 'Hybrid Guardian',
                'verified_email' => 'guardian@example.com',
                'checked_records' => '1',
                'delivery' => 'email',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertStringContainsString('SMTP email service', (string) session()->getFlashdata('error'));
            $this->assertNull($this->rbacDb->table('guardian_consents')->where('user_id', 12)->get()->getRowArray());

            $mailState->configured = true;

            // Missing guardian email on email delivery fails without mutating consent rows.
            $controller->initController($this->request($path, 'POST', [
                'verified_phone' => '09123456789',
                'verified_name' => 'Hybrid Guardian',
                'verified_email' => '',
                'checked_records' => '1',
                'delivery' => 'email',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertStringContainsString('valid guardian email', (string) session()->getFlashdata('error'));
            $this->assertNull($this->rbacDb->table('guardian_consents')->where('user_id', 12)->get()->getRowArray());

            // Failed SMTP send records EmailFailed without logging GUARDIAN_CONSENT_EMAIL_SENT and permits immediate retry.
            $mailState->succeed = false;
            $controller->initController($this->request($path, 'POST', [
                'verified_phone' => '09123456789',
                'verified_name' => 'Hybrid Guardian',
                'verified_email' => 'Hybrid.Guardian@Example.com',
                'checked_records' => '1',
                'delivery' => 'email',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $failedRow = $this->rbacDb->table('guardian_consents')->where('user_id', 12)->get()->getRowArray();
            $this->assertSame('EmailFailed', $failedRow['sms_state']);
            $this->assertSame(0, $this->rbacDb->table('audit_logs')->where('action', 'GUARDIAN_CONSENT_EMAIL_SENT')->countAllResults());

            // Successful email saves normalized parent_email, records EmailSent + audit, and enforces 5-min email cooldown.
            $mailState->succeed = true;
            $controller->initController($this->request($path, 'POST', [
                'use_verified' => '1',
                'delivery' => 'email',
            ]), Services::response(), Services::logger());
            $controller->send(12);

            $sentRow = $this->rbacDb->table('guardian_consents')->where('user_id', 12)->get()->getRowArray();
            $studentRow = $this->rbacDb->table('users')->select('id AS user_id, student_id, lrn, grade_level, section, parent_email, parent_phone, adviser_name')->where('id', 12)->get()->getRowArray();
            $this->assertSame('EmailSent', $sentRow['sms_state']);
            $this->assertSame('hybrid.guardian@example.com', $studentRow['parent_email']);
            $this->assertCount(2, $mailState->sent);
            $emailUrl = $mailState->sent[1]['url'];
            $emailToken = basename((string) parse_url($emailUrl, PHP_URL_PATH));
            $this->assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $emailToken);
            $this->assertSame(1, $this->rbacDb->table('audit_logs')->where('action', 'GUARDIAN_CONSENT_EMAIL_SENT')->countAllResults());

            $controller->initController($this->request($path, 'POST', [
                'use_verified' => '1',
                'delivery' => 'email',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertStringContainsString('Wait 5 minutes', (string) session()->getFlashdata('error'));
            $this->assertCount(2, $mailState->sent);

            // Guidance counselor sees GUARDIAN_CONSENT_EMAIL_SENT inside scoped Guidance Audit Logs.
            $this->login(1);
            Services::resetSingle('response');
            $adminController = new \App\Controllers\AdminController();
            $adminController->initController($this->request('admin/audit-logs', 'GET'), Services::response(), Services::logger());
            $this->assertStringContainsString('Guardian consent email sent (reference #12)', (string) $adminController->auditLogs());

            // Staff can still send a follow-up SMS without invalidating the emailed link, and SMS still respects 5-min cooldown.
            $this->login(2);
            $controller->initController($this->request($path, 'POST', [
                'use_verified' => '1',
                'delivery' => 'sms',
            ]), Services::response(), Services::logger());
            $controller->send(12);
            $this->assertCount(1, $gateway->messages);
            preg_match('/enter code ([A-Z0-9]{4}-[A-Z0-9]{4})/', $gateway->messages[0][1], $smsMatch);
            $smsCode = $smsMatch[1] ?? '';
            $this->assertNotSame('', $smsCode);

            // Both the earlier emailed link and the follow-up SMS code stay active until responded.
            $public = \App\Controllers\GuardianConsentController::class;
            session()->remove('isLoggedIn');
            $this->assertSame(200, $this->controller($public, 'guardian-consent/' . $emailToken)->form($emailToken)->getStatusCode());
            $this->assertSame(200, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09123456789',
                'consent_code' => $smsCode,
            ])->lookup()->getStatusCode());

            // Guardian responds using the emailed link even after SMS updated DB token_hash; closes all tokens and blocks replay.
            $this->assertSame(200, $this->controller($public, 'guardian-consent/' . $emailToken . '/respond', [
                'guardian_name' => 'Hybrid Guardian',
                'choice' => 'accepted',
            ])->respond($emailToken)->getStatusCode());

            $completedRow = $this->rbacDb->table('guardian_consents')->where('user_id', 12)->get()->getRowArray();
            $this->assertSame('accepted', $completedRow['response']);
            $this->assertNull($completedRow['token_hash']);
            $this->assertSame(404, $this->controller($public, 'guardian-consent/' . $emailToken)->form($emailToken)->getStatusCode());
            $this->assertSame(404, $this->controller($public, 'guardian-consent', [
                'guardian_phone' => '09123456789',
                'consent_code' => $smsCode,
            ])->lookup()->getStatusCode());
        } finally {
            \App\Libraries\GuardianConsent::clearTokens(12);
            $_ENV = $savedEnv;
        }
    }
}

class SharedLoginNoMailController extends \App\Controllers\AuthController
{
    protected function sendOtpEmail(array $user, string $recipientEmail, string $otp): bool { return false; }
}
