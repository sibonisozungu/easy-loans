<?php
declare(strict_types=1);

/**
 * Company facts shown on the website. Anything the company has not verified stays null,
 * and the website only renders it once a value is set. Do not invent values here.
 */
return [
    'name' => 'OLUDNAM INVESTMENT HOLDINGS',
    'short_name' => 'OLUDNAM',
    'tagline' => 'Driven by Growth. Defined by Success.',
    'email' => 'investment@oludnam.co.za',
    'phone' => '+27 63 507 0115',
    'phone_e164' => '+27635070115',
    'website' => 'www.oludnam.co.za',
    'address' => '6 Liandri Close, Blue Downs, Western Cape, 7100, South Africa',
    'address_parts' => ['street' => '6 Liandri Close', 'locality' => 'Blue Downs', 'region' => 'Western Cape', 'postal_code' => '7100', 'country' => 'ZA'],
    'ncr_number' => null,     // NCR credit provider registration number: set only once verified.
    'whatsapp' => '27635070115', // WhatsApp number, international format without +. Set to null to hide the button.
    'legal_updated' => '2026-01-01', // Date shown on the Privacy Policy and Terms.
    // Website and portal developer, credited in the site and portal footers.
    'developer_name' => 'NkazTech',
    'developer_url' => 'https://www.nkaztech.com',
];
