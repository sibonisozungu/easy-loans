<?php
declare(strict_types=1);

use App\Controllers\Api\ApplicantApiController;
use App\Controllers\Api\PublicApiController;

/** @var App\Core\Router $router */

// Base path /api/v1. Errors use {"error": {"code", "message"}}; successes use {"data": ...}.

// Public: only information approved for the public website.
$router->get('/api/v1/public/health', [PublicApiController::class, 'health']);
$router->get('/api/v1/public/products', [PublicApiController::class, 'products']);
// No cookie is used, so there is no CSRF token. Protection is JSON-only input, a honeypot and a per-IP rate limit.
$router->post('/api/v1/public/enquiries', [PublicApiController::class, 'enquiry'], [], false);

// Signed-in applicant (session cookie), read-only.
$ap = ['api:applicant'];
$router->get('/api/v1/applicant/profile', [ApplicantApiController::class, 'profile'], $ap);
$router->get('/api/v1/applicant/applications', [ApplicantApiController::class, 'applications'], $ap);
$router->get('/api/v1/applicant/applications/{id}', [ApplicantApiController::class, 'application'], $ap);
$router->get('/api/v1/applicant/loans/{id}', [ApplicantApiController::class, 'loan'], $ap);
