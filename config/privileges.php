<?php
declare(strict_types=1);

/**
 * Privileges an administrator can switch on or off per staff member.
 * Role privileges: everyone with the role has them unless switched off.
 * '_extra': off by default, an administrator can grant them. Administrators always have every privilege.
 */
return [
    'consultant' => [
        'assess' => ['Assess applications', 'Verify documents, request documents, add notes and messages, and record assessments and recommendations.'],
        'decide' => ['Approve or decline loans', 'Approve or decline applications within the approval limit.'],
    ],
    'finance' => [
        'banking' => ['Verify banking details', 'Confirm the applicant bank account before paying out.'],
        'disburse' => ['Disburse loans', 'Record and verify loan payouts.'],
        'repayments' => ['Capture repayments', 'Record and reconcile instalment payments.'],
        'settlements' => ['Provide settlement figures', 'Answer early settlement requests.'],
    ],
    '_extra' => [
        'consultant' => [
            'finance' => ['Finance duties', 'Use the finance portal: verify banking, pay out loans, capture repayments and give settlement figures. Not ideal: the same person then handles a loan from assessment to payout. Payouts and repayments still need a second person (another finance user or an administrator) to verify them.'],
        ],
    ],
];
