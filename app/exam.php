<?php
// The exam is decided here. The browser never receives the right answers, and it cannot send a score.
declare(strict_types=1);

function bank(): array
{
    static $bank = null;
    return $bank ??= require __DIR__ . '/questions.php';
}

function open_attempt(int $person): ?array
{
    $attempt = row('SELECT * FROM attempts WHERE person = ? AND finished IS NULL ORDER BY id DESC LIMIT 1', [$person]);
    if ($attempt && time() > $attempt['started'] + EXAM_SECONDS + GRACE_SECONDS) {
        // The browser was closed. What was saved in time still counts.
        finish($attempt);
        return null;
    }
    return $attempt;
}

function begin(int $person): array
{
    if ($open = open_attempt($person)) {
        return $open;
    }
    $topics = [];
    foreach (bank() as $id => $q) {
        $topics[$q['topic']][] = $id;
    }
    $chosen = [];
    foreach ($topics as $ids) {
        shuffle($ids);
        array_push($chosen, ...array_slice($ids, 0, QUESTIONS_PER_TOPIC));
    }
    shuffle($chosen);
    run('INSERT INTO attempts (person, questions, started, total) VALUES (?, ?, ?, ?)', [$person, json_encode($chosen), time(), count($chosen)]);
    return row('SELECT * FROM attempts WHERE id = ?', [db()->lastInsertId()]);
}

function seconds_left(array $attempt): int
{
    return max(0, $attempt['started'] + EXAM_SECONDS - time());
}

/** Only questions of this attempt, and only choices that exist, are stored. */
function save_answer(array $attempt, string $question, string $choice): bool
{
    if ($attempt['finished'] || time() > $attempt['started'] + EXAM_SECONDS + GRACE_SECONDS || !in_array($question, json_decode($attempt['questions']), true) || !preg_match('/^[0-3]$/', $choice)) {
        return false;
    }
    db()->beginTransaction();
    run('DELETE FROM answers WHERE attempt = ? AND question = ?', [$attempt['id'], $question]);
    run('INSERT INTO answers (attempt, question, choice) VALUES (?, ?, ?)', [$attempt['id'], $question, (int) $choice]);
    db()->commit();
    return true;
}

function answers(array $attempt): array
{
    return array_column(rows('SELECT question, choice FROM answers WHERE attempt = ?', [$attempt['id']]), 'choice', 'question');
}

function finish(array $attempt): void
{
    $given = answers($attempt);
    $score = 0;
    foreach (json_decode($attempt['questions']) as $id) {
        $score += (int) (isset($given[$id]) && (int) $given[$id] === bank()[$id]['right']);
    }
    $code = percent($score, (int) $attempt['total']) >= PASS_MARK ? strtoupper(bin2hex(random_bytes(8))) : null;
    run('UPDATE attempts SET finished = ?, score = ?, code = ? WHERE id = ? AND finished IS NULL', [min(time(), $attempt['started'] + EXAM_SECONDS), $score, $code, $attempt['id']]);
}

function percent(int $part, int $whole): int
{
    return $whole ? (int) round($part / $whole * 100) : 0;
}

/** Right answers and totals for each topic, over one or many attempts. */
function by_topic(array $attempts): array
{
    $topics = [];
    foreach ($attempts as $attempt) {
        $given = answers($attempt);
        foreach (json_decode($attempt['questions']) as $id) {
            $q = bank()[$id];
            $topics[$q['topic']] ??= ['right' => 0, 'total' => 0];
            $topics[$q['topic']]['total']++;
            $topics[$q['topic']]['right'] += (int) (isset($given[$id]) && (int) $given[$id] === $q['right']);
        }
    }
    uasort($topics, fn ($a, $b) => percent($a['right'], $a['total']) <=> percent($b['right'], $b['total']));
    return $topics;
}

function topic_table(array $topics): string
{
    $html = '<table><thead><tr><th>Topic</th><th class="n">Right</th><th>Result</th></tr></thead><tbody>';
    foreach ($topics as $name => $t) {
        $p = percent($t['right'], $t['total']);
        $html .= '<tr><td>' . e($name) . '</td><td class="n">' . $t['right'] . ' of ' . $t['total'] . '</td><td><progress max="100" value="' . $p . '">' . $p . '%</progress> ' . $p . '%</td></tr>';
    }
    return $html . '</tbody></table>';
}
