<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/exam.php';
start_page();
$user = need_user();
$open = open_attempt((int) $user['id']);
$done = rows('SELECT * FROM attempts WHERE person = ? AND finished IS NOT NULL ORDER BY id DESC', [$user['id']]);
$inbox = row('SELECT COUNT(*) AS n, COALESCE(SUM(correct), 0) AS good FROM inbox WHERE person = ?', [$user['id']]);
$best = $done ? max(array_map(fn ($a) => percent((int) $a['score'], (int) $a['total']), $done)) : null;
$weak = $done ? array_key_first(by_topic($done)) : null;
top('Welcome, ' . $user['name']);
?>
<dl class="facts">
  <div><dt>Best exam result</dt><dd class="big"><?= $best === null ? 'None yet' : $best . '%' ?></dd></div>
  <div><dt>Emails judged correctly</dt><dd class="big"><?= (int) $inbox['good'] ?> of <?= (int) $inbox['n'] ?></dd></div>
  <div><dt>Topic to practise</dt><dd class="big"><?= e($weak ?? 'Take the exam first') ?></dd></div>
</dl>
<p class="row"><a class="button go" href="exam.php"><?= $open ? 'Continue your exam' : 'Start the exam' ?></a><a class="button" href="inbox.php">Open the phishing inbox</a></p>
<?php bottom();
