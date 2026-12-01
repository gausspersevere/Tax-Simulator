<?php

require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/DeadlineCalculator.php';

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
$test->assertEquals('2026-12-01', $taxRules->verifiedOn(), 'The tax rules were last verified on 2026-12-01.');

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

exit($test->summary());
