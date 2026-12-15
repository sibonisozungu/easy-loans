<?php
declare(strict_types=1);
/**
 * Company facts shown on the website. Anything the company has not verified stays null,
 * and the website only renders it once a value is set. Do not invent values here.
 */
return [
    'name' => 'Easy Loans',
    'short_name' => 'Easy Loans',
    'tagline' => 'Loans made simple.',
    'email' => null,
    'phone' => null,
    'website' => null,
    'address' => null,
    'ncr_number' => null,     // NCR credit provider registration number: set only once verified.
    'whatsapp' => null,       // WhatsApp number, international format without +. Null hides the button.
    'legal_updated' => '2026-01-01', // Date shown on the Privacy Policy and Terms.
    // Website and portal developer, credited in the site and portal footers.
    'developer_name' => 'NkazTech',
    'developer_url' => 'https://www.nkaztech.com',
];
