<?php

require_once './Autoload.php';

$userId = user_id();
$books = Book::fetchBooks($connObj);
$notes = $userId ? Note::countByBook($userId, $connObj) : [];
$comments = $userId ? Comment::fetchCommentsForUser($userId, $connObj) : [];

// The categories that are switched on are part of the address, so a list can be shared and the back button works.
$categories = array_values(array_unique(array_column($books, 'category')));
sort($categories);
$picked = array_values(array_intersect($categories, array_filter((array) ($_GET['category'] ?? []), 'is_string')));
$shown = $picked ? array_filter($books, fn ($book) => in_array($book['category'], $picked, true)) : $books;

// On top lies the book this reader wrote in last, or the first one.
$byId = array_column($books, null, 'id');
$lastBook = $userId ? Note::lastBookId($userId, $connObj) : null;
$open = $byId[$lastBook] ?? ($books[0] ?? null);
$openNotes = $open && isset($notes[$open['id']]) ? array_slice(Note::fetchUserNotes($open['id'], $userId, $connObj), -2) : [];

$filter = fn (array $names) => url('index.php') . ($names ? '?' . http_build_query(['category' => array_values($names)]) : '') . '#books';

page_start('Books', 'index');
?>
<main>
    <section class="hero">
        <div class="inner">
            <div class="hero__text">
                <h1>A library you can write in</h1>
                <p class="lead">Keep private notes in every book. A folded corner shows where you left them.</p>
                <?php if (!$userId) : ?>
                    <a class="btn" href="<?= e(url('register.php')) ?>">Sign up and start a note</a>
                <?php elseif ($open) : ?>
                    <a class="btn" href="<?= e(url("book-display.php?id={$open['id']}")) ?>">Open <?= e(shorten($open['title'], 40)) ?></a>
                <?php endif ?>
            </div>
            <?php if ($open) : ?>
                <div class="hero__book">
                    <a href="<?= e(url("book-display.php?id={$open['id']}")) ?>" tabindex="-1" aria-hidden="true"><?= cover($open, $openNotes || !$userId) ?></a>
                    <?php if ($openNotes) : ?>
                        <div class="margin"><?php foreach ($openNotes as $note) : ?><p><?= e($note['note']) ?></p><?php endforeach ?><span>Your notes</span></div>
                    <?php else : ?>
                        <div class="margin"><p><?= e(shorten($open['summary'], 120)) ?></p></div>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>
    </section>

    <section class="inner page" id="books" aria-labelledby="count">
        <div class="head">
            <h2 id="count"><?= plural(count($shown), 'book', 'books') ?></h2>
            <nav class="chips" aria-label="Categories">
                <a class="chip" href="<?= e($filter([])) ?>"<?= $picked ? '' : ' aria-current="true"' ?>>All</a>
                <?php foreach ($categories as $category) : $on = in_array($category, $picked, true) ?>
                    <a class="chip" href="<?= e($filter($on ? array_diff($picked, [$category]) : [...$picked, $category])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= e($category) ?></a>
                <?php endforeach ?>
            </nav>
        </div>
        <?php if (!$shown) : ?>
            <p class="empty">There are no books here yet.</p>
        <?php endif ?>
        <div class="shelf">
            <?php foreach ($shown as $book) : $count = $notes[$book['id']] ?? 0; $comment = $comments[$book['id']] ?? null ?>
                <a class="book" href="<?= e(url("book-display.php?id={$book['id']}")) ?>">
                    <?= cover($book, $count > 0) ?>
                    <span class="book__line"><span class="muted"><?= e($book['category']) ?></span><?php if ($count) : ?><strong><?= plural($count, 'note', 'notes') ?></strong><?php endif ?></span>
                    <?php if ($comment === Comment::WAITING || $comment === Comment::DECLINED) : ?><strong class="book__line"><?= $comment === Comment::WAITING ? 'Your comment is waiting' : 'Your comment was declined' ?></strong><?php endif ?>
                </a>
            <?php endforeach ?>
        </div>
    </section>
</main>
<?php page_end();
