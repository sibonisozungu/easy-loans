<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\ApplicationService;
use App\Services\LoanCalculator;
use App\Services\ProfileService;

/**
 * Public loan calculator. It only uses products an administrator has switched on and fully configured, so the
 * figures shown are the ones the company has approved. Results are an illustration, not an offer.
 */
final class CalculatorController
{
    public function show(Request $r): Response
    {
        $products = array_values(array_filter(Db::all('SELECT * FROM loan_products ORDER BY id'), fn($p) => ApplicationService::productAvailable($p)));
        $errors = [];
        $result = null;
        $selected = null;
        $amount = null;
        $term = null;

        if ($products) {
            $slug = (string) ($r->query['product'] ?? '');
            foreach ($products as $p) {
                if ($p['slug'] === $slug) {
                    $selected = $p;
                }
            }
            $selected ??= $products[0];
            $amount = isset($r->query['amount']) ? ProfileService::money($r->query['amount']) : (float) $selected['min_amount'];
            $term = isset($r->query['term']) ? (int) $r->query['term'] : (int) $selected['min_term_months'];
            if ($amount === null) {
                $errors[] = 'Enter the amount you want to borrow.';
            } else {
                $errors = array_merge($errors, ApplicationService::termProblems($selected, $amount, $term));
            }
            if (!$errors) {
                $result = LoanCalculator::quoteFrom($selected, $amount, $term);
            }
        }

        return Response::html(View::render('website/calculator', [
            'seo' => [
                'title' => 'Loan Calculator | ' . company('name'),
                'description' => 'Estimate the monthly instalment and total cost of a personal or business loan from OLUDNAM INVESTMENT HOLDINGS.',
                'path' => '/calculator',
            ],
            'title' => 'Loan Calculator',
            'darkTop' => true,
            'products' => $products, 'selected' => $selected, 'amount' => $amount, 'term' => $term, 'errors' => $errors, 'result' => $result,
        ]))->indexable();
    }
}
