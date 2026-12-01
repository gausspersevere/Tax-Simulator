<?php

require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../core/helpers.php';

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

exit($test->summary());
