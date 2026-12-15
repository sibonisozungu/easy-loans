<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;

/** Public corporate website pages. All are indexable. */
final class WebsiteController
{
    public function home(Request $r): Response
    {
        $faqs = array_slice(config_file('faq'), 0, 5);
        return $this->page('website/home', [
            'title' => 'Personal and Business Loans | ' . company('name'),
            'description' => 'OLUDNAM INVESTMENT HOLDINGS offers personal and business finance solutions. Register, apply online, upload your documents and track your application.',
            'path' => '/',
            'jsonld' => ['@context' => 'https://schema.org', '@graph' => [seo_organization(), $this->websiteSchema(), $this->faqSchema($faqs)]],
        ], ['loans' => config_file('loans'), 'faqs' => $faqs]);
    }

    public function about(Request $r): Response
    {
        return $this->page('website/about', [
            'title' => 'About Us | ' . company('name'),
            'description' => 'Learn about OLUDNAM INVESTMENT HOLDINGS: who we are, our vision and mission, and the values behind our finance solutions.',
            'path' => '/about',
        ]);
    }

    public function loans(Request $r): Response
    {
        return $this->page('website/loans', [
            'title' => 'Our Loans | ' . company('name'),
            'description' => 'Personal, emergency, business, short-term and long-term loans from OLUDNAM INVESTMENT HOLDINGS, with the documents you need to apply.',
            'path' => '/loans',
        ], ['loans' => config_file('loans')]);
    }

    public function howItWorks(Request $r): Response
    {
        return $this->page('website/how-it-works', [
            'title' => 'How It Works | ' . company('name'),
            'description' => 'Register, apply, upload your documents, and receive a decision and offer. See how applying with OLUDNAM INVESTMENT HOLDINGS works.',
            'path' => '/how-it-works',
        ]);
    }

    public function faq(Request $r): Response
    {
        $faqs = config_file('faq');
        return $this->page('website/faq', [
            'title' => 'Frequently Asked Questions | ' . company('name'),
            'description' => 'Answers to common questions about applying for a personal or business loan with OLUDNAM INVESTMENT HOLDINGS.',
            'path' => '/faq',
            'jsonld' => ['@context' => 'https://schema.org', '@graph' => [$this->faqSchema($faqs)]],
        ], ['faqs' => $faqs]);
    }

    public function privacy(Request $r): Response
    {
        return $this->page('website/privacy', [
            'title' => 'Privacy Policy | ' . company('name'),
            'description' => 'How OLUDNAM INVESTMENT HOLDINGS collects, uses and protects your personal information in line with POPIA.',
            'path' => '/privacy',
        ]);
    }

    public function terms(Request $r): Response
    {
        return $this->page('website/terms', [
            'title' => 'Terms and Conditions | ' . company('name'),
            'description' => 'Terms and conditions for using the OLUDNAM INVESTMENT HOLDINGS website and online application portal.',
            'path' => '/terms',
        ]);
    }

    public function disclaimer(Request $r): Response
    {
        return $this->page('website/disclaimer', [
            'title' => 'Disclaimer and Credit Disclosures | ' . company('name'),
            'description' => 'Website disclaimer and credit disclosures for OLUDNAM INVESTMENT HOLDINGS.',
            'path' => '/disclaimer',
        ]);
    }

    /** Application portal entry point: sends each visitor to the right place. */
    public function apply(Request $r): Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            Session::flash('info', 'Create an account or sign in to start your application.');
            return Response::redirect('/register');
        }
        return Response::redirect('/portal');
    }

    private function page(string $view, array $seo, array $data = []): Response
    {
        return Response::html(View::render($view, ['seo' => $seo, 'title' => $seo['title'], 'darkTop' => true] + $data))->indexable();
    }

    private function websiteSchema(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => seo_url('#website'),
            'url' => seo_url(),
            'name' => company('name'),
            'publisher' => ['@id' => seo_url('#organization')],
            'creator' => ['@type' => 'Organization', 'name' => company('developer_name'), 'url' => company('developer_url')],
        ];
    }

    private function faqSchema(array $faqs): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn(array $f): array => [
                '@type' => 'Question',
                'name' => $f[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
            ], $faqs),
        ];
    }
}
