-- Practice Tax Simulator — seed data
-- M1 adds the three preset personas for the practice simulator.

INSERT INTO personas (
    slug, name, taxpayer_type, description, address, business_name,
    annual_gross_income, annual_expenses, annual_contributions,
    annual_tax_withheld, thirteenth_month, is_vat_registered,
    default_tax_option, start_sim_date, is_active
) VALUES
    (
        'maya-employee',
        'Maya Santos',
        'employee',
        'A call-center team leader who receives a monthly salary and a 13th-month pay.',
        'Fictional address, Quezon City',
        NULL,
        480000, 0, 24000, 12000, 30000, FALSE, NULL, '2026-01-05', TRUE
    ),
    (
        'paolo-freelancer',
        'Paolo Reyes',
        'freelancer',
        'A freelance graphic designer with several local clients.',
        'Fictional address, Makati City',
        NULL,
        600000, 120000, 18000, 0, 0, FALSE, 'graduated', '2026-01-12', TRUE
    ),
    (
        'liza-business-owner',
        'Liza Cruz',
        'business_owner',
        'The owner of a small neighborhood bakery.',
        'Fictional address, Pasig City',
        'Liza''s Little Bakery',
        900000, 350000, 12000, 0, 0, FALSE, 'graduated', '2026-01-19', TRUE
    )
ON CONFLICT (slug) DO NOTHING;

SELECT 'M1 seed complete: 3 personas available.' AS message;
