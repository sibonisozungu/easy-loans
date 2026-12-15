<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\EnquiryRepository;

/** Validates, stores and emails a website enquiry. Used by the contact form and the public API. */
final class EnquiryService
{
    public const SUBJECTS = ['General enquiry', 'Personal loans', 'Business loans', 'Existing application', 'Other'];
    public const MAX_PER_HOUR = 5;

    /** @return array{errors: string[], id: ?int, limited: bool} */
    public static function submit(array $in, string $ip, string $userAgent): array
    {
        $d = [
            'name' => trim((string) ($in['name'] ?? '')), 'email' => trim((string) ($in['email'] ?? '')), 'phone' => trim((string) ($in['phone'] ?? '')),
            'subject' => trim((string) ($in['subject'] ?? '')), 'message' => trim((string) ($in['message'] ?? '')),
        ];
        $repo = new EnquiryRepository();
        if ($repo->countRecentByIp($ip) >= self::MAX_PER_HOUR) {
            return ['errors' => ['You have sent several enquiries recently. Please try again later or call us.'], 'id' => null, 'limited' => true];
        }
        $errors = [];
        if ($d['name'] === '' || mb_strlen($d['name']) > 100) {
            $errors[] = 'Enter your name.';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 190) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($d['phone'] !== '' && !preg_match('/^[0-9+()\s-]{7,30}$/', $d['phone'])) {
            $errors[] = 'Enter a valid phone number or leave it blank.';
        }
        if (!in_array($d['subject'], self::SUBJECTS, true)) {
            $errors[] = 'Choose a subject.';
        }
        $len = mb_strlen($d['message']);
        if ($len < 10 || $len > 2000) {
            $errors[] = 'Your message must be between 10 and 2000 characters.';
        }
        if ($errors) {
            return ['errors' => $errors, 'id' => null, 'limited' => false];
        }
        $id = $repo->create($d, $ip, mb_substr($userAgent, 0, 255));
        AuditLogger::log(null, 'enquiry.received', 'enquiry', $id);
        if (company('email')) {
            Mailer::sendTemplate((string) company('email'), '[Website enquiry #' . $id . '] ' . $d['subject'], [
                'heading' => 'New website enquiry',
                'paragraphs' => ['Reply to this email to answer ' . $d['name'] . ' directly.'],
                'facts' => ['Name' => $d['name'], 'Email' => $d['email'], 'Phone' => $d['phone'] ?: 'Not given', 'Subject' => $d['subject'], 'Message' => $d['message']],
                'preheader' => $d['subject'] . ' from ' . $d['name'],
            ], $d['email']);
        }
        return ['errors' => [], 'id' => $id, 'limited' => false];
    }
}
