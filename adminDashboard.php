<?php

require_once './Autoload.php';
require_admin();

$views = ['waiting' => [Comment::WAITING, 'Waiting'], 'approved' => [Comment::APPROVED, 'Approved'], 'declined' => [Comment::DECLINED, 'Declined']];
$show = isset($views[$_GET['show'] ?? '']) ? $_GET['show'] : 'waiting';
$comments = Comment::fetchComments($views[$show][0], $connObj);
$count = count($comments);

page_start('Comments', 'comments', true);
?>
<main class="inner page">
    <div class="head">
        <h1><?= $show === 'waiting' ? ($count ? plural($count, 'comment', 'comments') . ' to read' : 'No comments waiting') : $views[$show][1] . ' comments' ?></h1>
        <nav class="chips" aria-label="Which comments">
            <?php foreach ($views as $name => [, $label]) : ?>
                <a class="chip" href="<?= e(url('adminDashboard.php' . ($name === 'waiting' ? '' : "?show=$name"))) ?>"<?= $name === $show ? ' aria-current="true"' : '' ?>><?= $label ?></a>
            <?php endforeach ?>
        </nav>
    </div>
    <?php if (!$comments) : ?>
        <p class="empty"><?= $show === 'waiting' ? 'You have read them all.' : 'There are none.' ?></p>
    <?php endif ?>
    <div class="cards">
        <?php foreach ($comments as $comment) : ?>
            <article class="card">
                <div>
                    <p class="card__text"><?= e($comment['comment_text']) ?></p>
                    <p class="muted"><?= e($comment['username']) ?> about <a href="<?= e(url("book-display.php?id={$comment['book_id']}")) ?>"><?= e($comment['title']) ?></a>, <?= e(nice_date($comment['date'])) ?></p>
                </div>
                <div class="row">
                    <?php if ($show !== 'approved') : ?><?= action_button('Comment-CRUD/aprove-comment.php', 'Approve', ['id' => $comment['id'], 'show' => $show], 'btn') ?><?php endif ?>
                    <?php if ($show !== 'declined') : ?><?= action_button('Comment-CRUD/decline-comment.php', 'Decline', ['id' => $comment['id'], 'show' => $show]) ?><?php endif ?>
                </div>
            </article>
        <?php endforeach ?>
    </div>
</main>
<?php page_end();
