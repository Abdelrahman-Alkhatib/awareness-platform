<?php
require __DIR__ . '/../app/boot.php';
start_page();
if (user()) {
    go('dashboard.php');
}
top('Can you spot what an attacker hopes you miss?');
?>
<p class="lead">Take a 30-minute exam on six topics, judge eight emails, and see why each answer is right.</p>
<p class="row"><a class="button go" href="register.php">Create account</a><a class="button" href="login.php">Sign in</a><a class="button" href="verify.php">Check a certificate</a></p>
<dl class="facts">
  <div><dt>Exam</dt><dd>18 questions, chosen at random from 30. You pass with <?= PASS_MARK ?>%.</dd></div>
  <div><dt>Phishing inbox</dt><dd>Eight messages. Some are genuine, because trusting nothing is not the goal.</dd></div>
  <div><dt>Results</dt><dd>Your weakest topic comes first, with an explanation for every question.</dd></div>
</dl>
<?php bottom();
