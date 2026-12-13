<?php
/**
 * CLI validation tests — run: php tests/validate_registration_test.php
 */
require dirname(__DIR__) . '/web/lib/validation.php';

function assert_ok(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: $msg\n");
        exit(1);
    }
    echo "OK: $msg\n";
}

$valid = unscrypted_validate_registration_payload([
    'name' => 'Test User',
    'email' => 'test@example.com',
    'phone' => '0700000001',
    'birthday' => '2000-06-15',
    'student_type' => 'undergraduate',
    'institute_or_school' => 'Test University',
    'team_mode' => 'alone',
    'members' => [],
]);
assert_ok($valid['ok'], 'valid solo registration');

$young = unscrypted_validate_registration_payload([
    'name' => 'Young',
    'email' => 'young@example.com',
    'phone' => '0700000001',
    'birthday' => date('Y-m-d', strtotime('-17 years')),
    'student_type' => 'school_leaver',
    'institute_or_school' => 'School',
    'team_mode' => 'alone',
]);
assert_ok(!$young['ok'], 'reject under 18');

$old = unscrypted_validate_registration_payload([
    'name' => 'Old',
    'email' => 'old@example.com',
    'phone' => '0700000001',
    'birthday' => '1990-01-01',
    'student_type' => 'undergraduate',
    'institute_or_school' => 'Uni',
    'team_mode' => 'alone',
]);
assert_ok(!$old['ok'], 'reject over 30');

$team = unscrypted_validate_registration_payload([
    'name' => 'Lead',
    'email' => 'lead@example.com',
    'phone' => '0700000001',
    'birthday' => '2001-01-01',
    'student_type' => 'undergraduate',
    'institute_or_school' => 'Uni',
    'team_mode' => 'team',
    'members' => [
        [
            'name' => 'Member',
            'email' => 'member@example.com',
            'phone' => '0700000002',
            'birthday' => '2002-02-02',
        ],
    ],
]);
assert_ok($team['ok'], 'valid team registration');

$dup = unscrypted_validate_registration_payload([
    'name' => 'Lead',
    'email' => 'same@example.com',
    'phone' => '0700000001',
    'birthday' => '2001-01-01',
    'student_type' => 'undergraduate',
    'institute_or_school' => 'Uni',
    'team_mode' => 'team',
    'members' => [
        [
            'name' => 'M',
            'email' => 'same@example.com',
            'phone' => '0700000002',
            'birthday' => '2002-02-02',
        ],
    ],
]);
assert_ok(!$dup['ok'], 'reject duplicate team emails');

echo "\nAll validation tests passed.\n";
