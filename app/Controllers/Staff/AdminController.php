<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\UserRepository;
use App\Services\ApplicationService;
use App\Services\AuditLogger;
use App\Services\BrandingImages;
use App\Services\ChangeControl;
use App\Services\Settings;
use App\Services\Theme;
use App\Services\ProfileService;
use App\Validators\ProductValidator;

final class AdminController extends Controller
{
    public function dashboard(Request $r): Response
    {
        $u = $this->user();
        $counts = array_column(Db::all('SELECT status, COUNT(*) AS n FROM applications GROUP BY status'), 'n', 'status');
        $unallocated = Db::all(
            'SELECT a.id, a.reference, a.amount_requested, a.submitted_at, p.name AS product_name, u.first_name, u.last_name
             FROM applications a JOIN loan_products p ON p.id = a.product_id JOIN users u ON u.id = a.applicant_id
             WHERE a.status = "submitted" ORDER BY a.submitted_at'
        );
        $approvals = Db::all(
            'SELECT a.id, a.reference, a.amount_requested, a.escalated, p.name AS product_name, u.first_name, u.last_name
             FROM applications a JOIN loan_products p ON p.id = a.product_id JOIN users u ON u.id = a.applicant_id
             WHERE a.status = "pending_approval" ORDER BY a.escalated DESC, a.submitted_at'
        );
        return $this->view('admin/dashboard', [
            'title' => 'Admin dashboard', 'user' => $u, 'counts' => $counts, 'unallocated' => $unallocated, 'approvals' => $approvals,
            'newEnquiries' => (int) Db::value('SELECT COUNT(*) FROM enquiries WHERE status = "new"'),
            'pendingChanges' => (int) Db::value('SELECT COUNT(*) FROM pending_changes WHERE status = "pending"'),
        ]);
    }

    public function applications(Request $r): Response
    {
        $status = (string) ($r->query['status'] ?? '');
        $where = isset(ApplicationService::TRANSITIONS[$status]) || in_array($status, ['declined', 'withdrawn', 'expired', 'settled'], true) ? 'WHERE a.status = ?' : 'WHERE a.status <> "draft"';
        $params = $where === 'WHERE a.status = ?' ? [$status] : [];
        $rows = Db::all(
            "SELECT a.id, a.reference, a.amount_requested, a.term_months, a.status, a.submitted_at, p.name AS product_name,
                    u.first_name, u.last_name, c.first_name AS c_first, c.last_name AS c_last
             FROM applications a JOIN loan_products p ON p.id = a.product_id JOIN users u ON u.id = a.applicant_id LEFT JOIN users c ON c.id = a.consultant_id
             {$where} ORDER BY a.id DESC LIMIT 200",
            $params
        );
        return $this->view('admin/applications', ['title' => 'Applications', 'rows' => $rows, 'status' => $status]);
    }

    public function allocate(Request $r, string $id): Response
    {
        $u = $this->user();
        try {
            ApplicationService::assign((int) $id, (int) $r->input('consultant_id'), (int) $u['id']);
        } catch (\DomainException $e) {
            return $this->fail('/admin/applications/' . (int) $id, $e->getMessage());
        }
        $this->flash('success', 'Application allocated.');
        return $this->redirect('/admin/applications/' . (int) $id);
    }

    public function products(Request $r): Response
    {
        return $this->view('admin/products', ['title' => 'Loan products', 'products' => Db::all('SELECT * FROM loan_products ORDER BY id')]);
    }

    public function saveProduct(Request $r, string $id): Response
    {
        $u = $this->user();
        $p = Db::one('SELECT * FROM loan_products WHERE id = ?', [(int) $id]) ?? $this->abort(404);
        $v = ProductValidator::fromInput($r->post);
        if ($v['errors']) {
            return $this->fail('/admin/products', $v['errors']);
        }
        ChangeControl::applyProduct($u, $p, $v['values']);
        $this->flash('success', $p['name'] . ' saved' . ($v['values']['is_active'] ? ' and open for applications.' : ' (not open for applications).'));
        return $this->redirect('/admin/products');
    }
    /** Text settings: key => [label, max length]. */
    private const BRANDING_TEXT = [
        'name' => ['Legal name', 120], 'short_name' => ['Short name', 40], 'tagline' => ['Tagline', 160], 'subtitle' => ['Header subtitle', 60],
        'address' => ['Address', 255], 'registration_number' => ['Registration number', 40], 'ncr_number' => ['NCR registration number', 40],
    ];

    public function branding(Request $r): Response
    {
        $values = [];
        foreach (['name', 'short_name', 'tagline', 'subtitle', 'email', 'phone', 'whatsapp', 'website', 'address', 'registration_number', 'ncr_number'] as $k) {
            $values[$k] = (string) company($k);
        }
        $values['show_map'] = Settings::get('show_map', '1') === '0' ? '0' : '1';
        $values['brand_color'] = Theme::color();
        $values['brand_color_mode'] = Theme::colorMode();
        return $this->view('admin/branding', [
            'title' => 'Company and branding', 'values' => array_merge($values, Session::pullOld()), 'hasLogo' => BrandingImages::exists(),
        ]);
    }

    public function saveBranding(Request $r): Response
    {
        $u = $this->user();
        $back = '/admin/branding';
        $errors = [];
        $new = [];
        foreach (self::BRANDING_TEXT as $k => [$label, $max]) {
            $v = $r->input($k);
            if (mb_strlen($v) > $max) {
                $errors[] = $label . ' must be at most ' . $max . ' characters.';
            }
            $new[$k] = $v;
        }
        foreach (['name' => 'Legal name', 'short_name' => 'Short name'] as $k => $label) {
            if ($new[$k] === '') {
                $errors[] = $label . ' is required.';
            }
        }
        $email = $r->input('email');
        if ($email !== '' && (mb_strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $errors[] = 'Enter a valid email address or leave it empty.';
        }
        $new['email'] = $email;
        $new['phone'] = preg_replace('/[^0-9+() \-]/', '', $r->input('phone')) ?? '';
        $new['whatsapp'] = preg_replace('/\D+/', '', $r->input('whatsapp')) ?? '';
        $site = preg_replace('#^https?://#i', '', $r->input('website')) ?? '';
        $new['website'] = rtrim($site, '/');
        if (mb_strlen($new['website']) > 120 || mb_strlen($new['phone']) > 30 || mb_strlen($new['whatsapp']) > 20) {
            $errors[] = 'The website, phone or WhatsApp value is too long.';
        }
        $new['show_map'] = $r->input('show_map') === '1' ? '1' : '0';
        $mode = $r->input('brand_color_mode') === 'logo' ? 'logo' : 'manual';
        $new['brand_color_mode'] = $mode;
        $color = strtolower($r->input('brand_color'));
        if ($mode === 'manual' && !preg_match('/^#[0-9a-f]{6}$/', $color)) {
            $errors[] = 'The brand colour must look like #0a7cff.';
        }
        $new['brand_color'] = $mode === 'manual' ? $color : Theme::color();

        $file = $_FILES['logo'] ?? [];
        $uploaded = $file !== [] && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($uploaded) {
            $logoError = BrandingImages::validate($file);
            if ($logoError === null && !is_uploaded_file((string) $file['tmp_name'])) {
                $logoError = 'The logo could not be uploaded. Please try again.';
            }
            if ($logoError !== null) {
                $errors[] = $logoError;
            }
        }
        $logoColor = null;
        // With no logo yet, logo mode keeps the current colour until a logo is uploaded.
        if ($mode === 'logo' && !$uploaded && BrandingImages::exists()) {
            if (($logoColor = BrandingImages::logoColor()) === null) {
                $errors[] = 'No clear colour could be found in your logo. Choose the colour yourself.';
            }
        }
        if ($errors) {
            Session::old(array_diff_key($r->post, ['_csrf' => 1]));
            return $this->fail($back, $errors);
        }

        $previousColor = Theme::color();
        $previousMode = Theme::colorMode();
        $noLogoColor = false;
        if ($uploaded) {
            try {
                $logoColor = BrandingImages::process($file);
            } catch (\RuntimeException $e) {
                return $this->fail($back, $e->getMessage());
            }
            $noLogoColor = $mode === 'logo' && $logoColor === null;
        }
        if ($mode === 'logo') {
            if ($logoColor !== null) {
                $new['brand_color'] = $logoColor;
            } elseif ($uploaded) {
                // The new logo has no clear colour: keep the current colour and switch to manual.
                $new['brand_color_mode'] = 'manual';
            }
        }

        $changed = [];
        $pairs = [];
        foreach ($new as $k => $v) {
            $before = match ($k) {
                'show_map' => Settings::get('show_map', '1') === '0' ? '0' : '1',
                'brand_color' => $previousColor,
                'brand_color_mode' => $previousMode,
                default => (string) company($k),
            };
            if ($v !== $before) {
                $changed[] = $k;
            }
            $pairs[$k] = $v === '' ? null : $v;
        }
        Settings::set($pairs, (int) $u['id']);
        AuditLogger::log((int) $u['id'], 'settings.branding', 'settings', null, ['changed' => $changed, 'logo_uploaded' => $uploaded]);
        $this->flash('success', 'Company and branding saved.');
        if ($noLogoColor) {
            $this->flash('warning', 'No clear colour could be found in the new logo, so the brand colour did not change. Choose it yourself below.');
        }
        return $this->redirect($back);
    }

    public function changes(Request $r): Response
    {
        $u = $this->user();
        $rows = Db::all('SELECT c.*, p.first_name AS p_first, p.last_name AS p_last, p.role AS p_role, d.first_name AS d_first, d.last_name AS d_last FROM pending_changes c JOIN users p ON p.id = c.proposed_by LEFT JOIN users d ON d.id = c.decided_by ORDER BY c.status = "pending" DESC, c.id DESC LIMIT 100');
        foreach ($rows as &$row) {
            $row['values'] = json_decode((string) $row['payload'], true) ?: [];
            $row['current'] = $row['kind'] === 'product'
                ? (Db::one('SELECT * FROM loan_products WHERE id = ?', [$row['target_id']]) ?? [])
                : ($row['kind'] === 'user' ? (Db::one('SELECT role, approval_limit FROM users WHERE id = ?', [$row['target_id']]) ?? []) : []);
        }
        return $this->view('admin/changes', ['title' => 'Pending changes', 'rows' => $rows, 'user' => $u]);
    }

    public function decideChange(Request $r, string $id): Response
    {
        $u = $this->user();
        $approve = $r->input('decision') === 'approve';
        try {
            ChangeControl::decide((int) $id, $u, $approve, $r->input('note'));
        } catch (\DomainException $e) {
            return $this->fail('/admin/changes', $e->getMessage());
        }
        $this->flash('success', $approve ? 'Change approved and applied.' : 'Change rejected.');
        return $this->redirect('/admin/changes');
    }
    public function users(Request $r): Response
    {
        $users = Db::all('SELECT id, role, email, first_name, last_name, status, approval_limit, revoked_privileges, granted_privileges, last_login_at, created_at FROM users ORDER BY role, id');
        return $this->view('admin/users', ['title' => 'Users', 'users' => $users, 'old' => Session::pullOld(), 'temp' => Session::pullTemp()]);
    }

    public function createUser(Request $r): Response
    {
        $admin = $this->user();
        $role = $r->input('role');
        $email = strtolower($r->input('email'));
        $first = mb_substr($r->input('first_name'), 0, 100);
        $last = mb_substr($r->input('last_name'), 0, 100);
        $limit = $r->input('approval_limit') === '' ? null : ProfileService::money($r->post['approval_limit']);
        $repo = new UserRepository();
        $errors = [];
        if (!in_array($role, ['consultant', 'admin', 'finance'], true)) {
            $errors[] = 'Choose a staff role.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        } elseif ($repo->findByEmail($email)) {
            $errors[] = 'A user with that email already exists.';
        }
        if ($first === '' || $last === '') {
            $errors[] = 'Enter the first and last name.';
        }
        if ($limit !== null && $limit < 0) {
            $errors[] = 'The approval limit cannot be negative.';
        }
        if ($errors) {
            Session::old($r->post);
            return $this->fail('/admin/users', $errors);
        }
        $temp = bin2hex(random_bytes(6)) . 'Aa1!';
        $id = $repo->create(['role' => $role, 'email' => $email, 'password_hash' => password_hash($temp, PASSWORD_DEFAULT), 'first_name' => $first, 'last_name' => $last, 'email_verified_at' => date('Y-m-d H:i:s')]);
        Db::exec('UPDATE users SET must_change_password = 1 WHERE id = ?', [$id]);
        if ($limit !== null && in_array($role, ['admin', 'consultant'], true)) {
            Db::exec('UPDATE users SET approval_limit = ? WHERE id = ?', [$limit, $id]);
        }
        AuditLogger::log((int) $admin['id'], 'user.created', 'user', $id, ['role' => $role, 'approval_limit' => $limit]);
        Session::setTemp(['email' => $email, 'password' => $temp]);
        return $this->redirect('/admin/users');
    }

    public function updateUser(Request $r, string $id): Response
    {
        $admin = $this->user();
        $target = Db::one('SELECT * FROM users WHERE id = ?', [(int) $id]) ?? $this->abort(404);
        if ((int) $target['id'] === (int) $admin['id']) {
            return $this->fail('/admin/users', 'You cannot change your own role, status or approval limit.');
        }
        $status = $r->input('status') === 'suspended' ? 'suspended' : 'active';
        $role = $r->input('role');
        if ($target['role'] !== 'applicant' && !in_array($role, ['consultant', 'admin', 'finance'], true)) {
            return $this->fail('/admin/users', 'Choose a valid role.');
        }
        $role = $target['role'] === 'applicant' ? 'applicant' : $role;
        $limit = $r->input('approval_limit') === '' ? null : ProfileService::money($r->post['approval_limit']);
        if (!in_array($role, ['admin', 'consultant'], true)) {
            $limit = null;
        }
        ChangeControl::applyUser($admin, $target, $role, $status, $limit);
        $this->flash('success', 'User updated.');
        return $this->redirect('/admin/users');
    }

    public function savePrivileges(Request $r, string $id): Response
    {
        $admin = $this->user();
        $target = Db::one("SELECT * FROM users WHERE id = ? AND role IN ('consultant', 'finance')", [(int) $id]) ?? $this->abort(404);
        $granted = array_values(array_intersect(array_merge(array_keys(\App\Services\Privileges::catalogue()[$target['role']]), array_keys(\App\Services\Privileges::extras($target['role']))), (array) ($r->post['priv'] ?? [])));
        \App\Services\Privileges::save($admin, $target, $granted);
        $this->flash('success', 'Privileges updated for ' . $target['first_name'] . ' ' . $target['last_name'] . '.');
        return $this->redirect('/admin/users');
    }

    public function audit(Request $r): Response
    {
        $action = (string) ($r->query['action'] ?? '');
        $rows = Db::all(
            'SELECT l.*, u.email FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ' . ($action !== '' ? 'WHERE l.action LIKE ? ' : '') . 'ORDER BY l.id DESC LIMIT 300',
            $action !== '' ? [addcslashes($action, '%_') . '%'] : []
        );
        return $this->view('admin/audit', ['title' => 'Audit log', 'rows' => $rows, 'action' => $action]);
    }

    public function enquiries(Request $r): Response
    {
        return $this->view('admin/enquiries', ['title' => 'Enquiries', 'rows' => Db::all('SELECT * FROM enquiries ORDER BY id DESC LIMIT 200')]);
    }

    public function enquiryStatus(Request $r, string $id): Response
    {
        $status = in_array($r->input('status'), ['new', 'read', 'replied'], true) ? $r->input('status') : 'read';
        Db::exec('UPDATE enquiries SET status = ? WHERE id = ?', [$status, (int) $id]);
        return $this->redirect('/admin/enquiries');
    }

    public function reports(Request $r): Response
    {
        $pipeline = Db::all('SELECT status, COUNT(*) AS n, COALESCE(SUM(amount_requested), 0) AS amount FROM applications WHERE status <> "draft" GROUP BY status');
        $decisions = Db::one('SELECT SUM(decision = "approved") AS approved, SUM(decision = "declined") AS declined FROM approvals');
        $book = Db::one(
            'SELECT COUNT(*) AS loans, COALESCE(SUM(l.principal), 0) AS disbursed,
                    COALESCE(SUM(l.status = "active"), 0) AS active_loans
             FROM loans l'
        );
        $outstanding = Db::value('SELECT COALESCE(SUM(total_due - paid_amount), 0) FROM repayment_schedule s JOIN loans l ON l.id = s.loan_id WHERE l.status = "active"');
        $arrears = Db::one(
            'SELECT COUNT(DISTINCT s.loan_id) AS loans, COALESCE(SUM(s.total_due - s.paid_amount), 0) AS amount
             FROM repayment_schedule s JOIN loans l ON l.id = s.loan_id WHERE l.status = "active" AND s.status <> "paid" AND s.due_date < CURDATE()'
        );
        $consultants = Db::all(
            'SELECT u.first_name, u.last_name, COUNT(a.id) AS total, SUM(a.status IN ("in_review","documents_pending","pending_approval")) AS open_count,
                    AVG(CASE WHEN a.decided_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, a.submitted_at, a.decided_at) END) AS avg_hours
             FROM users u LEFT JOIN applications a ON a.consultant_id = u.id WHERE u.role = "consultant" GROUP BY u.id ORDER BY u.first_name'
        );
        return $this->view('admin/reports', ['title' => 'Reports', 'pipeline' => $pipeline, 'decisions' => $decisions, 'book' => $book, 'outstanding' => $outstanding, 'arrears' => $arrears, 'consultants' => $consultants]);
    }
}
