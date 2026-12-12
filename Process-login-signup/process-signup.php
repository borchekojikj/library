<?php

require_once '../Autoload.php';
require_post();

$username = input('username');
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$book = ctype_digit(input('book')) ? (int) input('book') : null;
$errors = [];

if (!preg_match('/^[\p{L}\p{N}._-]{5,50}$/u', $username)) {
    $errors['username'] = 'Use 5 to 50 letters, numbers, dots or dashes, without spaces.';
} elseif (User::exists($username, $connObj)) {
    $errors['username'] = 'Someone has this name already.';
}
if (mb_strlen($password) < 8 || !preg_match('/\p{Lu}/u', $password) || !preg_match('/[^\p{L}\p{N}]/u', $password)) {
    $errors['password'] = 'Use at least 8 characters, with a capital letter and a sign such as ! or ?';
} elseif (strlen($password) > 72) {
    $errors['password'] = 'Use at most 72 characters.';
}

if ($errors) {
    form_failed('signup', 'register.php' . ($book ? "?book=$book" : ''), $errors, ['username' => $username]);
}

User::logIn(User::saveUserToDatabase($username, $password, $connObj), $username, false);
redirect($book ? "book-display.php?id=$book" : 'index.php', "Welcome, $username. Open a book and write your first note.");
