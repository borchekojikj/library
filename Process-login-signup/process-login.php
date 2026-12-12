<?php

require_once '../Autoload.php';
require_post();

$username = input('username');
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$book = ctype_digit(input('book')) ? (int) input('book') : null;
$user = User::authenticate($username, $password, $connObj);

if (!$user) {
    form_failed('login', 'login.php' . ($book ? "?book=$book" : ''), ['password' => 'This username and password do not belong together.'], ['username' => $username]);
}

User::logIn((int) $user['id'], $user['username'], (int) $user['role'] === 1);
redirect($book ? "book-display.php?id=$book" : 'index.php');
