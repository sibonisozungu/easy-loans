<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\Applicant\ApplicationController;
use App\Controllers\Applicant\LoanController;
use App\Controllers\Applicant\ProfileController;
use App\Controllers\AuthController;
use App\Controllers\BrandController;
use App\Controllers\CalculatorController;
use App\Controllers\ContactController;
use App\Controllers\DocumentController;
use App\Controllers\NotificationController;
use App\Controllers\PortalController;
use App\Controllers\RecoveryController;
use App\Controllers\SeoController;
use App\Controllers\Staff\AdminController;
use App\Controllers\Staff\ConsultantController;
use App\Controllers\Staff\FinanceController;
use App\Controllers\Staff\RequestController;
use App\Controllers\Staff\WorkspaceController;
use App\Controllers\WebsiteController;

/** @var App\Core\Router $router */

// Public website
$router->get('/', [WebsiteController::class, 'home']);
$router->get('/about', [WebsiteController::class, 'about']);
$router->get('/loans', [WebsiteController::class, 'loans']);
$router->get('/calculator', [CalculatorController::class, 'show']);
$router->get('/how-it-works', [WebsiteController::class, 'howItWorks']);
$router->get('/faq', [WebsiteController::class, 'faq']);
$router->get('/privacy', [WebsiteController::class, 'privacy']);
$router->get('/terms', [WebsiteController::class, 'terms']);
$router->get('/disclaimer', [WebsiteController::class, 'disclaimer']);
$router->get('/apply', [WebsiteController::class, 'apply']);
$router->get('/contact', [ContactController::class, 'show']);
$router->post('/contact', [ContactController::class, 'submit']);
$router->get('/brand/{file}', [BrandController::class, 'file']);
$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$router->get('/robots.txt', [SeoController::class, 'robots']);

// Authentication
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/auth/google', [AuthController::class, 'googleRedirect'], ['guest']);
$router->get('/auth/google/callback', [AuthController::class, 'googleCallback'], ['guest']);

// Password recovery and email verification
$router->get('/forgot-password', [RecoveryController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [RecoveryController::class, 'forgot'], ['guest']);
$router->get('/reset-password/{token}', [RecoveryController::class, 'showReset'], ['guest']);
$router->post('/reset-password/{token}', [RecoveryController::class, 'reset'], ['guest']);
$router->get('/verify-email/{token}', [RecoveryController::class, 'verify']);
$router->post('/account/resend-verification', [RecoveryController::class, 'resendVerification'], ['auth']);

// Signed-in, any role
$router->get('/portal', [PortalController::class, 'index'], ['auth']);
$router->get('/documents/{id}', [DocumentController::class, 'download'], ['auth']);
$router->get('/agreements/{id}/pdf', [DocumentController::class, 'agreementPdf'], ['auth']);
$router->get('/bank-proofs/{id}', [DocumentController::class, 'bankProof'], ['auth']);
$router->get('/notifications', [NotificationController::class, 'index'], ['auth']);
$router->get('/notifications/{id}/open', [NotificationController::class, 'open'], ['auth']);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll'], ['auth']);
$router->get('/account/password', [AccountController::class, 'password'], ['auth']);
$router->post('/account/password', [AccountController::class, 'savePassword'], ['auth']);

// Applicant portal
$a = ['auth', 'role:applicant'];
$router->get('/applicant', [ApplicationController::class, 'dashboard'], $a);
$router->get('/applicant/profile', [ProfileController::class, 'show'], $a);
$router->post('/applicant/profile', [ProfileController::class, 'save'], $a);
$router->get('/applicant/business', [ProfileController::class, 'business'], $a);
$router->post('/applicant/business', [ProfileController::class, 'saveBusiness'], $a);
$router->get('/applicant/applications/new', [ApplicationController::class, 'create'], $a);
$router->post('/applicant/applications', [ApplicationController::class, 'store'], $a);
$router->get('/applicant/applications/{id}', [ApplicationController::class, 'show'], $a);
$router->post('/applicant/applications/{id}/update', [ApplicationController::class, 'update'], $a);
$router->post('/applicant/applications/{id}/submit', [ApplicationController::class, 'submit'], $a);
$router->post('/applicant/applications/{id}/withdraw', [ApplicationController::class, 'withdraw'], $a);
$router->post('/applicant/applications/{id}/documents', [ApplicationController::class, 'upload'], $a);
$router->post('/applicant/applications/{id}/documents/{docId}/delete', [ApplicationController::class, 'deleteDocument'], $a);
$router->post('/applicant/applications/{id}/messages', [ApplicationController::class, 'message'], $a);
$router->post('/applicant/applications/{id}/offer/accept', [ApplicationController::class, 'acceptOffer'], $a);
$router->post('/applicant/applications/{id}/offer/decline', [ApplicationController::class, 'declineOffer'], $a);
$router->get('/applicant/applications/{id}/agreement', [ApplicationController::class, 'agreement'], $a);
$router->get('/applicant/loans/{id}', [LoanController::class, 'show'], $a);
$router->post('/applicant/loans/{id}/settlement', [LoanController::class, 'requestSettlement'], $a);

// Consultant portal
$c = ['auth', 'role:consultant'];
$router->get('/consultant', [ConsultantController::class, 'dashboard'], $c);
$router->get('/consultant/reports', [ConsultantController::class, 'reports'], $c);
$router->get('/consultant/applications/{id}', [WorkspaceController::class, 'show'], $c);

// Administrator portal
$m = ['auth', 'role:admin'];
$router->get('/admin', [AdminController::class, 'dashboard'], $m);
$router->get('/admin/applications', [AdminController::class, 'applications'], $m);
$router->get('/admin/applications/{id}', [WorkspaceController::class, 'show'], $m);
$router->post('/admin/applications/{id}/allocate', [AdminController::class, 'allocate'], $m);
$router->get('/admin/products', [AdminController::class, 'products'], $m);
$router->post('/admin/products/{id}', [AdminController::class, 'saveProduct'], $m);
$router->get('/admin/branding', [AdminController::class, 'branding'], $m);
$router->post('/admin/branding', [AdminController::class, 'saveBranding'], $m);
$router->get('/admin/users', [AdminController::class, 'users'], $m);
$router->post('/admin/users', [AdminController::class, 'createUser'], $m);
$router->post('/admin/users/{id}', [AdminController::class, 'updateUser'], $m);
$router->post('/admin/users/{id}/privileges', [AdminController::class, 'savePrivileges'], $m);
$router->get('/admin/changes', [AdminController::class, 'changes'], $m);
$router->post('/admin/changes/{id}', [AdminController::class, 'decideChange'], $m);
$router->get('/admin/audit', [AdminController::class, 'audit'], $m);
$router->get('/admin/reports', [AdminController::class, 'reports'], $m);
$router->get('/admin/enquiries', [AdminController::class, 'enquiries'], $m);
$router->post('/admin/enquiries/{id}', [AdminController::class, 'enquiryStatus'], $m);

// Actions shared by consultants (their own applications) and administrators
$s = ['auth', 'role:consultant,admin'];
$router->post('/staff/applications/{id}/documents/{docId}/verify', [WorkspaceController::class, 'verifyDocument'], array_merge($s, ['priv:assess']));
$router->post('/staff/applications/{id}/documents/{docId}/reject', [WorkspaceController::class, 'rejectDocument'], array_merge($s, ['priv:assess']));
$router->post('/staff/applications/{id}/request-documents', [WorkspaceController::class, 'requestDocuments'], array_merge($s, ['priv:assess']));
$router->post('/staff/applications/{id}/assessment', [WorkspaceController::class, 'assess'], array_merge($s, ['priv:assess']));
$router->post('/staff/applications/{id}/notes', [WorkspaceController::class, 'note'], $s);
$router->post('/staff/applications/{id}/messages', [WorkspaceController::class, 'message'], $s);
$router->post('/staff/applications/{id}/recommend', [WorkspaceController::class, 'recommend'], array_merge($s, ['priv:assess']));
$router->post('/staff/applications/{id}/approve', [WorkspaceController::class, 'approve'], array_merge($s, ['priv:decide']));
$router->post('/staff/applications/{id}/decline', [WorkspaceController::class, 'decline'], array_merge($s, ['priv:decide']));
$router->post('/staff/applications/{id}/return', [WorkspaceController::class, 'returnToReview'], $s);

// Consultants and finance send change requests to an administrator
$rq = ['auth', 'role:consultant,finance'];
$router->get('/staff/requests', [RequestController::class, 'index'], $rq);
$router->post('/staff/requests/product/{id}', [RequestController::class, 'product'], $rq);
$router->post('/staff/requests/limit', [RequestController::class, 'limit'], $rq);
$router->post('/staff/requests/other', [RequestController::class, 'other'], $rq);

// Finance portal
// Finance officers, consultants granted finance duties, and administrators
$f = ['auth', 'role:finance,consultant,admin', 'priv:finance'];
$router->get('/finance', [FinanceController::class, 'dashboard'], $f);
$router->get('/finance/applications/{id}', [FinanceController::class, 'application'], $f);
$router->post('/finance/applications/{id}/verify-banking', [FinanceController::class, 'verifyBanking'], array_merge($f, ['priv:banking']));
$router->post('/finance/applications/{id}/disburse', [FinanceController::class, 'record'], array_merge($f, ['priv:disburse']));
$router->post('/finance/applications/{id}/check', [FinanceController::class, 'check'], array_merge($f, ['priv:disburse']));
$router->get('/finance/loans', [FinanceController::class, 'loans'], $f);
$router->get('/finance/loans/{id}', [FinanceController::class, 'loan'], $f);
$router->post('/finance/loans/{id}/repayments', [FinanceController::class, 'recordRepayment'], array_merge($f, ['priv:repayments']));
$router->post('/finance/repayments/{id}/reconcile', [FinanceController::class, 'reconcile'], array_merge($f, ['priv:repayments']));
$router->post('/finance/settlements/{id}/provide', [FinanceController::class, 'provideSettlement'], array_merge($f, ['priv:settlements']));