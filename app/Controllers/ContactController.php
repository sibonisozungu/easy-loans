<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\Captcha;
use App\Services\EnquiryService;

final class ContactController
{
    private const MIN_SECONDS = 3;

    public function show(Request $r): Response
    {
        $_SESSION['_contact_started'] = time();
        return Response::html(View::render('website/contact', [
            'seo' => [
                'title' => 'Contact Us | ' . company('name'),
                'description' => 'Contact OLUDNAM INVESTMENT HOLDINGS by email, telephone or the enquiry form.',
                'path' => '/contact',
                'jsonld' => ['@context' => 'https://schema.org', '@graph' => [seo_organization()]],
            ],
            'title' => 'Contact Us',
            'darkTop' => true,
            'old' => Session::pullOld(),
            'subjects' => EnquiryService::SUBJECTS,
        ]))->indexable();
    }

    public function submit(Request $r): Response
    {
        $old = [
            'name' => $r->input('name'), 'email' => $r->input('email'), 'phone' => $r->input('phone'),
            'subject' => $r->input('subject'), 'message' => $r->input('message'),
        ];

        // Bots fill the hidden field or submit instantly. Pretend success so they learn nothing.
        $started = (int) ($_SESSION['_contact_started'] ?? 0);
        if ($r->input('website') !== '' || $started === 0 || time() - $started < self::MIN_SECONDS) {
            AuditLogger::log(null, 'enquiry.blocked_bot');
            return $this->thanks();
        }
        if (!Captcha::verify($r->ip)) {
            return $this->fail('Please confirm that you are not a robot.', $old);
        }
        $result = EnquiryService::submit($old, $r->ip, $r->userAgent);
        if ($result['errors']) {
            return $this->fail(implode(' ', $result['errors']), $old);
        }
        unset($_SESSION['_contact_started']);
        return $this->thanks();
    }
    private function thanks(): Response
    {
        Session::flash('success', 'Thank you. We have received your enquiry and will get back to you.');
        return Response::redirect('/contact');
    }

    private function fail(string $message, array $old): Response
    {
        Session::flash('danger', $message);
        Session::old($old);
        return Response::redirect('/contact');
    }
}
