<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\ChangeControl;
use App\Services\ProfileService;
use App\Validators\ProductValidator;

/** Consultants and finance officers cannot change settings themselves. They send requests to an administrator here. */
final class RequestController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        return $this->view('staff/requests', [
            'title' => 'Change requests', 'user' => $u,
            'products' => Db::all('SELECT * FROM loan_products ORDER BY id'),
            'mine' => Db::all('SELECT c.*, d.first_name AS d_first, d.last_name AS d_last FROM pending_changes c LEFT JOIN users d ON d.id = c.decided_by WHERE c.proposed_by = ? ORDER BY c.id DESC LIMIT 50', [$u['id']]),
        ]);
    }

    public function product(Request $r, string $id): Response
    {
        $u = $this->user();
        $p = Db::one('SELECT * FROM loan_products WHERE id = ?', [(int) $id]) ?? $this->abort(404);
        $v = ProductValidator::fromInput($r->post);
        if ($v['errors']) {
            return $this->fail('/staff/requests', $v['errors']);
        }
        try {
            ChangeControl::requestProduct($u, $p, $v['values'], $r->input('reason'));
        } catch (\DomainException $e) {
            return $this->fail('/staff/requests', $e->getMessage());
        }
        $this->flash('success', 'Your request to change ' . $p['name'] . ' has been sent to the administrators. Nothing changes until one of them approves it.');
        return $this->redirect('/staff/requests');
    }

    public function limit(Request $r): Response
    {
        $u = $this->user();
        $raw = $r->input('approval_limit');
        $limit = $raw === '' ? null : ProfileService::money($raw);
        if ($raw !== '' && ($limit === null || $limit < 0)) {
            return $this->fail('/staff/requests', 'Enter the approval limit you need in rand, or leave it blank to ask for none.');
        }
        try {
            ChangeControl::requestLimit($u, $limit, $r->input('reason'));
        } catch (\DomainException $e) {
            return $this->fail('/staff/requests', $e->getMessage());
        }
        $this->flash('success', 'Your request has been sent to the administrators.');
        return $this->redirect('/staff/requests');
    }

    public function other(Request $r): Response
    {
        $u = $this->user();
        try {
            ChangeControl::requestOther($u, $r->input('request'));
        } catch (\DomainException $e) {
            return $this->fail('/staff/requests', $e->getMessage());
        }
        $this->flash('success', 'Your request has been sent to the administrators.');
        return $this->redirect('/staff/requests');
    }
}
