<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Services\ApplicationService;
use App\Services\EnquiryService;

/** Public, unauthenticated endpoints. They only expose information approved for the public website: no rates, fees or limits. */
final class PublicApiController
{
    public function health(Request $r): Response
    {
        $v = is_file(BASE_PATH . '/VERSION') ? trim((string) file_get_contents(BASE_PATH . '/VERSION')) : null;
        return Response::json(['status' => 'ok', 'service' => 'easyloans', 'version' => $v ? substr($v, 0, 12) : null]);
    }

    public function products(Request $r): Response
    {
        $out = [];
        foreach (Db::all('SELECT * FROM loan_products ORDER BY id') as $p) {
            $out[] = ['slug' => $p['slug'], 'name' => $p['name'], 'category' => $p['category'], 'description' => $p['description'], 'open_for_applications' => ApplicationService::productAvailable($p)];
        }
        return Response::json(['data' => $out]);
    }

    public function enquiry(Request $r): Response
    {
        if (!str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
            return Response::json(['error' => ['code' => 'unsupported_media_type', 'message' => 'Send the enquiry as application/json.']], 415);
        }
        $body = $r->jsonBody();
        if (trim((string) ($body['website'] ?? '')) !== '') {
            return Response::json(['data' => ['received' => true]], 201); // honeypot: pretend success
        }
        $result = EnquiryService::submit($body, $r->ip, $r->userAgent);
        if ($result['limited']) {
            return Response::json(['error' => ['code' => 'rate_limited', 'message' => $result['errors'][0]]], 429);
        }
        if ($result['errors']) {
            return Response::json(['error' => ['code' => 'validation_failed', 'message' => 'The enquiry is not valid.', 'details' => $result['errors']]], 422);
        }
        return Response::json(['data' => ['received' => true, 'reference' => $result['id']]], 201);
    }
}
