<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/exam.php';
start_page();
$user = need_user();
$attempt = open_attempt((int) $user['id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = field('do');
    if ($do === 'begin') {
        begin((int) $user['id']);
        go('exam.php');
    }
    if ($do === 'save') {
        $saved = $attempt && save_answer($attempt, field('question'), field('choice'));
        http_response_code($saved ? 200 : 409);
        header('Content-Type: application/json');
        exit(json_encode(['saved' => $saved]));
    }
    if ($do === 'finish' && $attempt) {
        // Answers are sent again with the form, so the exam also works when scripts are blocked.
        foreach (json_decode($attempt['questions']) as $id) {
            if (is_string($_POST[$id] ?? null)) {
                save_answer($attempt, $id, $_POST[$id]);
            }
        }
        finish($attempt);
        go('result.php?id=' . $attempt['id']);
    }
    go('exam.php');
}
if (!$attempt) {
    top('Security awareness exam');
    echo '<p class="lead">18 questions in 30 minutes. The clock keeps running if you close the page, and your answers are saved as you choose them.</p><form method="post">', token_field(), '<input type="hidden" name="do" value="begin"><button class="button go">Start the exam</button></form>';
    bottom();
    exit;
}
$given = answers($attempt);
top('Security awareness exam', 'exam.js');
?>
<form method="post" id="exam" data-left="<?= seconds_left($attempt) ?>">
  <?= token_field() ?><input type="hidden" name="do" value="finish">
  <div class="status"><p id="clock"><?= (int) ceil(seconds_left($attempt) / 60) ?> minutes left</p><p id="count"><?= count($given) ?> of <?= (int) $attempt['total'] ?> answered</p><p id="saved" role="status"></p></div>
<?php foreach (json_decode($attempt['questions']) as $n => $id):
    $q = bank()[$id]; ?>
  <fieldset><legend><span class="muted">Question <?= $n + 1 ?>, <?= e($q['topic']) ?></span><?= e($q['text']) ?></legend>
<?php foreach ($q['choices'] as $c => $text): ?>
    <label class="choice"><input type="radio" name="<?= e($id) ?>" value="<?= $c ?>"<?= isset($given[$id]) && (int) $given[$id] === $c ? ' checked' : '' ?>> <?= e($text) ?></label>
<?php endforeach; ?>
  </fieldset>
<?php endforeach; ?>
  <button class="button go">Finish the exam</button>
</form>
<?php bottom();
