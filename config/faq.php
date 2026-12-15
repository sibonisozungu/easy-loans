<?php
declare(strict_types=1);

return [
    ['How do I apply for a loan?',
     'Register an account, complete the application for a personal or business loan, and upload your supporting documents. You can save a draft and come back to it later.'],
    ['Which documents do I need?',
     'Personal applicants usually need an ID document, proof of address, bank statements and payslips if employed. Businesses also need registration documents and financial information. See the Our Loans page for the full list.'],
    ['Is my application guaranteed to be approved?',
     'No. Every application goes through a credit and affordability assessment, and a decision is made on the information and documents you provide.'],
    ['What will the loan cost?',
     'The cost of a loan depends on the loan type, amount, term and your assessment. The full cost and repayment schedule are shown in your loan offer, and you only accept if you are happy with it.'],
    ['Can I track my application?',
     'Yes. Sign in to your applicant portal to see the progress of your application, respond to document requests and message your consultant.'],
    ['How is an approved loan paid out?',
     'Approved loans are paid by bank transfer to the bank account you supply and we verify.'],
    ['How do you protect my personal information?',
     'We handle personal information in line with our Privacy Policy and the Protection of Personal Information Act (POPIA). Documents you upload are stored privately and are only available to authorised staff.'],
    ['How do I contact you?',
     'Use the enquiry form on the Contact Us page' . (company('email') ? ', email ' . company('email') : '') . (company('phone') ? ' or call ' . company('phone') : '') . '.'],
];
