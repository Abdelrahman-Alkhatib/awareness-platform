<?php
require __DIR__ . '/../app/boot.php';
require __DIR__ . '/../app/accounts.php';
start_page();
$problems = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $problems = create_account(field('name'), field('email'), $password, is_string($_POST['again'] ?? null) ? $_POST['again'] : '');
    if (!$problems) {
        sign_in((int) row('SELECT id FROM people WHERE email = ?', [mb_strtolower(field('email'))])['id']);
        go('dashboard.php');
    }
}
top('Create account');
echo '<form method="post" class="narrow" novalidate>', token_field();
foreach (['name' => ['Name', 'text', 'name'], 'email' => ['Email', 'email', 'email'], 'password' => ['Password, at least 10 characters', 'password', 'new-password'], 'again' => ['Password again', 'password', 'new-password']] as $id => [$label, $type, $auto]) {
    $bad = isset($problems[$id]);
    echo '<label for="', $id, '">', $label, '</label><input id="', $id, '" name="', $id, '" type="', $type, '" autocomplete="', $auto, '" required', $type === 'password' ? '' : ' value="' . e(field($id)) . '"', $bad ? ' aria-invalid="true" aria-describedby="' . $id . '-problem"' : '', '>';
    echo $bad ? '<p class="problem" id="' . $id . '-problem">' . e($problems[$id]) . '</p>' : '';
}
echo '<button class="button go">Create account</button></form>';
bottom();
