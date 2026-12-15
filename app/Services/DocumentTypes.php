<?php
declare(strict_types=1);

namespace App\Services;

final class DocumentTypes
{
    public const LABELS = [
        'id_document' => 'ID document',
        'proof_of_address' => 'Proof of address',
        'bank_statement' => 'Bank statements',
        'payslip' => 'Payslip',
        'business_registration' => 'Business registration documents',
        'financial_statements' => 'Financial statements',
        'business_bank_statement' => 'Business bank statements',
        'other' => 'Other supporting document',
        'proof_of_payment' => 'Proof of payment',
    ];

    /** Types an applicant may upload (proof of payment is finance only). */
    public static function applicantTypes(string $category): array
    {
        $types = $category === 'business'
            ? ['id_document', 'proof_of_address', 'business_registration', 'financial_statements', 'business_bank_statement', 'bank_statement', 'other']
            : ['id_document', 'proof_of_address', 'bank_statement', 'payslip', 'other'];
        return $types;
    }

    /** @return string[] */
    public static function required(string $category, ?string $employmentStatus): array
    {
        if ($category === 'business') {
            return ['id_document', 'proof_of_address', 'business_registration', 'financial_statements', 'business_bank_statement'];
        }
        $req = ['id_document', 'proof_of_address', 'bank_statement'];
        if ($employmentStatus === 'employed') {
            $req[] = 'payslip';
        }
        return $req;
    }

    public static function label(string $type): string
    {
        return self::LABELS[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }
}
