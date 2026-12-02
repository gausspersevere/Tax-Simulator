<?php

// Tax and penalty rules live here as plain PHP arrays.
//
// IMPORTANT:
// - Do not add rates, brackets, deadlines, penalty percentages, or form
//   requirements from memory.
// - Verify each rule from an official BIR source before adding it.
// - Every rule group includes source_url, effective_from, and verified_on.
//
// M1 uses income tax filing deadlines only. It does not use tax rates,
// brackets, or penalties yet.

return [
    'meta' => [
        'tax_year' => 2026,
        'verified_on' => '2026-12-02',
        'sources' => [
            [
                'label' => 'BIR National Internal Revenue Code (Sections 51(C)(1) and 74)',
                'url' => 'https://www.bir.gov.ph/tax-code',
            ],
            [
                'label' => 'BIR 2026 Tax Reminder / Interactive Tax Calendar',
                'url' => 'https://www.bir.gov.ph/Tax-Reminder',
            ],
            [
                'label' => 'BIR eFPS help: BIR Form 1701 instructions',
                'url' => 'https://efps.bir.gov.ph/efps-war/EFPSWeb_war/help/help1701_v2.html',
            ],
            [
                'label' => 'BIR eFPS help: BIR Form 1700 instructions',
                'url' => 'https://efps.bir.gov.ph/efps-war/EFPSWeb_war/help/help1700_v2.html',
            ],
            [
                'label' => 'BIR Citizen\'s Charter (2026 Edition)',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/BIR%20Citizen%27s%20Charter%20(2026%20Edition)%20final.pdf',
            ],
            [
                'label' => 'BIR Checklist of Documentary Requirements (July 2025)',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/CDR%20-%202025%20(1).pdf',
            ],
            [
                'label' => 'BIR Form 1901 (October 2025 ENCS)',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/1901%20October%202025%20ENCS%20Final.pdf',
            ],
            [
                'label' => 'BIR Form 1902 (October 2025 ENCS)',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/1902%20October%202025%20(ENCS)%20Final.pdf',
            ],
        ],
        'notes' => 'M1 uses the verified income-tax and percentage-tax deadlines. M2 adds the verified TIN registration requirements for employees and self-employed individuals. The NIRC, BIR 2026 Tax Calendar, BIR Form 1700/1701 instructions, BIR Citizen\'s Charter (2026 Edition), BIR Checklist of Documentary Requirements (July 2025), and BIR Forms 1901/1902 (October 2025 ENCS) were checked on 2026-12-02. No tax rates, brackets, or penalties are used yet.',
    ],

    'deadlines' => [
        'verified_on' => '2026-12-01',

        'annual' => [
            'source_url' => 'https://www.bir.gov.ph/tax-code',
            'effective_from' => '1997-01-01',
            'verified_on' => '2026-12-01',
            'due_month_day' => '04-15',
            'forms' => [
                'employee' => '1700',
                'freelancer' => '1701/1701A',
                'business_owner' => '1701/1701A',
            ],
            'notes' => 'NIRC Section 51(C)(1): the individual income tax return is filed on or before April 15 of each year covering income for the preceding taxable year. BIR Form 1701 and 1700 instructions give the same date. The 2026 BIR Tax Calendar moved the CY 2025 annual return to May 15, 2026 (RMC 30-2026 and 39-2026), but M1 starts with tax year 2026 and does not simulate a 2025 return. The tax year 2026 annual return is due April 15, 2027.',
        ],

        'quarterly' => [
            'source_url' => 'https://www.bir.gov.ph/tax-code',
            'calendar_source_url' => 'https://www.bir.gov.ph/Tax-Reminder',
            'effective_from' => '2018-01-01',
            'verified_on' => '2026-12-01',
            'form' => '1701Q',
            'quarters' => [
                'Q1' => '05-15',
                'Q2' => '08-15',
                'Q3' => '11-15',
            ],
            'notes' => 'NIRC Section 74(A) and (B), as amended by RA 10963 (TRAIN): the individual estimated income tax declaration is due May 15, with the second and third installments on August 15 and November 15. The official 2026 BIR Tax Calendar lists BIR Form 1701Q on May 15, August 15, and November 15, 2026. The annual return covers the fourth quarter. No weekend or holiday shifting is applied; the official 2026 calendar lists August 15 and November 15, 2026 without shifting.',
        ],

        'percentage_tax' => [
            'source_url' => 'https://www.bir.gov.ph/tax-code',
            'effective_from' => '1997-01-01',
            'verified_on' => '2026-12-01',
            'form' => '2551Q',
            'quarters' => [
                'Q1' => '04-25',
                'Q2' => '07-25',
                'Q3' => '10-25',
                'Q4' => '01-25',
            ],
            'notes' => 'NIRC Section 128: a quarterly percentage tax return is filed and the tax due paid within 25 days after the end of each taxable quarter. The official 2026 BIR Tax Calendar lists BIR Form 2551Q on January 25, April 25, July 25, and October 25, 2026. The Q4 return is due January 25 of the following year. Applies to non-VAT taxpayers using graduated rates; the 8% option is outside M1.',
        ],
    ],

    'tin_registration' => [
        'source_url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/BIR%20Citizen%27s%20Charter%20(2026%20Edition)%20final.pdf',
        'supporting_sources' => [
            [
                'label' => 'BIR Checklist of Documentary Requirements (July 2025)',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/CDR%20-%202025%20(1).pdf',
            ],
            [
                'label' => 'BIR Form 1901 (October 2025 ENCS)',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/1901%20October%202025%20ENCS%20Final.pdf',
            ],
            [
                'label' => 'BIR Form 1902 (October 2025 ENCS)',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/1902%20October%202025%20(ENCS)%20Final.pdf',
            ],
            [
                'label' => 'BIR EOPT Act salient features',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/flyer-eopt.pdf',
            ],
        ],
        'effective_from' => '2024-01-22',
        'verified_on' => '2026-12-02',
        'form_versions' => 'BIR Forms 1901 and 1902, October 2025 ENCS versions',
        'charter_version' => 'BIR Citizen\'s Charter, 2026 Edition',
        'types' => [
            'employee' => [
                'label' => 'Employee (purely compensation income)',
                'form_type' => '1902',
                'form_label' => 'BIR Form 1902',
                'registration_timing' => 'Register within ten (10) days from the date of employment.',
                'fee' => 'None',
                'fee_note' => 'No registration fee is charged to employees.',
                'requirements' => [
                    'form_1902' => [
                        'label' => 'BIR Form 1902 (2 originals)',
                        'hint' => 'Application for Registration for Employees. The employer usually files it through ORUS.',
                        'required' => true,
                    ],
                    'valid_id' => [
                        'label' => 'Government-issued ID (1 photocopy)',
                        'hint' => 'Must show name, address, and birthdate. If the ID has no address, add proof of residence.',
                        'required' => true,
                    ],
                    'marriage_contract' => [
                        'label' => 'Marriage contract (1 photocopy)',
                        'hint' => 'Only for married female employees.',
                        'required' => false,
                    ],
                ],
            ],
            'self_employed' => [
                'label' => 'Self-employed (sole proprietor or professional)',
                'form_type' => '1901',
                'form_label' => 'BIR Form 1901',
                'registration_timing' => 'Register on or before the commencement of business. This is reckoned from the first sale or within 30 calendar days from the Mayor\'s Permit/PTR or DTI Certificate of Business Name Registration.',
                'fee' => 'PHP 30.00 loose DST',
                'fee_note' => 'The PHP 30 loose DST is shown for learning and is not collected in M2. The old PHP 500 annual registration fee was removed by the EOPT Act (RA 11976).',
                'requirements' => [
                    'form_1901' => [
                        'label' => 'BIR Form 1901 (2 originals)',
                        'hint' => 'Application for Registration for Self-Employed Individuals and Professionals.',
                        'required' => true,
                    ],
                    'valid_id' => [
                        'label' => 'Government-issued ID (1 photocopy)',
                        'hint' => 'Must show name, address, and birthdate. PRC-regulated professionals also need a valid PRC ID.',
                        'required' => true,
                    ],
                    'invoice_sample' => [
                        'label' => 'Final clear sample of own invoices, or BIR Printed Invoices',
                        'hint' => 'One copy of your own invoice sample, or buy BIR Printed Invoices at the RDO.',
                        'required' => true,
                    ],
                    'dti_certificate' => [
                        'label' => 'DTI Certificate of Business Name Registration',
                        'hint' => 'Only if the business has a registered business name.',
                        'required' => false,
                    ],
                ],
            ],
        ],
        'notes' => 'Sources: BIR Citizen\'s Charter (2026 Edition), BIR Checklist of Documentary Requirements (July 2025), BIR Forms 1901 and 1902 (October 2025 ENCS), and the BIR EOPT flyer. RA 11976 (EOPT Act) took effect on 2024-01-22 and removed the PHP 500 annual registration fee. The simulator auto-approves a complete application and issues a fake SIM- practice TIN; real BIR processing is not simulated.',
    ],
];
