<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/exam.php';
start_page();
$user = need_user();
open_attempt((int) $user['id']);
$done = rows('SELECT * FROM attempts WHERE person = ? AND finished IS NOT NULL ORDER BY id DESC', [$user['id']]);
top('My results');
if (!$done) {
    echo '<p>You have not finished an exam yet.</p><p><a class="button go" href="exam.php">Start the exam</a></p>';
} else {
    echo '<div class="scroll"><table><thead><tr><th>Date</th><th class="n">Score</th><th>Result</th><th>Details</th></tr></thead><tbody>';
    foreach ($done as $a) {
        $p = percent((int) $a['score'], (int) $a['total']);
        echo '<tr><td>', date('j M Y, H:i', (int) $a['finished']), '</td><td class="n">', $p, '%</td><td>', $p >= PASS_MARK ? 'Passed' : 'Not passed', '</td><td><a href="result.php?id=', (int) $a['id'], '">Open</a></td></tr>';
    }
    echo '</tbody></table></div><h2>All attempts together, weakest topic first</h2>', topic_table(by_topic($done));
}
?>
<h2>Your data</h2>
<p>This site keeps your name, email, answers and results. Deleting your account removes all of it at once.</p>
<p><a class="button" href="delete.php">Delete my account</a></p>
<?php bottom();
