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
        'verified_on' => '2026-12-01',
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
        ],
        'notes' => 'M1 uses income tax filing deadlines only. The NIRC, the official 2026 BIR Tax Calendar, and the current BIR Form 1701/1700 instructions were checked on 2026-12-01. No tax rates, brackets, or penalties are used yet.',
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
];
