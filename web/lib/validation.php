<?php

function unscrypted_normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function unscrypted_validate_name(string $name): ?string
{
    $name = trim($name);
    if (strlen($name) < 2) {
        return 'Name is too short.';
    }
    if (strlen($name) > 100) {
        return 'Name is too long (max 100 characters).';
    }
    if (strpos($name, ' ') === false) {
        return 'Please provide your full name (First and Last name).';
    }
    if (preg_match('/\d/', $name)) {
        return 'Name cannot contain numbers.';
    }
    if (!preg_match('/^[a-zA-Z\s\'\-\.]+$/', $name)) {
        return 'Name can only contain letters, spaces, hyphens, apostrophes, and periods.';
    }
    $parts = preg_split('/\s+/', $name);
    foreach ($parts as $part) {
        if (strlen($part) < 2) {
            return 'Each name part must be at least 2 characters.';
        }
    }
    return null;
}

function unscrypted_validate_email(string $email): ?string
{
    $email = unscrypted_normalize_email($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Invalid email format.';
    }
    return null;
}

function unscrypted_normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) === 9 && $digits[0] === '7') {
        return '+94' . $digits;
    }
    if (strlen($digits) === 10 && $digits[0] === '0') {
        return '+94' . substr($digits, 1);
    }
    if (strlen($digits) >= 10 && strlen($digits) <= 15) {
        return '+' . ltrim($digits, '+');
    }
    return trim($phone);
}

function unscrypted_validate_phone(string $phone): ?string
{
    $normalized = unscrypted_normalize_phone($phone);
    if (!preg_match('/^\+[1-9]\d{8,14}$/', $normalized)) {
        return 'Invalid phone. Use digits with optional + country code (e.g. 07XXXXXXXX or +947XXXXXXXX).';
    }
    return null;
}

function unscrypted_validate_birthday(string $birthday): ?string
{
    $birthday = trim($birthday);
    $dt = DateTime::createFromFormat('Y-m-d', $birthday);
    if (!$dt || $dt->format('Y-m-d') !== $birthday) {
        return 'Birthday must be YYYY-MM-DD.';
    }
    $today = new DateTime('today');
    if ($dt > $today) {
        return 'Birthday cannot be in the future.';
    }
    $age = (int) $dt->diff($today)->y;
    if ($age < 18) {
        return 'Must be at least 18 years old.';
    }
    if ($age > 30) {
        return 'Must be 30 years old or younger.';
    }
    return null;
}

function unscrypted_validate_student_type(string $type): ?string
{
    $type = strtolower(trim($type));
    if (!in_array($type, ['undergraduate', 'school_leaver'], true)) {
        return 'student_type must be undergraduate or school_leaver.';
    }
    return null;
}

function unscrypted_is_past_deadline(): bool
{
    $cfg = unscrypted_config();
    $deadline = $cfg['REGISTRATION_DEADLINE'] ?? '';
    if (!$deadline) {
        return false;
    }
    return time() > strtotime($deadline);
}

function unscrypted_validate_registration_payload(array $data): array
{
    $errors = [];
    $lead = [
        'name' => trim((string) ($data['name'] ?? '')),
        'email' => unscrypted_normalize_email((string) ($data['email'] ?? '')),
        'phone' => trim((string) ($data['phone'] ?? '')),
        'birthday' => trim((string) ($data['birthday'] ?? '')),
        'student_type' => strtolower(trim((string) ($data['student_type'] ?? ''))),
        'institute_or_school' => trim((string) ($data['institute_or_school'] ?? '')),
        'team_mode' => strtolower(trim((string) ($data['team_mode'] ?? ''))),
    ];
    $source = strtolower(trim((string) ($data['source'] ?? 'mac_terminal')));
    if (!in_array($source, ['mac_terminal', 'win_terminal'], true)) {
        $source = 'mac_terminal';
    }

    if ($e = unscrypted_validate_name($lead['name'])) {
        $errors[] = $e;
    }
    if ($e = unscrypted_validate_email($lead['email'])) {
        $errors[] = $e;
    }
    if ($e = unscrypted_validate_phone($lead['phone'])) {
        $errors[] = $e;
    }
    if ($e = unscrypted_validate_birthday($lead['birthday'])) {
        $errors[] = $e;
    }
    if ($e = unscrypted_validate_student_type($lead['student_type'])) {
        $errors[] = $e;
    }
    if ($lead['institute_or_school'] === '') {
        $errors[] = 'Institute or school name is required.';
    } elseif (strlen($lead['institute_or_school']) > 150) {
        $errors[] = 'Institute/school name is too long (max 150 characters).';
    } elseif (preg_match('/^[\d\s]+$/', $lead['institute_or_school'])) {
        $errors[] = 'Institute/school name cannot be only numbers.';
    } elseif (!preg_match('/[a-zA-Z]/', $lead['institute_or_school'])) {
        $errors[] = 'Institute/school name must contain letters.';
    }
    if (!in_array($lead['team_mode'], ['alone', 'team'], true)) {
        $errors[] = 'team_mode must be alone or team.';
    }

    $members = [];
    $rawMembers = $data['members'] ?? [];
    if (!is_array($rawMembers)) {
        $rawMembers = [];
    }

    if ($lead['team_mode'] === 'team') {
        if (count($rawMembers) < 1) {
            $errors[] = 'Team registration requires at least one additional member.';
        }
        if (count($rawMembers) > 4) {
            $errors[] = 'Maximum 4 additional team members (5 total including you).';
        }
        foreach ($rawMembers as $i => $m) {
            if (!is_array($m)) {
                $errors[] = 'Invalid team member at index ' . ($i + 1) . '.';
                continue;
            }
            $member = [
                'name' => trim((string) ($m['name'] ?? '')),
                'email' => unscrypted_normalize_email((string) ($m['email'] ?? '')),
                'phone' => trim((string) ($m['phone'] ?? '')),
                'birthday' => trim((string) ($m['birthday'] ?? '')),
            ];
            if ($e = unscrypted_validate_name($member['name'])) {
                $errors[] = 'Team member ' . ($i + 1) . ': ' . $e;
            }
            if ($e = unscrypted_validate_email($member['email'])) {
                $errors[] = 'Team member ' . ($i + 1) . ': ' . $e;
            }
            if ($e = unscrypted_validate_phone($member['phone'])) {
                $errors[] = 'Team member ' . ($i + 1) . ': ' . $e;
            }
            if ($e = unscrypted_validate_birthday($member['birthday'])) {
                $errors[] = 'Team member ' . ($i + 1) . ': ' . $e;
            }
            $members[] = $member;
        }
    } elseif (count($rawMembers) > 0) {
        $errors[] = 'Members provided but team_mode is alone.';
    }

    $emails = array_merge([$lead['email']], array_column($members, 'email'));
    if (count($emails) !== count(array_unique($emails))) {
        $errors[] = 'Duplicate emails within the team are not allowed.';
    }

    $lead['phone'] = unscrypted_normalize_phone($lead['phone']);
    foreach ($members as &$m) {
        $m['phone'] = unscrypted_normalize_phone($m['phone']);
    }
    unset($m);

    return [
        'ok' => count($errors) === 0,
        'errors' => $errors,
        'lead' => $lead,
        'members' => $members,
        'source' => $source,
    ];
}
