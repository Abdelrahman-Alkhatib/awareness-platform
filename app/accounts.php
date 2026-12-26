<?php
declare(strict_types=1);

/** Slows down password guessing. The address and the account are counted together, so one visitor cannot lock out everybody. */
function guess_key(string $email): string
{
    return hash('sha256', mb_strtolower($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}

function locked(string $email): bool
{
    run('DELETE FROM failures WHERE at < ?', [time() - LOCK_SECONDS]);
    return (int) row('SELECT COUNT(*) AS n FROM failures WHERE who = ?', [guess_key($email)])['n'] >= MAX_FAILURES;
}

/** Returns the account number, or nothing. A wrong address takes as long as a wrong password. */
function check_password(string $email, string $password): ?int
{
    static $nobody = null;
    $nobody ??= password_hash('nobody has this password', PASSWORD_DEFAULT);
    $person = row('SELECT id, password FROM people WHERE email = ?', [mb_strtolower($email)]);
    $right = password_verify($password, $person['password'] ?? $nobody) && $person;
    if (!$right) {
        run('INSERT INTO failures (who, at) VALUES (?, ?)', [guess_key($email), time()]);
        return null;
    }
    run('DELETE FROM failures WHERE who = ?', [guess_key($email)]);
    if (password_needs_rehash($person['password'], PASSWORD_DEFAULT)) {
        run('UPDATE people SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $person['id']]);
    }
    return (int) $person['id'];
}

/** Returns a list of problems. An empty list means the account was created. */
function create_account(string $name, string $email, string $password, string $again): array
{
    $common = ['password12', 'password123', '1234567890', 'qwertyuiop', 'iloveyou12', 'administrator', 'welcome123', '0123456789'];
    $problems = [];
    if ($name === '' || mb_strlen($name) > 80) {
        $problems['name'] = 'Enter a name of up to 80 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $problems['email'] = 'Enter an email address, such as name@example.com.';
    }
    if (mb_strlen($password) < 10 || strlen($password) > 72) {
        $problems['password'] = 'Use 10 to 72 characters. A short sentence works well.';
    } elseif (in_array(mb_strtolower($password), $common, true) || mb_strtolower($password) === mb_strtolower($email)) {
        $problems['password'] = 'That password is too easy to guess. Choose another one.';
    }
    if ($password !== $again) {
        $problems['again'] = 'The two passwords are different.';
    }
    if ($problems) {
        return $problems;
    }
    try {
        run('INSERT INTO people (name, email, password, created) VALUES (?, ?, ?, ?)', [$name, mb_strtolower($email), password_hash($password, PASSWORD_DEFAULT), time()]);
    } catch (PDOException $error) {
        if (!str_starts_with((string) $error->getCode(), '23')) {
            throw $error;
        }
        return ['email' => 'An account with this address already exists. Sign in instead.'];
    }
    return [];
}
