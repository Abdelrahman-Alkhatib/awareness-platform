<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/accounts.php';
start_page();
$problem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = field('email');
    if (locked($email)) {
        http_response_code(429);
        $problem = 'Too many attempts. Wait 15 minutes and try again.';
    } elseif ($id = check_password($email, is_string($_POST['password'] ?? null) ? $_POST['password'] : '')) {
        sign_in($id);
        go('dashboard.php');
    } else {
        // The same words for a wrong address and a wrong password, so this page does not reveal who has an account.
        $problem = 'The email or the password is not right.';
    }
}
top('Sign in');
?>
<form method="post" class="narrow">
  <?= token_field() ?>
  <?= $problem ? '<p class="problem" role="alert">' . e($problem) . '</p>' : '' ?>
  <label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= e(field('email')) ?>">
  <label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required>
  <button class="button go">Sign in</button>
</form>
<?php bottom();
