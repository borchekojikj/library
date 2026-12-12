<?php

/** The form for a new book and for changing one. The cover beside it follows what is typed. */
function book_form(string $title, string $button, string $action, array $book, array $errors, array $authors, array $categories): void
{
    $names = [];
    foreach ($authors as $author) {
        $names[$author['id']] = "{$author['firstname']} {$author['lastname']}";
    }
    $photo = $book['photo'] ?? '';
    $own = str_starts_with($photo, 'cover:');
    $chosen = $own ? substr($photo, 6) : 'pink';
    $covers = plain_covers();
    // A book with a drawing of its own can keep it.
    if (!isset($covers[$chosen]) && isset(covers()[$chosen])) {
        $covers = [$chosen => covers()[$chosen]] + $covers;
    }

    page_start($title, 'books', true);
    ?>
<main class="inner page">
    <div><a class="back" href="<?= e(url('Admin-views/view-books.php')) ?>">All books</a><h1><?= e($title) ?></h1></div>
    <form class="two two--form" method="post" action="<?= e(url($action)) ?>" data-cover>
        <div class="panel form">
            <?= csrf_field() ?>
            <?= field('title', 'Title', $book['title'] ?? '', $errors, ['attributes' => 'maxlength="255" required']) ?>
            <div class="pair">
                <?= field('author_id', 'Author', $book['author_id'] ?? '', $errors, ['type' => 'select', 'choices' => ['' => 'Choose'] + $names, 'attributes' => 'required']) ?>
                <?= field('category_id', 'Category', $book['category_id'] ?? '', $errors, ['type' => 'select', 'choices' => ['' => 'Choose'] + array_column($categories, 'title', 'id'), 'attributes' => 'required']) ?>
                <?= field('publication_year', 'Published', $book['publication_year'] ?? '', $errors, ['type' => 'date', 'attributes' => 'max="' . date('Y-m-d') . '" required']) ?>
                <?= field('number_of_pages', 'Pages', $book['number_of_pages'] ?? '', $errors, ['type' => 'number', 'attributes' => 'min="1" max="100000" required']) ?>
            </div>
            <?= field('summary', 'What it is about', $book['summary'] ?? '', $errors, ['type' => 'textarea', 'hint' => 'At most 500 characters', 'attributes' => 'rows="6" maxlength="500" required']) ?>
            <?= field('photo', 'Link to a cover picture', $own ? '' : $photo, $errors, ['type' => 'url', 'hint' => 'Leave it empty and the book gets a cover like this one.', 'attributes' => 'maxlength="255" placeholder="https://"']) ?>
            <div class="row"><button type="submit" class="btn"><?= e($button) ?></button><a class="btn btn--link" href="<?= e(url('Admin-views/view-books.php')) ?>">Cancel</a></div>
        </div>
        <div class="preview">
            <?php foreach ($covers as $name => $cover) : ?>
                <div data-preview="<?= e($name) ?>"<?= $name === $chosen ? '' : ' hidden' ?>><?= cover(['title' => ($book['title'] ?? '') ?: 'Title', 'photo' => "cover:$name", 'firstname' => $names[$book['author_id'] ?? ''] ?? 'Author', 'lastname' => '']) ?></div>
            <?php endforeach ?>
            <fieldset class="colors"><legend>Cover without a picture</legend>
                <?php foreach ($covers as $name => $cover) : ?>
                    <label title="<?= e($cover[0]) ?>"><input type="radio" name="cover" value="<?= e($name) ?>"<?= $name === $chosen ? ' checked' : '' ?>><span class="sr"><?= e($cover[0]) ?></span><i style="background: <?= $cover[1] ?>"></i></label>
                <?php endforeach ?>
            </fieldset>
        </div>
    </form>
</main>
    <?php
    page_end();
}
