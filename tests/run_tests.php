<?php

require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/TinForm.php';
require_once __DIR__ . '/../services/DeadlineCalculator.php';
require_once __DIR__ . '/../services/TinGenerator.php';
require_once __DIR__ . '/../services/FilingProcess.php';
require_once __DIR__ . '/../services/TinApplicationProcess.php';
require_once __DIR__ . '/../services/EmployeeTaxCalculator.php';
require_once __DIR__ . '/../services/FreelancerTaxCalculator.php';
require_once __DIR__ . '/../services/PercentageTaxCalculator.php';
require_once __DIR__ . '/../services/PenaltyCalculator.php';

// A very small test runner. No PHPUnit and no closures.
class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;

    public function assertEquals(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected === $actual) {
            $this->passed++;
            echo "PASS: " . $message . PHP_EOL;
            return;
        }

        $this->failed++;
        echo "FAIL: " . $message . PHP_EOL;
        echo "  Expected: " . var_export($expected, true) . PHP_EOL;
        echo "  Actual:   " . var_export($actual, true) . PHP_EOL;
    }

    public function assertTrue(bool $condition, string $message): void
    {
        $this->assertEquals(true, $condition, $message);
    }

    public function assertFalse(bool $condition, string $message): void
    {
        $this->assertEquals(false, $condition, $message);
    }

    public function summary(): int
    {
        echo PHP_EOL . "Passed: " . $this->passed . ", Failed: " . $this->failed . PHP_EOL;
        return $this->failed === 0 ? 0 : 1;
    }
}

$test = new TestRunner();

$taxRules = new TaxRules();
$freelancerTax = new FreelancerTaxCalculator($taxRules);
$freelancerResult = $freelancerTax->computeTax(['gross_income' => 150000, 'other_income' => 0, 'tax_option' => 'eight_percent']);
// (PHP 150,000 - PHP 250,000) is floored at zero, so 8% tax due is PHP 0.
$test->assertEquals(0.0, $freelancerResult['tax_due'], 'The 8% option applies its PHP 250,000 reduction.');
$graduatedResult = $freelancerTax->computeTax(['gross_income' => 600000, 'tax_option' => 'graduated']);
// OSD is PHP 240,000; taxable income is PHP 360,000; tax is 15% of PHP 110,000 = PHP 16,500.
$test->assertEquals(16500.0, $graduatedResult['tax_due'], 'Graduated income tax applies 40% OSD and the correct bracket.');
$creditResult = $freelancerTax->computeTax(['gross_income' => 600000, 'tax_option' => 'graduated', 'tax_withheld' => 1000, 'prior_payments' => 2500]);
// PHP 16,500 tax due - PHP 1,000 withheld - PHP 2,500 prior payment = PHP 13,000 payable.
$test->assertEquals(13000.0, $creditResult['amount_payable'], 'Freelancer income tax credits withholding and prior payments.');
$percentageTax = new PercentageTaxCalculator($taxRules);
$percentageResult = $percentageTax->computeTax(['gross_income' => 100000]);
// PHP 100,000 quarterly gross receipts x 3% = PHP 3,000 percentage tax.
$test->assertEquals(3000.0, $percentageResult['tax_due'], 'Percentage tax uses the verified 3% rate.');
$penaltyCalculator = new PenaltyCalculator($taxRules);
$beforeDuePenalty = $penaltyCalculator->calculate(10000, '2026-05-15', '2026-05-15', 'freelancer', 600000);
$test->assertEquals(0.0, $beforeDuePenalty['total_penalties'], 'No surcharge applies on the due date.');
$latePenalty = $penaltyCalculator->calculate(10000, '2026-05-15', '2026-05-16', 'freelancer', 600000);
// PHP 10,000 unpaid tax x the verified 10% micro/small surcharge = PHP 1,000; interest is intentionally omitted.
$test->assertEquals(1000.0, $latePenalty['surcharge_amount'], 'A late micro taxpayer receives the verified 10% surcharge.');
$test->assertEquals(0.0, $latePenalty['interest_amount'], 'The late penalty result does not add interest.');
$smallPenalty = $penaltyCalculator->calculate(10000, '2026-05-15', '2026-05-16', 'freelancer', 3000000);
// A small taxpayer still uses the 10% concession: PHP 10,000 x 10% = PHP 1,000.
$test->assertEquals('small', $smallPenalty['taxpayer_class'], 'Gross sales at PHP 3,000,000 are classified as small.');
$test->assertEquals(1000.0, $smallPenalty['surcharge_amount'], 'A small taxpayer receives the verified 10% surcharge.');
$aboveSmallPenalty = $penaltyCalculator->calculate(10000, '2026-05-15', '2026-05-16', 'freelancer', 20000000);
// PHP 10,000 x regular 25% = PHP 2,500 when sales reach the medium threshold.
$test->assertEquals(2500.0, $aboveSmallPenalty['surcharge_amount'], 'Gross sales at PHP 20,000,000 use the regular surcharge.');
$regularPenalty = $penaltyCalculator->calculate(10000, '2026-05-15', '2026-05-16', 'employee', 0);
// PHP 10,000 unpaid tax x the verified 25% regular surcharge = PHP 2,500.
$test->assertEquals(2500.0, $regularPenalty['surcharge_amount'], 'A late regular taxpayer receives the verified 25% surcharge.');
$preEoptPenalty = $penaltyCalculator->calculate(10000, '2023-05-15', '2023-05-16', 'freelancer', 600000);
// The 10% micro/small concession starts in 2024, so a 2023 due date uses the regular 25% surcharge.
$test->assertEquals(2500.0, $preEoptPenalty['surcharge_amount'], 'The micro/small concession is not applied before its effective date.');
$zeroPenalty = $penaltyCalculator->calculate(0, '2026-05-15', '2026-05-16', 'freelancer', 600000);
$test->assertEquals(0.0, $zeroPenalty['total_penalties'], 'No late surcharge is charged when no tax is unpaid.');
$test->assertEquals(false, $taxRules->penalties()['interest_calculated'] ?? true, 'M5 records that interest is not calculated.');
$test->assertTrue(isset($taxRules->penalties()['source_url'], $taxRules->penalties()['effective_from'], $taxRules->penalties()['verified_on']), 'Penalty rules include source, effective, and verification dates.');

$validator = new Validator();
$valid = $validator->check([
    'username' => 'student_01',
    'password' => 'Practice123',
    'password_confirm' => 'Practice123',
], [
    'username' => 'required|min:3|max:50|regex:/^[A-Za-z0-9_]+$/',
    'password' => 'required|min:8|max:72',
    'password_confirm' => 'required|same:password',
]);
$test->assertTrue($valid, 'A valid registration form passes validation.');
$test->assertEquals(0, count($validator->errors()), 'A valid form has no errors.');

$validator = new Validator();
$validator->check([
    'username' => '',
    'password' => 'Practice123',
    'password_confirm' => 'Practice123',
], [
    'username' => 'required|min:3',
    'password' => 'required|min:8',
    'password_confirm' => 'required|same:password',
]);
$test->assertFalse($validator->passes(), 'A missing username fails validation.');
$test->assertTrue($validator->first('username') !== null, 'A missing username has an error message.');

$validator = new Validator();
$validator->check([
    'username' => 'ab',
    'password' => 'Practice123',
    'password_confirm' => 'Practice123',
], [
    'username' => 'required|min:3',
    'password' => 'required|min:8',
    'password_confirm' => 'required|same:password',
]);
$test->assertFalse($validator->passes(), 'A short username fails validation.');

$validator = new Validator();
$validator->check([
    'username' => 'student name',
    'password' => 'Practice123',
    'password_confirm' => 'Practice123',
], [
    'username' => 'required|min:3|regex:/^[A-Za-z0-9_]+$/',
    'password' => 'required|min:8',
    'password_confirm' => 'required|same:password',
]);
$test->assertFalse($validator->passes(), 'A username with a space fails validation.');

$validator = new Validator();
$validator->check([
    'username' => 'student_01',
    'password' => 'short',
    'password_confirm' => 'short',
], [
    'username' => 'required|min:3',
    'password' => 'required|min:8',
    'password_confirm' => 'required|same:password',
]);
$test->assertFalse($validator->passes(), 'A short password fails validation.');

$validator = new Validator();
$validator->check([
    'username' => 'student_01',
    'password' => 'Practice123',
    'password_confirm' => 'Different123',
], [
    'username' => 'required|min:3',
    'password' => 'required|min:8',
    'password_confirm' => 'required|same:password',
]);
$test->assertFalse($validator->passes(), 'Mismatched passwords fail validation.');

$test->assertEquals('&lt;script&gt;', e('<script>'), 'e() escapes HTML special characters.');
$test->assertEquals('&quot;quoted&quot;', e('"quoted"'), 'e() escapes double quotes.');

$taxRules = new TaxRules();
$test->assertEquals('2026-12-03', $taxRules->verifiedOn(), 'The tax rules were last verified on 2026-12-03.');

$employeeTax = new EmployeeTaxCalculator($taxRules);
$employeeResult = $employeeTax->computeTax(['gross_income' => 480000, 'thirteenth_month' => 30000, 'contributions' => 24000, 'tax_withheld' => 12000]);
// 480,000 + 30,000 - 30,000 exempt benefit - 24,000 contributions = 456,000.
// Tax is 22,500 + (456,000 - 400,000) * 20% = 33,700; less 12,000 withheld = 21,700.
$test->assertEquals(456000.0, $employeeResult['taxable_income'], 'Employee taxable income subtracts exempt benefit and mandatory contributions.');
$test->assertEquals(33700.0, $employeeResult['tax_due'], 'Employee tax uses the 2023-and-later graduated table.');
$test->assertEquals(21700.0, $employeeResult['amount_payable'], 'Employee tax credits withholding against tax due.');
$zeroResult = $employeeTax->computeTax(['gross_income' => 230000, 'thirteenth_month' => 10000, 'contributions' => 5000, 'tax_withheld' => 0]);
$test->assertEquals(0.0, $zeroResult['tax_due'], 'Income below the 250,000 threshold has zero tax.');
$lowResult = $employeeTax->computeTax(['gross_income' => 300000, 'thirteenth_month' => 0, 'contributions' => 0, 'tax_withheld' => 5000]);
// (300,000 - 250,000) * 15% = 7,500; less 5,000 withheld = 2,500.
$test->assertEquals(7500.0, $lowResult['tax_due'], 'Employee tax computes the 15 percent bracket.');
$highResult = $employeeTax->computeTax(['gross_income' => 900000, 'thirteenth_month' => 0, 'contributions' => 0, 'tax_withheld' => 0]);
// 102,500 + (900,000 - 800,000) * 25% = 127,500.
$test->assertEquals(127500.0, $highResult['tax_due'], 'Employee tax computes the 25 percent bracket.');
$capResult = $employeeTax->computeTax(['gross_income' => 800000, 'thirteenth_month' => 120000, 'contributions' => 0, 'tax_withheld' => 0]);
$test->assertEquals(90000.0, $capResult['exempt_benefits'], '13th-month exemption is capped at 90,000 pesos.');
$test->assertEquals(830000.0, $capResult['taxable_income'], '13th-month pay above the cap remains taxable.');
$roundResult = $employeeTax->computeTax(['gross_income' => 250000.50, 'thirteenth_month' => 0, 'contributions' => 0, 'tax_withheld' => 0]);
$test->assertEquals(250001.0, $roundResult['taxable_income'], 'Form 1700 calculation rounds peso amounts half up.');
$employeeRules = $taxRules->employeeIncomeTax();
$test->assertEquals('2023-01-01', $employeeRules['effective_from'], 'Employee income tax rules include their effective date.');
$test->assertEquals('2026-12-02', $employeeRules['verified_on'], 'Employee income tax rules include their verification date.');
$test->assertTrue(str_starts_with($employeeRules['source_url'], 'https://bir-cdn.bir.gov.ph/'), 'Employee income tax rules cite an official BIR source.');

foreach (['annual', 'quarterly', 'percentage_tax'] as $groupName) {
    $group = $taxRules->deadlines()[$groupName] ?? [];
    $test->assertTrue(isset($group['source_url']) && $group['source_url'] !== '', $groupName . ' has a source URL.');
    $test->assertTrue(isset($group['effective_from']) && $group['effective_from'] !== '', $groupName . ' has an effective date.');
    $test->assertTrue(isset($group['verified_on']) && $group['verified_on'] !== '', $groupName . ' has a verified date.');
}

$deadlineCalculator = new DeadlineCalculator($taxRules);

$next = $deadlineCalculator->nextDeadlines('employee', null, '2026-01-05');
$test->assertEquals(1, count($next), 'An employee has one next deadline.');
$test->assertEquals('2027-04-15', $next[0]['due_date'], 'The employee annual deadline is due 2027-04-15.');
$test->assertEquals('1700', $next[0]['form'], 'The employee annual deadline uses BIR Form 1700.');

$next = $deadlineCalculator->nextDeadlines('freelancer', 'graduated', '2026-01-12');
$test->assertEquals(1, count($next), 'A graduated freelancer has one next deadline.');
$test->assertEquals('2026-04-25', $next[0]['due_date'], 'The graduated freelancer percentage tax deadline is due 2026-04-25.');
$test->assertEquals('2551Q', $next[0]['form'], 'The graduated freelancer percentage deadline uses BIR Form 2551Q.');

$next = $deadlineCalculator->nextDeadlines('freelancer', 'eight_percent', '2026-01-12');
$test->assertEquals('2026-05-15', $next[0]['due_date'], 'The 8% freelancer income tax deadline is due 2026-05-15.');
$test->assertEquals('1701Q', $next[0]['form'], 'The 8% freelancer Q1 income deadline uses BIR Form 1701Q.');

$next = $deadlineCalculator->nextDeadlines('business_owner', 'graduated', '2026-01-19');
$test->assertEquals('2026-04-25', $next[0]['due_date'], 'The business owner percentage tax deadline is due 2026-04-25.');

$next = $deadlineCalculator->nextDeadlines('freelancer', 'graduated', '2026-04-26');
$test->assertEquals('2026-05-15', $next[0]['due_date'], 'The graduated freelancer Q1 income tax deadline is due 2026-05-15.');
$test->assertEquals('1701Q', $next[0]['form'], 'The graduated freelancer Q1 income deadline uses BIR Form 1701Q.');

$next = $deadlineCalculator->nextDeadlines('freelancer', 'graduated', '2026-07-20');
$test->assertEquals('2026-07-25', $next[0]['due_date'], 'The graduated freelancer Q2 percentage tax deadline is due 2026-07-25.');
$test->assertEquals('2551Q', $next[0]['form'], 'The graduated freelancer Q2 percentage deadline uses BIR Form 2551Q.');

$next = $deadlineCalculator->nextDeadlines('freelancer', 'graduated', '2026-11-20');
$test->assertEquals('2027-01-25', $next[0]['due_date'], 'The graduated freelancer Q4 percentage tax deadline is due 2027-01-25.');

$next = $deadlineCalculator->nextDeadlines('freelancer', 'graduated', '2025-12-01');
$test->assertEquals('2026-04-25', $next[0]['due_date'], 'The graduated freelancer Q1 percentage tax deadline is due 2026-04-25.');
$test->assertEquals('2551Q', $next[0]['form'], 'The graduated freelancer Q1 deadline uses BIR Form 2551Q.');

$next = $deadlineCalculator->nextDeadlines('employee', null, '2027-04-15');
$test->assertEquals('2028-04-15', $next[0]['due_date'], 'The employee annual deadline for tax year 2027 is due 2028-04-15.');

$test->assertEquals('15 April 2028 for BIR Form 1700 (Annual 2027)', $deadlineCalculator->summary($next), 'The deadline summary formats the date and form.');

$threwInvalidDate = false;
try {
    $deadlineCalculator->nextDeadlines('employee', null, 'not-a-date');
} catch (InvalidArgumentException $exception) {
    $threwInvalidDate = true;
}
$test->assertTrue($threwInvalidDate, 'An invalid simulated date is rejected.');

$test->assertEquals('SIM-123-456-789', TinGenerator::makeTin(123456789), 'A nine-digit seed becomes a SIM- Practice TIN.');
$test->assertEquals('SIM-000-000-042', TinGenerator::makeTin(42), 'A short seed is padded to nine digits.');
$test->assertTrue(TinGenerator::isValid('SIM-123-456-789'), 'A correctly formatted Practice TIN is valid.');
$test->assertFalse(TinGenerator::isValid('123-456-789'), 'A TIN without the SIM- prefix is rejected.');
$test->assertFalse(TinGenerator::isValid('SIM-12-456-789'), 'A TIN with a short group is rejected.');

$threwInvalidTinSeed = false;
try {
    TinGenerator::makeTin(-1);
} catch (InvalidArgumentException $exception) {
    $threwInvalidTinSeed = true;
}
$test->assertTrue($threwInvalidTinSeed, 'A negative Practice TIN seed is rejected.');

$tinRules = $taxRules->tinRegistration();
$test->assertTrue(isset($tinRules['source_url']) && $tinRules['source_url'] !== '', 'The TIN rules have a source URL.');
$test->assertTrue(isset($tinRules['effective_from']) && $tinRules['effective_from'] !== '', 'The TIN rules have an effective date.');
$test->assertEquals('2026-12-02', $tinRules['verified_on'] ?? '', 'The TIN rules were verified on 2026-12-02.');
$test->assertEquals('1902', $tinRules['types']['employee']['form_type'], 'Employees use BIR Form 1902.');
$test->assertEquals('1901', $tinRules['types']['self_employed']['form_type'], 'Self-employed applicants use BIR Form 1901.');
$test->assertEquals('None', $tinRules['types']['employee']['fee'], 'Employee registration has no fee.');
$test->assertTrue(str_contains($tinRules['types']['self_employed']['fee'], '30'), 'Self-employed registration shows the PHP 30 loose DST.');
$test->assertEquals('employee', TinApplicationProcess::applicationTypeFor('employee'), 'The employee persona uses the employee TIN path.');
$test->assertEquals('self_employed', TinApplicationProcess::applicationTypeFor('freelancer'), 'The freelancer persona uses the self-employed TIN path.');
$test->assertEquals('self_employed', TinApplicationProcess::applicationTypeFor('business_owner'), 'The business-owner persona uses the self-employed TIN path.');

$employeeRequirements = $tinRules['types']['employee']['requirements'];
$missing = TinApplicationProcess::missingRequirements([
    'form_1902' => true,
    'valid_id' => false,
], $employeeRequirements);
$test->assertEquals(1, count($missing), 'One missing required employee document is found.');
$test->assertEquals('Government-issued ID (1 photocopy)', $missing[0], 'The missing employee document label is returned.');

$missing = TinApplicationProcess::missingRequirements([
    'form_1902' => true,
    'valid_id' => true,
], $employeeRequirements);
$test->assertEquals(0, count($missing), 'An unchecked optional employee document does not block submission.');

$selfRequirements = $tinRules['types']['self_employed']['requirements'];
$missing = TinApplicationProcess::missingRequirements([
    'form_1901' => true,
    'valid_id' => true,
    'invoice_sample' => false,
], $selfRequirements);
$test->assertEquals(1, count($missing), 'A missing self-employed invoice sample is found.');
$test->assertEquals('Final clear sample of own invoices, or BIR Printed Invoices', $missing[0], 'The missing self-employed document label is returned.');

$forms = new TinForm($taxRules);
$test->assertEquals(4, count($forms->sections('1902')), 'Form 1902 has four practice sections.');
$test->assertEquals(5, count($forms->sections('1901')), 'Form 1901 has five practice sections.');

$mayaProfile = [
    'persona_name' => 'Maya Santos',
    'persona_address' => 'Fictional address, Quezon City',
    'taxpayer_type' => 'employee',
    'business_name' => null,
    'default_tax_option' => null,
    'annual_gross_income' => '480000',
];
$lizaProfile = [
    'persona_name' => 'Liza Cruz',
    'persona_address' => 'Fictional address, Pasig City',
    'taxpayer_type' => 'business_owner',
    'business_name' => "Liza's Little Bakery",
    'default_tax_option' => 'graduated',
    'annual_gross_income' => '900000',
];

$lizaValues = $forms->defaults('1901', $lizaProfile);
$test->assertEquals('single_proprietorship', $lizaValues['taxpayer_type'], 'A business owner starts as a single proprietorship.');
$test->assertEquals('micro', $lizaValues['gross_sales_bracket'], 'PHP 900,000 annual gross sales is the micro bracket.');
$test->assertEquals('no', $lizaValues['eight_percent_option'], 'A graduated persona defaults to No on the 8% option.');
$test->assertEquals("Liza's Little Bakery", $lizaValues['business_name'], 'The persona business name prefills Form 1901.');
$test->assertEquals('Liza Cruz', $forms->fullName($lizaValues), 'The form builds a readable full name.');

$complete1901 = $lizaValues;
$complete1901['gender'] = 'female';
$complete1901['civil_status'] = 'single';
$complete1901['birth_date'] = '1988-06-15';
$complete1901['birth_place'] = 'Pasig City';
$complete1901['barangay'] = 'Barangay Example';
$complete1901['city'] = 'Pasig City';
$complete1901['province'] = 'Metro Manila';
$complete1901['zip_code'] = '1180';
$complete1901['business_street_address'] = 'Sample Street';
$complete1901['business_barangay'] = 'Barangay Example';
$complete1901['business_city'] = 'Pasig City';
$complete1901['business_province'] = 'Metro Manila';
$complete1901['business_zip_code'] = '1180';
$complete1901['id_type'] = 'philid';
$complete1901['id_number'] = 'SIM-1000-1000-1000';
$complete1901['email_address'] = 'liza@example.test';
$complete1901['industry'] = 'Retail bakery';

$check1901 = $forms->validate('1901', $complete1901);
$test->assertEquals(0, count($check1901['errors']), 'A complete Form 1901 practice form passes validation.');

$badBusinessZip = $complete1901;
$badBusinessZip['business_zip_code'] = 'AB';
$check = $forms->validate('1901', $badBusinessZip);
$test->assertTrue(isset($check['errors']['business_zip_code']), 'The business address ZIP code is validated.');

$employeeValues = array_merge($forms->defaults('1902', $mayaProfile), [
    'gender' => 'female',
    'civil_status' => 'single',
    'birth_date' => '1996-04-12',
    'birth_place' => 'Quezon City',
    'barangay' => 'Barangay Example',
    'city' => 'Quezon City',
    'province' => 'Metro Manila',
    'zip_code' => '1100',
    'id_type' => 'philid',
    'id_number' => 'SIM-0000-0000-0000',
    'email_address' => 'maya@example.test',
    'employer_name' => 'Example Contact Center',
    'hire_date' => '2026-01-05',
]);

$check = $forms->validate('1902', $employeeValues);
$test->assertEquals(0, count($check['errors']), 'A complete Form 1902 practice form passes validation.');

$incomplete = $employeeValues;
$incomplete['last_name'] = '';
$check = $forms->validate('1902', $incomplete);
$test->assertEquals('Last name is required.', $check['errors']['last_name'] ?? '', 'A missing last name is reported with the form label.');

$married = $employeeValues;
$married['civil_status'] = 'married';
$check = $forms->validate('1902', $married);
$test->assertTrue(isset($check['errors']['spouse_name']), 'A married employee must name the spouse.');
$test->assertTrue(isset($check['errors']['spouse_employment']), 'A married employee must give the spouse employment status.');

$badZip = $employeeValues;
$badZip['zip_code'] = 'ABC';
$check = $forms->validate('1902', $badZip);
$test->assertTrue(isset($check['errors']['zip_code']), 'A non-numeric ZIP code is rejected.');

$badEmail = $employeeValues;
$badEmail['email_address'] = 'not-an-email';
$check = $forms->validate('1902', $badEmail);
$test->assertTrue(isset($check['errors']['email_address']), 'An invalid practice email is rejected.');

$sections = $forms->answers('1902', $employeeValues);
$genderLabel = '';
$birthLabel = '';
foreach ($sections[0]['rows'] as $row) {
    if ($row['label'] === 'Gender') {
        $genderLabel = $row['value'];
    }
    if ($row['label'] === 'Date of birth') {
        $birthLabel = $row['value'];
    }
}
$test->assertEquals('Female', $genderLabel, 'Saved option keys are shown as readable labels.');
$test->assertEquals('12 April 1996', $birthLabel, 'Saved dates are shown in a readable format.');

$validator = new Validator();
$validator->check(['contact' => ''], ['contact' => 'required'], ['contact' => 'Practice email']);
$test->assertEquals('Practice email is required.', $validator->errors()['contact'] ?? '', 'The validator can use a friendly field label.');

$validator->check(['contact' => 'not-an-email'], ['contact' => 'email'], ['contact' => 'Practice email']);
$test->assertEquals('Practice email must be a valid email address.', $validator->errors()['contact'] ?? '', 'The validator checks email format.');

exit($test->summary());
