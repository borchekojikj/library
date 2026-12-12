<?php

/** The top of every page. $here names the link that is open. */
function page_start(string $title, string $here = '', bool $desk = false): void
{
    global $connObj;
    $links = $desk
        ? ['comments' => ['adminDashboard.php', 'Comments'], 'books' => ['Admin-views/view-books.php', 'Books'], 'authors' => ['Admin-views/view-authors.php', 'Authors'], 'categories' => ['Admin-views/view-categories.php', 'Categories']]
        : ['index' => ['index.php', 'Books']] + (is_admin() ? ['desk' => ['adminDashboard.php', 'Admin']] : []);
    $waiting = is_admin() ? Comment::countWaiting($connObj) : 0;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Dogear</title>
    <link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('style.css')) ?>?v=<?= filemtime(dirname(__DIR__) . '/style.css') ?>">
    <script src="<?= e(url('Javascript/app.js')) ?>?v=<?= filemtime(dirname(__DIR__) . '/Javascript/app.js') ?>" defer></script>
</head>
<body>
    <header class="top">
        <div class="inner">
            <a class="logo" href="<?= e(url('index.php')) ?>"><svg width="23" height="30" viewBox="0 0 25 32" aria-hidden="true"><path d="M0 0h15l10 10v22H0z" fill="#0b5d3f"/><path d="M15 0v10h10z" fill="#cfe8da"/></svg>dogear</a>
            <nav aria-label="Main">
                <?php foreach ($links as $name => [$path, $label]) : ?>
                    <a href="<?= e(url($path)) ?>"<?= $name === $here ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($waiting && in_array($name, ['comments', 'desk'])) : ?><span class="badge"><?= $waiting ?><span class="sr"> waiting</span></span><?php endif ?></a>
                <?php endforeach ?>
            </nav>
            <div class="who">
                <?php if (user_id()) : ?>
                    <?php if ($desk) : ?><a href="<?= e(url('index.php')) ?>">See the library</a><?php else : ?><span><?= e($_SESSION['username']) ?></span><?php endif ?>
                    <?= action_button('logout.php', 'Log out', [], 'btn btn--link') ?>
                <?php else : ?>
                    <a href="<?= e(url('login.php')) ?>">Log in</a>
                    <a class="btn" href="<?= e(url('register.php')) ?>">Sign up</a>
                <?php endif ?>
            </div>
        </div>
    </header>
    <?php if (isset($_SESSION['message'])) : ?>
        <p class="message" role="status"><span class="inner"><?= e($_SESSION['message']) ?></span></p>
        <?php unset($_SESSION['message']) ?>
    <?php endif ?>
    <?php
}

function page_end(): void
{
    echo "</body>\n</html>\n";
}

/** Log in and sign up share the big folded page. */
function door_start(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Dogear</title>
    <link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('style.css')) ?>?v=<?= filemtime(dirname(__DIR__) . '/style.css') ?>">
</head>
<body>
    <main class="door">
        <a class="door__page" href="<?= e(url('index.php')) ?>" aria-label="Dogear, see all books"><span class="door__name">dogear</span><span class="door__line">A library you can write in.</span></a>
        <div class="door__form">
    <?php
    if (isset($_SESSION['message'])) {
        echo '<p class="notice" role="status">' . e($_SESSION['message']) . '</p>';
        unset($_SESSION['message']);
    }
}

function door_end(): void
{
    echo "</div></main>\n</body>\n</html>\n";
}
