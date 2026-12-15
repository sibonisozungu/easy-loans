<?php
declare(strict_types=1);

/**
 * Public loan product information. No interest rates, fees, limits, approval promises
 * or payout times appear here: those are shown in an individual loan offer after assessment.
 */
$personalDocs = [
    'Valid South African ID document',
    'Proof of residential address',
    'Recent bank statements',
    'Recent payslips (if you are employed)',
];

return [
    [
        'slug' => 'personal',
        'name' => 'Personal Loans',
        'icon' => 'user',
        'summary' => 'Finance for personal needs.',
        'description' => 'A personal loan can help you cover planned personal expenses and manage your budget with a repayment schedule you agree to up front.',
        'documents' => $personalDocs,
    ],
    [
        'slug' => 'emergency',
        'name' => 'Emergency Loans',
        'icon' => 'alert',
        'summary' => 'Finance for unexpected expenses.',
        'description' => 'When an unexpected expense comes up, apply online and upload your documents from your phone or computer.',
        'documents' => $personalDocs,
    ],
    [
        'slug' => 'business',
        'name' => 'Business Loans',
        'icon' => 'briefcase',
        'summary' => 'Finance for business needs.',
        'description' => 'Business finance to support working capital, equipment or growth. Business applications are assessed on the business and its owners.',
        'documents' => [
            'Valid South African ID documents of the owners or directors',
            'Business registration documents',
            'Proof of the business address',
            'Business bank statements',
            'Financial statements or management accounts',
        ],
    ],
    [
        'slug' => 'terms',
        'name' => 'Short-Term and Long-Term Loans',
        'icon' => 'calendar',
        'summary' => 'Choose a repayment period that fits your budget.',
        'description' => 'Both personal and business loans can be structured over a shorter or a longer period. The available terms and your repayment schedule are set out in your loan offer.',
        'documents' => [
            'The documents required for the loan type you apply for',
        ],
    ],
];
