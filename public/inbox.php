<?php
require __DIR__ . '/../app/boot.php';
start_page();
$user = need_user();
$mails = require __DIR__ . '/../app/emails.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (field('do') === 'again') {
        run('DELETE FROM inbox WHERE person = ?', [$user['id']]);
        go('inbox.php');
    }
    $id = field('email');
    $verdict = field('verdict');
    // The first decision counts. Afterwards the explanation is visible, so changing it would prove nothing.
    if (isset($mails[$id]) && in_array($verdict, ['phishing', 'genuine'], true) && !row('SELECT 1 FROM inbox WHERE person = ? AND email = ?', [$user['id'], $id])) {
        run('INSERT INTO inbox (person, email, verdict, correct, at) VALUES (?, ?, ?, ?, ?)', [$user['id'], $id, $verdict, (int) (($verdict === 'phishing') === $mails[$id]['phishing']), time()]);
    }
    go('inbox.php?open=' . rawurlencode(isset($mails[$id]) ? $id : ''));
}
$judged = array_column(rows('SELECT email, verdict, correct FROM inbox WHERE person = ?', [$user['id']]), null, 'email');
$open = is_string($_GET['open'] ?? null) && isset($mails[$_GET['open']]) ? $_GET['open'] : array_key_first(array_diff_key($mails, $judged) ?: $mails);
$mail = $mails[$open];
top('Phishing inbox');
echo '<p class="lead">Decide whether each message is phishing or genuine. The links are only text.</p><div class="inbox"><ul>';
foreach ($mails as $id => $m) {
    $state = isset($judged[$id]) ? ($judged[$id]['correct'] ? 'Right' : 'Wrong') : 'Not judged';
    echo '<li><a href="inbox.php?open=', $id, '"', $id === $open ? ' aria-current="true"' : '', '><strong>', e($m['subject']), '</strong><span class="', strtolower(explode(' ', $state)[0]), '">', $state, '</span></a></li>';
}
echo '</ul><article><h2>', e($mail['subject']), '</h2><p class="from"><span class="muted">From</span> ', e($mail['from']), '</p><p>', e($mail['body']), '</p>', $mail['extra'] !== '' ? '<p><code>' . e($mail['extra']) . '</code></p>' : '';
if (isset($judged[$open])) {
    echo '<div class="answer ', $judged[$open]['correct'] ? 'good' : 'bad', '"><h3>', $judged[$open]['correct'] ? 'Right' : 'Wrong', '. This message is ', $mail['phishing'] ? 'phishing' : 'genuine', '.</h3><ul>';
    foreach ($mail['clues'] as $clue) {
        echo '<li>', e($clue), '</li>';
    }
    echo '</ul></div>';
} else {
    echo '<form method="post" class="row">', token_field(), '<input type="hidden" name="email" value="', $open, '"><button class="button" name="verdict" value="phishing">Phishing</button><button class="button" name="verdict" value="genuine">Genuine</button></form>';
}
echo '</article></div>';
if (count($judged) === count($mails)) {
    echo '<p>', array_sum(array_column($judged, 'correct')), ' of ', count($mails), ' judged correctly.</p><form method="post">', token_field(), '<input type="hidden" name="do" value="again"><button class="button">Start the inbox again</button></form>';
}
bottom();
