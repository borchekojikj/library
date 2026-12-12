<?php

require_once '../Autoload.php';
require_admin();

$books = Book::fetchBooks($connObj, true);

page_start('Books', 'books', true);
?>
<main class="inner page">
    <div class="head"><h1>Books</h1><a class="btn" href="<?= e(url('Book-CRUD/add-book.php')) ?>">Add a book</a></div>
    <?php if (!$books) : ?><p class="empty">There are no books yet.</p><?php endif ?>
    <div class="table"<?= $books ? '' : ' hidden' ?>>
        <table>
            <thead><tr><th scope="col">Title</th><th scope="col">Author</th><th scope="col">Category</th><th scope="col" class="r">Year</th><th scope="col" class="r">Pages</th><th scope="col"><span class="sr">Change</span></th></tr></thead>
            <tbody>
                <?php foreach ($books as $book) : $name = e($book['title']) ?>
                    <tr>
                        <th scope="row"><span class="titled"><?= cover($book) ?><span><a href="<?= e(url("book-display.php?id={$book['id']}")) ?>"><?= $name ?></a><?php if ($book['hidden']) : ?><small>Hidden, its author or category was deleted</small><?php endif ?></span></span></th>
                        <td><?= e("{$book['firstname']} {$book['lastname']}") ?></td>
                        <td><?= e($book['category']) ?></td>
                        <td class="r"><?= e(substr($book['publication_year'], 0, 4)) ?></td>
                        <td class="r"><?= (int) $book['number_of_pages'] ?></td>
                        <td><span class="row row--end"><a class="btn btn--link" href="<?= e(url("Book-CRUD/edit-book.php?id={$book['id']}")) ?>" aria-label="Edit <?= $name ?>">Edit</a><?= action_button('Book-CRUD/delete-book.php', 'Delete', ['id' => $book['id']], 'btn btn--red', "Delete {$book['title']}? All notes and comments of readers in this book are deleted too.", "Delete {$book['title']}") ?></span></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</main>
<?php page_end();
