<?php

require_once './Autoload.php';

$userId = user_id();
$bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$book = Book::fetchBookWithId($bookId, $connObj);

if (!$book || ($book['hidden'] && !is_admin())) {
    stop(404, 'This book is not here', 'It may have been removed from the library.');
}

$notes = $userId ? Note::fetchUserNotes($bookId, $userId, $connObj) : [];
$comments = Comment::fetchCommentsForBook($bookId, $userId, $connObj);
$hasComment = $userId && Comment::checkIfAuthorHasComment($bookId, $userId, $connObj);
$noteForm = form_state('note');
$commentForm = form_state('comment');

page_start($book['title']);
?>
<main>
    <section class="opened">
        <div class="inner">
            <a class="back" href="<?= e(url('index.php')) ?>#books">All books</a>
            <div class="opened__book">
                <?= cover($book, (bool) $notes) ?>
                <div>
                    <h1><?= e($book['title']) ?></h1>
                    <p class="opened__author"><?= e("{$book['firstname']} {$book['lastname']}") ?></p>
                    <p><?= e($book['category']) ?>, <?= plural((int) $book['number_of_pages'], 'page', 'pages') ?>, published in <?= e(substr($book['publication_year'], 0, 4)) ?></p>
                    <?php if (is_admin()) : ?><p><a href="<?= e(url("Book-CRUD/edit-book.php?id=$bookId")) ?>">Edit this book</a><?= $book['hidden'] ? ' It is hidden from readers.' : '' ?></p><?php endif ?>
                </div>
            </div>
        </div>
    </section>

    <div class="inner page two">
        <div class="stack">
            <section aria-labelledby="about"><h2 id="about">What it is about</h2><p class="read"><?= e($book['summary']) ?></p></section>
            <section aria-labelledby="author"><h2 id="author">About the author</h2><p class="read"><?= e($book['biography']) ?></p></section>
            <section id="comments" aria-labelledby="comments-title">
                <h2 id="comments-title">Comments</h2>
                <?php if (!$comments) : ?><p class="muted">Nobody has written one yet.</p><?php endif ?>
                <?php foreach ($comments as $comment) : $mine = (int) $comment['user_id'] === $userId ?>
                    <article class="said">
                        <p><?= e($comment['comment_text']) ?></p>
                        <span class="muted"><?= $mine ? 'You' : e($comment['username']) ?>, <?= e(nice_date($comment['date'])) ?><?php if ($mine && (int) $comment['status'] === Comment::WAITING) : ?>. Others can read it once an admin has approved it.<?php elseif ($mine && (int) $comment['status'] === Comment::DECLINED) : ?>. An admin declined it, so only you can see it.<?php endif ?></span>
                        <?php if ($mine) : ?><?= action_button('Comment-CRUD/delete-comment.php', 'Delete', ['id' => $comment['id'], 'bookId' => $bookId], 'btn btn--red', 'Delete your comment?') ?><?php endif ?>
                    </article>
                <?php endforeach ?>
                <?php if (!$userId) : ?>
                    <p class="panel"><a href="<?= e(url("login.php?book=$bookId")) ?>">Log in</a> to write a comment.</p>
                <?php elseif (!$hasComment) : ?>
                    <form class="panel form" method="post" action="<?= e(url('Comment-CRUD/post-comment.php')) ?>">
                        <?= csrf_field() ?><input type="hidden" name="bookId" value="<?= $bookId ?>">
                        <?= field('comment', 'Your comment', $commentForm['data']['comment'] ?? '', $commentForm['errors'], ['type' => 'textarea', 'attributes' => 'rows="3" maxlength="255" required']) ?>
                        <div class="row"><button type="submit" class="btn">Post comment</button><span class="muted">One per book. An admin reads it first.</span></div>
                    </form>
                <?php endif ?>
            </section>
        </div>

        <section class="notes" id="notes" aria-labelledby="notes-title">
            <div><h2 id="notes-title">Your notes</h2><p class="muted">Only you can read these.</p></div>
            <?php foreach ($notes as $note) : $failed = ($noteForm['data']['id'] ?? null) === (int) $note['id'] ?>
                <article class="note">
                    <p><?= e($note['note']) ?></p>
                    <div class="row">
                        <details<?= $failed ? ' open' : '' ?>>
                            <summary class="btn btn--link">Edit</summary>
                            <form class="form" method="post" action="<?= e(url('Note-CRUD/edit-note.php')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $note['id'] ?>"><input type="hidden" name="bookId" value="<?= $bookId ?>">
                                <?= field('note', 'Change your note', $failed ? $noteForm['data']['note'] : $note['note'], $failed ? $noteForm['errors'] : [], ['type' => 'textarea', 'id' => "note{$note['id']}-", 'attributes' => 'rows="3" maxlength="255" required']) ?>
                                <button type="submit" class="btn">Save note</button>
                            </form>
                        </details>
                        <?= action_button('Note-CRUD/delete-note.php', 'Delete', ['id' => $note['id'], 'bookId' => $bookId], 'btn btn--red', 'Delete this note?') ?>
                    </div>
                </article>
            <?php endforeach ?>
            <?php if ($userId) : $new = !isset($noteForm['data']['id']) ?>
                <form class="note form" method="post" action="<?= e(url('Note-CRUD/save-note.php')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="bookId" value="<?= $bookId ?>">
                    <?= field('note', 'New note', $new ? ($noteForm['data']['note'] ?? '') : '', $new ? $noteForm['errors'] : [], ['type' => 'textarea', 'attributes' => 'rows="3" maxlength="255" required']) ?>
                    <button type="submit" class="btn">Save note</button>
                </form>
            <?php else : ?>
                <p class="note"><a href="<?= e(url("login.php?book=$bookId")) ?>">Log in</a> to keep notes in this book.</p>
            <?php endif ?>
        </section>
    </div>
</main>
<?php page_end();
