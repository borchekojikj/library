<?php

require_once './Autoload.php';

$book = filter_input(INPUT_GET, 'book', FILTER_VALIDATE_INT) ?: null;
if (user_id()) {
    redirect('index.php');
}
$form = form_state('signup');

door_start('Sign up');
?>
<form class="form" method="post" action="<?= e(url('Process-login-signup/process-signup.php')) ?>">
    <?= csrf_field() ?><?php if ($book) : ?><input type="hidden" name="book" value="<?= $book ?>"><?php endif ?>
    <h1>Sign up</h1>
    <?= field('username', 'Username', $form['data']['username'] ?? '', $form['errors'], ['hint' => 'At least 5 letters or numbers, without spaces. Others see it next to your comments.', 'attributes' => 'autocomplete="username" minlength="5" maxlength="50" required autofocus']) ?>
    <?= field('password', 'Password', '', $form['errors'], ['type' => 'password', 'hint' => 'At least 8 characters, with a capital letter and a sign such as ! or ?', 'attributes' => 'autocomplete="new-password" minlength="8" required']) ?>
    <button type="submit" class="btn">Sign up</button>
    <p>You have an account? <a href="<?= e(url('login.php' . ($book ? "?book=$book" : ''))) ?>"><strong>Log in</strong></a></p>
</form>
<?php door_end();
