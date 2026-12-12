<?php

/** The form for a new author and for changing one. */
function author_form(string $title, string $button, string $action, array $author, array $errors): void
{
    page_start($title, 'authors', true);
    ?>
<main class="inner page narrow">
    <div><a class="back" href="<?= e(url('Admin-views/view-authors.php')) ?>">All authors</a><h1><?= e($title) ?></h1></div>
    <form class="panel form" method="post" action="<?= e(url($action)) ?>">
        <?= csrf_field() ?>
        <div class="pair">
            <?= field('firstname', 'First name', $author['firstname'] ?? '', $errors, ['attributes' => 'minlength="2" maxlength="255" required']) ?>
            <?= field('lastname', 'Last name', $author['lastname'] ?? '', $errors, ['attributes' => 'minlength="2" maxlength="255" required']) ?>
        </div>
        <?= field('biography', 'About the author', $author['biography'] ?? '', $errors, ['type' => 'textarea', 'hint' => '20 to 255 characters. Readers see it on the page of each book.', 'attributes' => 'rows="5" minlength="20" maxlength="255" required']) ?>
        <div class="row"><button type="submit" class="btn"><?= e($button) ?></button><a class="btn btn--link" href="<?= e(url('Admin-views/view-authors.php')) ?>">Cancel</a></div>
    </form>
</main>
    <?php
    page_end();
}
