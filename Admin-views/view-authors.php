<?php

require_once '../Autoload.php';
require_admin();

$authors = Author::fetchAuthors($connObj);

page_start('Authors', 'authors', true);
?>
<main class="inner page">
    <div class="head"><h1>Authors</h1><a class="btn" href="<?= e(url('Author-CRUD/add-author.php')) ?>">Add an author</a></div>
    <?php if (!$authors) : ?><p class="empty">There are no authors yet.</p><?php endif ?>
    <div class="table"<?= $authors ? '' : ' hidden' ?>>
        <table>
            <thead><tr><th scope="col">Name</th><th scope="col">About</th><th scope="col" class="r">Books</th><th scope="col"><span class="sr">Change</span></th></tr></thead>
            <tbody>
                <?php foreach ($authors as $author) : $name = "{$author['firstname']} {$author['lastname']}" ?>
                    <tr>
                        <th scope="row"><strong><?= e($name) ?></strong></th>
                        <td class="long"><?= e($author['biography']) ?></td>
                        <td class="r"><?= (int) $author['books'] ?></td>
                        <td><span class="row row--end"><a class="btn btn--link" href="<?= e(url("Author-CRUD/edit-author.php?id={$author['id']}")) ?>" aria-label="Edit <?= e($name) ?>">Edit</a><?= action_button('Author-CRUD/delete-author.php', 'Delete', ['id' => $author['id']], 'btn btn--red', "Delete $name?" . ($author['books'] ? ' Readers will no longer see ' . plural((int) $author['books'], 'book', 'books') . ' by this author.' : ''), "Delete $name") ?></span></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</main>
<?php page_end();
