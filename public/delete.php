<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/accounts.php';
start_page();
$user = need_user();
$problem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (locked($user['email'])) {
        $problem = 'Too many attempts. Wait 15 minutes and try again.';
    } elseif (check_password($user['email'], is_string($_POST['password'] ?? null) ? $_POST['password'] : '')) {
        run('DELETE FROM people WHERE id = ?', [$user['id']]);
        $_SESSION = [];
        session_destroy();
        go('index.php');
    } else {
        $problem = 'That password is not right.';
    }
}
top('Delete my account');
?>
<p>Your account, answers, results and certificates will be removed. This cannot be undone.</p>
<form method="post" class="narrow"><?= token_field() ?><?= $problem ? '<p class="problem" role="alert">' . e($problem) . '</p>' : '' ?>
  <label for="password">Enter your password to confirm</label><input id="password" name="password" type="password" autocomplete="current-password" required>
  <button class="button danger">Delete my account</button></form>
<?php bottom();
