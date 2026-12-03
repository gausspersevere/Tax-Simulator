<?php

// Tax and penalty rules live here as plain PHP arrays.
//
// IMPORTANT:
// - Do not add rates, brackets, deadlines, penalty percentages, or form
//   requirements from memory.
// - Verify each rule from an official BIR source before adding it.
// - Every rule group includes source_url, effective_from, and verified_on.
//
// Employee income tax rules are used by M3. Freelancer tax remains for M4.

return [
    'meta' => [
        'tax_year' => 2026,
        'verified_on' => '2026-12-03',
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
                'label' => 'BIR Form 1902 registration timing',
                'url' => 'https://www.bir.gov.ph/bir-forms?idTag=BIR1902',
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
            [
                'label' => 'BIR Form 1701Q (January 2018 ENCS, current tax table)',
                'url' => 'https://bir-cdn.bir.gov.ph/local/pdf/1701Q%20Jan%202018%20final%20rev2_copy.pdf',
            ],
            [
                'label' => 'BIR Form 1701-MS and 2026 filing guidance',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/RMC%2020-2026.pdf',
            ],
            [
                'label' => 'BIR RMC 32-2018 (8% option election)',
                'url' => 'https://bir-cdn.bir.gov.ph/local/pdf/RMC%20No%2032-2018.pdf',
            ],
            [
                'label' => 'BIR 2023 Section 116 amendment and 2551Q deadline',
                'url' => 'https://bir-cdn.bir.gov.ph/local/pdf/RMC%20No.%2079-2023.pdf',
            ],
            [
                'label' => 'BIR EOPT penalties for micro and small taxpayers',
                'url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/RMC%20No.%2034-2025%20Annex%20A.pdf',
            ],
            [
                'label' => 'BIR penalties for late filing and payment',
                'url' => 'https://www.bir.gov.ph/penalties?q=penalties',
            ],
        ],
        'notes' => 'M1 uses verified income-tax and percentage-tax deadlines. M2 adds TIN requirements. M3 adds employee income tax. M4 adds self-employed income tax and percentage tax. M5 adds verified late surcharges and practice notices/payments; interest is not calculated. See each rule group for sources and effective dates.',
    ],

    'tin_before_return' => [
        'source_urls' => [
            'https://www.bir.gov.ph/bir-forms?idTag=BIR1902',
            'https://efps.bir.gov.ph/EFPSWeb_war/forms2013Version/1701/includes/1701_help.html',
            'https://bir-cdn.bir.gov.ph/BIR/pdf/1701-MS%20Guide%20August%202024%20ENCS_Final.pdf',
        ],
        'effective_from' => 'Current BIR form instructions; no separate effective date is stated on the cited pages.',
        'verified_on' => '2026-12-03',
        'notes' => 'BIR Form 1902 registration timing says employee registration is due within 10 days of employment, or before tax payment or filing a return. BIR Form 1701 and 1701-MS instructions direct a taxpayer without a TIN to apply before filing. To teach this sequence, the simulator requires an issued Practice TIN before opening or filing any practice return.',
    ],

    'penalties' => [
        'source_url' => 'https://www.bir.gov.ph/penalties?q=penalties',
        'supporting_sources' => [
            'https://bir-cdn.bir.gov.ph/BIR/pdf/RMC%20No.%2034-2025%20Annex%20A.pdf',
            'https://bir-cdn.bir.gov.ph/BIR/pdf/RR%206-2024%20%28final%29.pdf',
            'https://bir-cdn.bir.gov.ph/BIR/pdf/flyer-eopt.pdf',
            'https://www.bsp.gov.ph/Regulations/Issuances/2013/c799.pdf',
            'https://lawphil.net/statutes/repacts/ra2017/ra_10963_2017.html',
        ],
        'effective_from' => '2018-01-01',
        'verified_on' => '2026-12-03',
        'regular_surcharge_rate' => 0.25,
        'regular_surcharge_effective_from' => '2018-01-01',
        'micro_small_surcharge_rate' => 0.10,
        'micro_small_surcharge_effective_from' => '2024-01-22',
        'micro_sales_limit' => 3000000.00,
        'small_sales_limit' => 20000000.00,
        'regular_interest_rate' => 0.12,
        'micro_small_interest_rate' => 0.06,
        'interest_calculated' => false,
        'interest_note' => 'The annual interest rates are stated in official sources, but this simulator does not calculate interest because an official day-count formula was not verified. Penalty totals therefore omit interest.',
        'compromise_calculated' => false,
        'compromise_note' => 'Compromise penalties are not calculated. They are not automatic civil surcharges and may depend on an accepted compromise and applicable violation schedule.',
        'notes' => 'Late non-willful filing/payment surcharge is 25% for regular taxpayers and 10% for covered micro/small taxpayers, effective prospectively from 2024-01-22. Micro means gross sales below PHP 3,000,000; small means PHP 3,000,000 to below PHP 20,000,000. This practice simulator applies micro/small treatment only to self-employed personas whose preset annual gross sales are below PHP 20,000,000. It omits interest and compromise penalties.',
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
            'rate_source_url' => 'https://bir-cdn.bir.gov.ph/local/pdf/RMC%20No.%203-2024%20Annex%20A.pdf',
            'rate_effective_from' => '2023-07-01',
            'rate_verified_on' => '2026-12-03',
            'rate' => 0.03,
            'form' => '2551Q',
            'quarters' => [
                'Q1' => '04-25',
                'Q2' => '07-25',
                'Q3' => '10-25',
                'Q4' => '01-25',
            ],
            'notes' => 'NIRC Section 128: a quarterly percentage tax return is filed and the tax due paid within 25 days after the end of each taxable quarter. The official 2026 BIR Tax Calendar lists BIR Form 2551Q on January 25, April 25, July 25, and October 25, 2026. Section 116 imposes 3% of gross quarterly sales on non-VAT persons exempt from VAT under Section 109(CC); the temporary 1% rate ended June 30, 2023. Applies to the non-VAT graduated-rate persona; the 8% option is in lieu of this tax.',
        ],
    ],

    'freelancer_income_tax' => [
        'source_url' => 'https://bir-cdn.bir.gov.ph/local/pdf/1701Q%20Jan%202018%20final%20rev2_copy.pdf',
        'supporting_sources' => [
            'https://bir-cdn.bir.gov.ph/BIR/pdf/1701-MS%20Guide%20August%202024%20ENCS_Final.pdf',
            'https://bir-cdn.bir.gov.ph/local/pdf/RMC%20No%2032-2018.pdf',
            'https://bir-cdn.bir.gov.ph/BIR/pdf/RMC%2020-2026.pdf',
        ],
        'effective_from' => '2023-01-01',
        'verified_on' => '2026-12-03',
        'forms' => [
            'quarterly' => '1701Q',
            'annual' => '1701-MS',
            'percentage' => '2551Q',
        ],
        'eight_percent_rate' => 0.08,
        'eight_percent_gross_limit' => 3000000.00,
        'eight_percent_reduction' => 250000.00,
        'osd_rate' => 0.40,
        'rates' => [
            ['up_to' => 250000.00, 'base' => 0.00, 'rate' => 0.00, 'over' => 0.00],
            ['up_to' => 400000.00, 'base' => 0.00, 'rate' => 0.15, 'over' => 250000.00],
            ['up_to' => 800000.00, 'base' => 22500.00, 'rate' => 0.20, 'over' => 400000.00],
            ['up_to' => 2000000.00, 'base' => 102500.00, 'rate' => 0.25, 'over' => 800000.00],
            ['up_to' => 8000000.00, 'base' => 402500.00, 'rate' => 0.30, 'over' => 2000000.00],
            ['up_to' => null, 'base' => 2202500.00, 'rate' => 0.35, 'over' => 8000000.00],
        ],
        'option_notes' => 'The 8% option is available to eligible non-VAT self-employed individuals whose gross sales/receipts and other non-operating income do not exceed PHP 3,000,000. It is in lieu of graduated income tax and Section 116 percentage tax, and purely self-employed individuals reduce the 8% base by PHP 250,000. The election is irrevocable for the taxable year and is made in the first quarter return or by the applicable election method. This simulator locks the option after the first return for the year.',
        'deduction_notes' => 'For the graduated path, this simulator uses the Optional Standard Deduction (OSD), 40% of gross sales/receipts, in place of itemized deductions. Itemized deductions are not simulated. Other non-operating income is added to taxable income and is not included in the OSD base.',
        'quarterly_notes' => 'Form 1701Q is cumulative: prior-quarter taxable income is carried into the current quarter; tax credits include previous-quarter payments, withholding from previous quarters, and withholding for the current quarter. Q1 is due May 15, Q2 August 15, and Q3 November 15 under the verified 2026 calendar.',
        'annual_notes' => 'Form 1701-MS is available to micro and small individual taxpayers. It summarizes the calendar year and is due April 15 of the following year. The personas in this simulator have gross sales below PHP 3,000,000 and are non-VAT.',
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
        'forms' => [
            '1902' => [
                'title' => 'Application for Registration',
                'subtitle' => 'For Individuals Earning Purely Compensation Income (Local and Alien Employee)',
                'source_label' => 'BIR Form 1902 (October 2025 ENCS)',
                'source_url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/1902%20October%202025%20(ENCS)%20Final.pdf',
                'not_simulated' => 'Items 1-4, 17, and 37 are filled out by the BIR. Items 18-20 are fixed: INCOME TAX, BIR Form 1700, ATC II 011. Items 29 and 38 are declarations/signatures and are not simulated. Landline/fax contact types, the employer RDO code (item 32), and additional employer rows (items 28C-28F) are left out.',
                'sections' => [
                    'taxpayer' => [
                        'part' => 'Part I',
                        'title' => 'Taxpayer/Employee Information',
                        'items' => 'Items 5-22',
                        'note' => 'Use fictional details only. This practice form is never sent to the BIR.',
                        'fields' => [
                            'taxpayer_type' => [
                                'label' => 'Taxpayer type',
                                'type' => 'select',
                                'options' => [
                                    'local' => 'Local',
                                    'resident_alien' => 'Resident Alien',
                                    'special_non_resident_alien' => 'Special Non-Resident Alien',
                                ],
                                'rules' => 'required|in:local,resident_alien,special_non_resident_alien',
                                'default' => 'local',
                                'hint' => 'Item 5. Choose Local for a Filipino employee.',
                            ],
                            'last_name' => [
                                'label' => 'Last name',
                                'type' => 'text',
                                'rules' => 'required|max:40',
                            ],
                            'first_name' => [
                                'label' => 'First name',
                                'type' => 'text',
                                'rules' => 'required|max:40',
                            ],
                            'middle_name' => [
                                'label' => 'Middle name',
                                'type' => 'text',
                                'rules' => 'max:40',
                            ],
                            'suffix' => [
                                'label' => 'Suffix',
                                'type' => 'text',
                                'rules' => 'max:10',
                                'hint' => 'For example Jr., Sr., or III.',
                            ],
                            'gender' => [
                                'label' => 'Gender',
                                'type' => 'choice',
                                'options' => [
                                    'male' => 'Male',
                                    'female' => 'Female',
                                ],
                                'rules' => 'required|in:male,female',
                            ],
                            'civil_status' => [
                                'label' => 'Civil status',
                                'type' => 'select',
                                'options' => [
                                    'single' => 'Single',
                                    'married' => 'Married',
                                    'widowed' => 'Widow/er',
                                    'legally_separated' => 'Legally Separated',
                                ],
                                'rules' => 'required|in:single,married,widowed,legally_separated',
                            ],
                            'birth_date' => [
                                'label' => 'Date of birth',
                                'type' => 'date',
                                'rules' => 'required|date',
                            ],
                            'birth_place' => [
                                'label' => 'Place of birth',
                                'type' => 'text',
                                'rules' => 'required|max:100',
                            ],
                            'mother_maiden_name' => [
                                'label' => "Mother's maiden name",
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'father_name' => [
                                'label' => "Father's name",
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'citizenship' => [
                                'label' => 'Citizenship',
                                'type' => 'text',
                                'rules' => 'required|max:60',
                                'default' => 'Filipino',
                            ],
                            'other_citizenship' => [
                                'label' => 'Other citizenship, if applicable',
                                'type' => 'text',
                                'rules' => 'max:60',
                            ],
                            'street_address' => [
                                'label' => 'Local residence address',
                                'type' => 'text',
                                'rules' => 'required|max:200',
                                'hint' => 'Include the unit, building, lot, and street details.',
                            ],
                            'barangay' => [
                                'label' => 'Barangay',
                                'type' => 'text',
                                'rules' => 'required|max:80',
                            ],
                            'city' => [
                                'label' => 'Municipality/City',
                                'type' => 'text',
                                'rules' => 'required|max:80',
                            ],
                            'province' => [
                                'label' => 'Province',
                                'type' => 'text',
                                'rules' => 'required|max:60',
                            ],
                            'zip_code' => [
                                'label' => 'ZIP code',
                                'type' => 'text',
                                'rules' => 'required|regex:/^[0-9]{4}$/',
                                'hint' => 'Four digits.',
                            ],
                            'foreign_address' => [
                                'label' => 'Foreign address, if applicable',
                                'type' => 'textarea',
                                'rules' => 'max:200',
                            ],
                            'id_type' => [
                                'label' => 'Identification type',
                                'type' => 'select',
                                'options' => [
                                    'philid' => 'PhilID / ePhilID',
                                    'passport' => 'Passport',
                                    'drivers_license' => "Driver's License / eDriver's License",
                                    'umid' => 'UMID',
                                    'company_id' => 'Company ID',
                                    'other' => 'Other government-issued ID',
                                ],
                                'rules' => 'required|in:philid,passport,drivers_license,umid,company_id,other',
                                'hint' => 'Item 21. The ID must show your name, address, and birthdate.',
                            ],
                            'id_number' => [
                                'label' => 'Identification number',
                                'type' => 'text',
                                'rules' => 'required|max:60',
                            ],
                            'id_issued_on' => [
                                'label' => 'ID effectivity date',
                                'type' => 'date',
                                'rules' => 'date',
                            ],
                            'id_expires_on' => [
                                'label' => 'ID expiry date',
                                'type' => 'date',
                                'rules' => 'date',
                            ],
                            'id_issuer' => [
                                'label' => 'ID issuer and place of issue',
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'mobile_number' => [
                                'label' => 'Mobile number (fictional)',
                                'type' => 'text',
                                'rules' => 'max:20',
                                'hint' => 'Use a fake number. Nothing is sent to it.',
                            ],
                            'email_address' => [
                                'label' => 'Email address (fictional)',
                                'type' => 'email',
                                'rules' => 'required|email|max:120',
                                'hint' => 'The real form requires an email address. Use a fake one here.',
                            ],
                        ],
                    ],
                    'spouse' => [
                        'part' => 'Part II',
                        'title' => 'Spouse Information',
                        'items' => 'Items 23-27',
                        'note' => 'Required only if the employee is married.',
                        'fields' => [
                            'spouse_employment' => [
                                'label' => 'Employment status of spouse',
                                'type' => 'select',
                                'options' => [
                                    'unemployed' => 'Unemployed',
                                    'employed_locally' => 'Employed Locally',
                                    'employed_abroad' => 'Employed Abroad',
                                    'business' => 'Engaged in Business/Practice of Profession',
                                ],
                                'rules' => 'in:unemployed,employed_locally,employed_abroad,business',
                                'required_when' => ['field' => 'civil_status', 'value' => 'married'],
                            ],
                            'spouse_name' => [
                                'label' => 'Spouse name',
                                'type' => 'text',
                                'rules' => 'max:120',
                                'required_when' => ['field' => 'civil_status', 'value' => 'married'],
                            ],
                            'spouse_tin' => [
                                'label' => 'Spouse TIN (practice only)',
                                'type' => 'text',
                                'rules' => 'max:20',
                            ],
                            'spouse_employer_name' => [
                                'label' => "Spouse employer's name",
                                'type' => 'text',
                                'rules' => 'max:150',
                            ],
                            'spouse_employer_tin' => [
                                'label' => "Spouse employer's TIN",
                                'type' => 'text',
                                'rules' => 'max:20',
                            ],
                        ],
                    ],
                    'multiple' => [
                        'part' => 'Part III',
                        'title' => 'Employee with Two or More Employers',
                        'items' => 'Item 28',
                        'note' => 'Skip this part if this is your first and only employer for the year.',
                        'fields' => [
                            'multiple_employment_type' => [
                                'label' => 'Type of multiple employment',
                                'type' => 'select',
                                'options' => [
                                    'not_applicable' => 'Not applicable',
                                    'successive' => 'Successive employments',
                                    'concurrent' => 'Concurrent employments',
                                ],
                                'rules' => 'required|in:not_applicable,successive,concurrent',
                                'default' => 'not_applicable',
                            ],
                            'previous_employer' => [
                                'label' => 'Previous employer',
                                'type' => 'text',
                                'rules' => 'max:150',
                            ],
                            'previous_employer_tin' => [
                                'label' => "Previous employer's TIN",
                                'type' => 'text',
                                'rules' => 'max:20',
                            ],
                            'secondary_employer' => [
                                'label' => 'Secondary employer',
                                'type' => 'text',
                                'rules' => 'max:150',
                            ],
                            'secondary_employer_tin' => [
                                'label' => "Secondary employer's TIN",
                                'type' => 'text',
                                'rules' => 'max:20',
                            ],
                        ],
                    ],
                    'employer' => [
                        'part' => 'Part IV',
                        'title' => 'Primary/Current Employer Information',
                        'items' => 'Items 30-37',
                        'note' => 'The employer usually completes this part. Here you enter fictional employer details.',
                        'fields' => [
                            'employer_office_type' => [
                                'label' => 'Type of registered office',
                                'type' => 'choice',
                                'options' => [
                                    'head_office' => 'Head Office',
                                    'branch_office' => 'Branch Office',
                                ],
                                'rules' => 'required|in:head_office,branch_office',
                                'default' => 'head_office',
                            ],
                            'employer_name' => [
                                'label' => 'Employer name',
                                'type' => 'text',
                                'rules' => 'required|max:150',
                            ],
                            'employer_tin' => [
                                'label' => "Employer's TIN",
                                'type' => 'text',
                                'rules' => 'max:20',
                                'hint' => 'Usually supplied by the employer.',
                            ],
                            'employer_address' => [
                                'label' => 'Employer address',
                                'type' => 'textarea',
                                'rules' => 'max:250',
                                'hint' => 'Usually supplied by the employer.',
                            ],
                            'employer_contact' => [
                                'label' => 'Employer contact details',
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'hire_date' => [
                                'label' => 'Date hired',
                                'type' => 'date',
                                'rules' => 'required|date',
                                'hint' => 'Item 36. Register within ten (10) days from the date of employment.',
                            ],
                        ],
                    ],
                ],
            ],
            '1901' => [
                'title' => 'Application for Registration',
                'subtitle' => 'For Self-Employed (Single Proprietor/Professional)',
                'source_label' => 'BIR Form 1901 (October 2025 ENCS)',
                'source_url' => 'https://bir-cdn.bir.gov.ph/BIR/pdf/1901%20October%202025%20ENCS%20Final.pdf',
                'not_simulated' => 'Items 2-5, 19-20, and 40 are filled out by the BIR. Item 46 is the declaration/signature and is not simulated. The invoice tables (Part VIII), facility details (Part VI), incentives and accreditation details (Part V items 37-38), multiple-employer details (Part IX), and the 0605 payment order (Part X) are not simulated. Representative items 31-33 and landline/fax contact types are left out.',
                'sections' => [
                    'taxpayer' => [
                        'part' => 'Part I',
                        'title' => 'Taxpayer Information',
                        'items' => 'Items 6-23',
                        'note' => 'Use fictional details only. This practice form is never sent to the BIR.',
                        'fields' => [
                            'taxpayer_type' => [
                                'label' => 'Taxpayer type',
                                'type' => 'select',
                                'options' => [
                                    'single_proprietorship' => 'Single Proprietorship Only (Resident Citizen)',
                                    'professional_licensed' => 'Professional - Licensed (PRC, IBP)',
                                    'professional_general' => 'Professional - In General',
                                    'professional_proprietor' => 'Professional and Single Proprietor',
                                ],
                                'rules' => 'required|in:single_proprietorship,professional_licensed,professional_general,professional_proprietor',
                                'default' => 'professional_general',
                                'hint' => 'Item 6. Mixed-income, estate, trust, and alien options are not simulated.',
                            ],
                            'registering_office' => [
                                'label' => 'Registering office',
                                'type' => 'choice',
                                'options' => [
                                    'head_office' => 'Head Office',
                                    'branch_office' => 'Branch Office',
                                    'facility' => 'Facility',
                                ],
                                'rules' => 'required|in:head_office,branch_office,facility',
                                'default' => 'head_office',
                            ],
                            'last_name' => [
                                'label' => 'Last name',
                                'type' => 'text',
                                'rules' => 'required|max:40',
                            ],
                            'first_name' => [
                                'label' => 'First name',
                                'type' => 'text',
                                'rules' => 'required|max:40',
                            ],
                            'middle_name' => [
                                'label' => 'Middle name',
                                'type' => 'text',
                                'rules' => 'max:40',
                            ],
                            'suffix' => [
                                'label' => 'Suffix',
                                'type' => 'text',
                                'rules' => 'max:10',
                            ],
                            'gender' => [
                                'label' => 'Gender',
                                'type' => 'choice',
                                'options' => [
                                    'male' => 'Male',
                                    'female' => 'Female',
                                ],
                                'rules' => 'required|in:male,female',
                            ],
                            'civil_status' => [
                                'label' => 'Civil status',
                                'type' => 'select',
                                'options' => [
                                    'single' => 'Single',
                                    'married' => 'Married',
                                    'widowed' => 'Widow/er',
                                    'legally_separated' => 'Legally Separated',
                                ],
                                'rules' => 'required|in:single,married,widowed,legally_separated',
                            ],
                            'birth_date' => [
                                'label' => 'Date of birth',
                                'type' => 'date',
                                'rules' => 'required|date',
                            ],
                            'birth_place' => [
                                'label' => 'Place of birth',
                                'type' => 'text',
                                'rules' => 'required|max:100',
                            ],
                            'mother_maiden_name' => [
                                'label' => "Mother's maiden name",
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'father_name' => [
                                'label' => "Father's name",
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'citizenship' => [
                                'label' => 'Citizenship',
                                'type' => 'text',
                                'rules' => 'required|max:60',
                                'default' => 'Filipino',
                            ],
                            'other_citizenship' => [
                                'label' => 'Other citizenship, if applicable',
                                'type' => 'text',
                                'rules' => 'max:60',
                            ],
                            'street_address' => [
                                'label' => 'Local residence address',
                                'type' => 'text',
                                'rules' => 'required|max:200',
                                'hint' => 'Include the unit, building, lot, and street details.',
                            ],
                            'barangay' => [
                                'label' => 'Barangay',
                                'type' => 'text',
                                'rules' => 'required|max:80',
                            ],
                            'city' => [
                                'label' => 'Municipality/City',
                                'type' => 'text',
                                'rules' => 'required|max:80',
                            ],
                            'province' => [
                                'label' => 'Province',
                                'type' => 'text',
                                'rules' => 'required|max:60',
                            ],
                            'zip_code' => [
                                'label' => 'ZIP code',
                                'type' => 'text',
                                'rules' => 'required|regex:/^[0-9]{4}$/',
                                'hint' => 'Four digits.',
                            ],
                            'business_street_address' => [
                                'label' => 'Business address',
                                'type' => 'text',
                                'rules' => 'required|max:200',
                                'hint' => 'Unit/room/floor/building, lot/block, and street. Use your residence if you work from home.',
                            ],
                            'business_barangay' => [
                                'label' => 'Business barangay',
                                'type' => 'text',
                                'rules' => 'required|max:80',
                            ],
                            'business_city' => [
                                'label' => 'Business municipality/city',
                                'type' => 'text',
                                'rules' => 'required|max:80',
                            ],
                            'business_province' => [
                                'label' => 'Business province',
                                'type' => 'text',
                                'rules' => 'required|max:60',
                            ],
                            'business_zip_code' => [
                                'label' => 'Business ZIP code',
                                'type' => 'text',
                                'rules' => 'required|regex:/^[0-9]{4}$/',
                                'hint' => 'Four digits.',
                            ],
                            'foreign_address' => [
                                'label' => 'Foreign address, if applicable',
                                'type' => 'textarea',
                                'rules' => 'max:200',
                            ],
                            'id_type' => [
                                'label' => 'Identification type',
                                'type' => 'select',
                                'options' => [
                                    'philid' => 'PhilID / ePhilID',
                                    'passport' => 'Passport',
                                    'drivers_license' => "Driver's License / eDriver's License",
                                    'prc_id' => 'PRC ID',
                                    'umid' => 'UMID',
                                    'other' => 'Other government-issued ID',
                                ],
                                'rules' => 'required|in:philid,passport,drivers_license,prc_id,umid,other',
                            ],
                            'id_number' => [
                                'label' => 'Identification number',
                                'type' => 'text',
                                'rules' => 'required|max:60',
                            ],
                            'id_issued_on' => [
                                'label' => 'ID effectivity date',
                                'type' => 'date',
                                'rules' => 'date',
                            ],
                            'id_expires_on' => [
                                'label' => 'ID expiry date',
                                'type' => 'date',
                                'rules' => 'date',
                            ],
                            'id_issuer' => [
                                'label' => 'ID issuer and place of issue',
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'mobile_number' => [
                                'label' => 'Mobile number (fictional)',
                                'type' => 'text',
                                'rules' => 'max:20',
                                'hint' => 'Use a fake number. Nothing is sent to it.',
                            ],
                            'email_address' => [
                                'label' => 'Email address (fictional)',
                                'type' => 'email',
                                'rules' => 'required|email|max:120',
                                'hint' => 'The real form requires an email address. Use a fake one here.',
                            ],
                            'eight_percent_option' => [
                                'label' => 'Availing the 8% income tax rate option?',
                                'type' => 'choice',
                                'options' => [
                                    'yes' => 'Yes',
                                    'no' => 'No',
                                ],
                                'rules' => 'required|in:yes,no',
                                'default' => 'no',
                                'hint' => 'Item 23. This elects the 8% rate in lieu of graduated rates.',
                            ],
                        ],
                    ],
                    'classification' => [
                        'part' => 'Part II',
                        'title' => 'Taxpayer Classification',
                        'items' => 'Item 24',
                        'note' => 'Choose the bracket that matches your expected annual gross sales.',
                        'fields' => [
                            'gross_sales_bracket' => [
                                'label' => 'Expected annual gross sales',
                                'type' => 'select',
                                'options' => [
                                    'micro' => 'Micro - below PHP 3M',
                                    'small' => 'Small - PHP 3M to below PHP 20M',
                                    'medium' => 'Medium - PHP 20M to below PHP 1B',
                                    'large' => 'Large - PHP 1B and above',
                                ],
                                'rules' => 'required|in:micro,small,medium,large',
                                'default' => 'micro',
                            ],
                        ],
                    ],
                    'spouse' => [
                        'part' => 'Part III',
                        'title' => 'Spouse Information',
                        'items' => 'Items 25-29',
                        'note' => 'Required only if the taxpayer is married.',
                        'fields' => [
                            'spouse_employment' => [
                                'label' => 'Employment status of spouse',
                                'type' => 'select',
                                'options' => [
                                    'unemployed' => 'Unemployed',
                                    'employed_locally' => 'Employed Locally',
                                    'employed_abroad' => 'Employed Abroad',
                                    'business' => 'Engaged in Business/Practice of Profession',
                                ],
                                'rules' => 'in:unemployed,employed_locally,employed_abroad,business',
                                'required_when' => ['field' => 'civil_status', 'value' => 'married'],
                            ],
                            'spouse_name' => [
                                'label' => 'Spouse name',
                                'type' => 'text',
                                'rules' => 'max:120',
                                'required_when' => ['field' => 'civil_status', 'value' => 'married'],
                            ],
                            'spouse_tin' => [
                                'label' => 'Spouse TIN (practice only)',
                                'type' => 'text',
                                'rules' => 'max:20',
                            ],
                            'spouse_employer_name' => [
                                'label' => "Spouse employer's name",
                                'type' => 'text',
                                'rules' => 'max:150',
                            ],
                            'spouse_employer_tin' => [
                                'label' => "Spouse employer's TIN",
                                'type' => 'text',
                                'rules' => 'max:20',
                            ],
                        ],
                    ],
                    'representative' => [
                        'part' => 'Part IV',
                        'title' => 'Authorized Representative',
                        'items' => 'Items 30-34',
                        'note' => 'Fill this part only if someone else files the registration for the taxpayer. Items 31-33 (relationship date and representative address) are left out of this practice form.',
                        'fields' => [
                            'has_representative' => [
                                'label' => 'Filing through a representative?',
                                'type' => 'choice',
                                'options' => [
                                    'no' => 'No',
                                    'yes' => 'Yes',
                                ],
                                'rules' => 'required|in:no,yes',
                                'default' => 'no',
                            ],
                            'representative_name' => [
                                'label' => 'Representative name',
                                'type' => 'text',
                                'rules' => 'max:150',
                                'required_when' => ['field' => 'has_representative', 'value' => 'yes'],
                            ],
                            'representative_relationship' => [
                                'label' => 'Relationship to taxpayer',
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                            'representative_contact' => [
                                'label' => 'Representative contact details',
                                'type' => 'text',
                                'rules' => 'max:120',
                            ],
                        ],
                    ],
                    'business' => [
                        'part' => 'Part V',
                        'title' => 'Business Information',
                        'items' => 'Items 35-38',
                        'note' => 'Use the registered business name, if any. Professionals without a trade name may use their own name.',
                        'fields' => [
                            'business_name' => [
                                'label' => 'Trade/business name',
                                'type' => 'text',
                                'rules' => 'required|max:150',
                            ],
                            'business_registration_number' => [
                                'label' => 'Business registration number',
                                'type' => 'text',
                                'rules' => 'max:60',
                                'hint' => 'DTI certificate number, PBN, or similar. Leave blank if none.',
                            ],
                            'business_registration_date' => [
                                'label' => 'Business registration date',
                                'type' => 'date',
                                'rules' => 'date',
                            ],
                            'industry' => [
                                'label' => 'Industry',
                                'type' => 'text',
                                'rules' => 'required|max:100',
                                'hint' => 'For example graphic design services, retail bakery, or software development.',
                            ],
                            'line_of_business' => [
                                'label' => 'Line of business',
                                'type' => 'text',
                                'rules' => 'max:150',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'notes' => 'Sources: BIR Citizen\'s Charter (2026 Edition), BIR Checklist of Documentary Requirements (July 2025), BIR Forms 1901 and 1902 (October 2025 ENCS), and the BIR EOPT flyer. RA 11976 (EOPT Act) took effect on 2024-01-22 and removed the PHP 500 annual registration fee. The application pages include a guided practice version of Forms 1901 and 1902. BIR-only items are labelled and not simulated, and the simulator auto-approves a complete application and issues a fake SIM- practice TIN. Real BIR processing is not simulated.',
    ],

    'employee_income_tax' => [
        'source_url' => 'https://bir-cdn.bir.gov.ph/local/pdf/1700%20Jan%202018%20ENCS%20v6.pdf',
        'supporting_sources' => [
            'https://bir-cdn.bir.gov.ph/local/pdf/Digest%20RR%208-2018_copy.pdf',
            'https://bir-cdn.bir.gov.ph/BIR/pdf/1701-MS%20August%202024%20Fillable_01.pdf',
            'https://bir-cdn.bir.gov.ph/local/pdf/RR%20No.%2011-2018.pdf',
        ],
        'effective_from' => '2023-01-01',
        'verified_on' => '2026-12-02',
        'form' => '1700',
        'benefit_exclusion_cap' => 90000.00,
        'rates' => [
            ['up_to' => 250000.00, 'base' => 0.00, 'rate' => 0.00, 'over' => 0.00],
            ['up_to' => 400000.00, 'base' => 0.00, 'rate' => 0.15, 'over' => 250000.00],
            ['up_to' => 800000.00, 'base' => 22500.00, 'rate' => 0.20, 'over' => 400000.00],
            ['up_to' => 2000000.00, 'base' => 102500.00, 'rate' => 0.25, 'over' => 800000.00],
            ['up_to' => 8000000.00, 'base' => 402500.00, 'rate' => 0.30, 'over' => 2000000.00],
            ['up_to' => null, 'base' => 2202500.00, 'rate' => 0.35, 'over' => 8000000.00],
        ],
        'substituted_filing' => 'An employee may qualify for substituted filing only when all applicable requirements are met. Key conditions include purely compensation income, one Philippine employer for the calendar year, and correctly withheld tax; other employer, certificate, and spouse conditions can also apply. Employees with concurrent or successive employers must file. The simulator still lets students practice a Form 1700.',
        'notes' => 'Taxable compensation is gross compensation less exempt benefits, including the employee share of SSS/GSIS, PhilHealth, Pag-IBIG and union dues. The combined exclusion for 13th-month pay and other benefits is capped at PHP 90,000. Form 1700 instructs taxpayers to round amounts to whole pesos (49 centavos or less down; 50 or more up); the simulator applies this rounding to calculation inputs and tax due.',
    ],
];
