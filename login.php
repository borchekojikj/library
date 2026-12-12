<?php

require_once './Autoload.php';

// After logging in the reader goes back to the book they came from.
$book = filter_input(INPUT_GET, 'book', FILTER_VALIDATE_INT) ?: null;
$after = $book ? "book-display.php?id=$book" : 'index.php';
if (user_id()) {
    redirect($after);
}
$form = form_state('login');

door_start('Log in');
?>
<form class="form" method="post" action="<?= e(url('Process-login-signup/process-login.php')) ?>">
    <?= csrf_field() ?><?php if ($book) : ?><input type="hidden" name="book" value="<?= $book ?>"><?php endif ?>
    <h1>Log in</h1>
    <?= field('username', 'Username', $form['data']['username'] ?? '', $form['errors'], ['attributes' => 'autocomplete="username" required autofocus']) ?>
    <?= field('password', 'Password', '', $form['errors'], ['type' => 'password', 'attributes' => 'autocomplete="current-password" required']) ?>
    <button type="submit" class="btn">Log in</button>
    <p>New here? <a href="<?= e(url('register.php' . ($book ? "?book=$book" : ''))) ?>"><strong>Sign up</strong></a></p>
</form>
<?php door_end();
