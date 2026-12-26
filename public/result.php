<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/exam.php';
start_page();
$user = need_user();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
// The person is part of the question to the database, so nobody can open another person's result by changing the number.
$attempt = row('SELECT * FROM attempts WHERE id = ? AND person = ? AND finished IS NOT NULL', [$id, $user['id']]) ?? stop(404, 'No such result', 'This result does not exist, or it is not yours.');
$given = answers($attempt);
$score = percent((int) $attempt['score'], (int) $attempt['total']);
top($score . '%, ' . ($score >= PASS_MARK ? 'passed' : 'not passed yet'));
?>
<p class="lead"><?= (int) $attempt['score'] ?> of <?= (int) $attempt['total'] ?> right. <?= $score >= PASS_MARK ? 'You reached the pass mark of ' . PASS_MARK . '%.' : 'You need ' . PASS_MARK . '%. Read the explanations below, then try again.' ?></p>
<p class="row"><?= $attempt['code'] ? '<a class="button go" href="certificate.php?id=' . (int) $attempt['id'] . '">Open your certificate</a>' : '' ?><a class="button" href="reports.php">All results</a></p>
<h2>Weakest topic first</h2>
<?= topic_table(by_topic([$attempt])) ?>
<h2>Every question</h2>
<ol class="review">
<?php foreach (json_decode($attempt['questions']) as $qid):
    $q = bank()[$qid];
    $mine = $given[$qid] ?? null;
    $good = $mine !== null && (int) $mine === $q['right']; ?>
  <li class="<?= $good ? 'good' : 'bad' ?>"><h3><?= e($q['text']) ?></h3>
    <p><strong><?= $good ? 'Right' : 'Wrong' ?></strong> You chose: <?= e($mine === null ? 'nothing' : $q['choices'][$mine]) ?></p>
    <?= $good ? '' : '<p>Right answer: ' . e($q['choices'][$q['right']]) . '</p>' ?>
    <p class="muted"><?= e($q['why']) ?></p></li>
<?php endforeach; ?>
</ol>
<?php bottom();
