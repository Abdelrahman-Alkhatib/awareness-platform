<?php
require __DIR__ . '/../app/boot.php';
start_page();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', ['expires' => 1, 'path' => '/']);
}
go('index.php');
