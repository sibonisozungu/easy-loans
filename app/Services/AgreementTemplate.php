<?php
declare(strict_types=1);

namespace App\Services;

/** Builds the loan agreement text that is stored, unchanged, when the applicant signs. */
final class AgreementTemplate
{
    public static function render(array $app, array $offer, array $user): string
    {
        $profile = ProfileService::get((int) $user['id']);
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $company = $e(company('name'));
        $name = $e(trim($user['first_name'] . ' ' . $user['last_name']));
        $address = $e(trim(implode(', ', array_filter([$profile['address_line1'] ?? '', $profile['city'] ?? '', $profile['province'] ?? '', $profile['postal_code'] ?? '']))));
        $rows = [
            'Loan amount (capital paid to you)' => money($offer['amount']),
            ($offer['initiation_fee_mode'] === 'separate' ? 'Initiation fee (charged on top of the loan, spread over the instalments)' : 'Initiation fee (added to the balance)') => money($offer['initiation_fee']),
            'Interest rate' => rate_label($offer['interest_rate'], $offer['interest_period']),
            'Monthly service fee' => money($offer['monthly_service_fee']),
            'Number of monthly instalments' => (string) $offer['term_months'],
            'Monthly instalment (including service fee)' => money($offer['installment']),
            'Total amount repayable' => money($offer['total_repayable']),
        ];
        $html = "<h2>Loan Agreement</h2>\n<p><strong>Application:</strong> {$e($app['reference'])}</p>\n";
        $html .= "<h3>1. The parties</h3>\n<p>{$company} (the &ldquo;Lender&rdquo;) and {$name}, residing at {$address} (the &ldquo;Borrower&rdquo;).</p>\n";
        $html .= "<h3>2. The loan</h3>\n<table class=\"table\"><tbody>\n";
        foreach ($rows as $label => $value) {
            $html .= '<tr><th>' . $e($label) . '</th><td>' . $e($value) . "</td></tr>\n";
        }
        $html .= "</tbody></table>\n";
        $html .= "<h3>3. Repayment</h3>\n<p>The Borrower will repay the loan in {$e($offer['term_months'])} monthly instalments of {$e(money($offer['installment']))}. The first instalment falls due one month after the loan is paid out, and the repayment schedule is available in the Borrower&rsquo;s portal. Payments are made by electronic transfer using the reference supplied by the Lender.</p>\n";
        $html .= "<h3>4. Payment of the loan</h3>\n<p>The Lender will pay the loan amount to the bank account the Borrower provided and the Lender verified.</p>\n";
        $html .= "<h3>5. Early settlement</h3>\n<p>The Borrower may settle the loan early at any time by requesting a settlement figure in the portal.</p>\n";
        $html .= "<h3>6. Late or missed payments</h3>\n<p>If an instalment is not paid when due, the Lender may contact the Borrower and may take the steps the law allows to recover the amount owing.</p>\n";
        $html .= "<h3>7. Personal information</h3>\n<p>The Borrower agrees that the Lender may process personal information to administer this loan, as described in the Privacy Policy.</p>\n";
        $html .= "<h3>8. Electronic signature</h3>\n<p>The Borrower signs this agreement electronically by typing their full name and confirming acceptance. The date, time and network address of acceptance are recorded.</p>\n";
        return $html;
    }
}
