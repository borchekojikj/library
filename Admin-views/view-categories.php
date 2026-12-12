<?php

require_once '../Autoload.php';
require_admin();

$categories = Category::fetchCategories($connObj);
$form = form_state('category');
$failedId = $form['data']['id'] ?? null;

page_start('Categories', 'categories', true);
?>
<main class="inner page">
    <h1>Categories</h1>
    <form class="panel inline-form" method="post" action="<?= e(url('Category-CRUD/add-category.php')) ?>">
        <?= csrf_field() ?>
        <?= field('title', 'New category', $failedId ? '' : ($form['data']['title'] ?? ''), $failedId ? [] : $form['errors'], ['attributes' => 'minlength="3" maxlength="50" required']) ?>
        <button type="submit" class="btn">Add category</button>
    </form>
    <?php if ($categories) : ?>
        <ul class="list">
            <?php foreach ($categories as $category) : $id = (int) $category['id']; $failed = $failedId === $id ?>
                <li>
                    <div><strong><?= e($category['title']) ?></strong><span class="muted"><?= plural((int) $category['books'], 'book', 'books') ?></span></div>
                    <div class="row">
                        <details<?= $failed ? ' open' : '' ?>>
                            <summary class="btn btn--link" aria-label="Rename <?= e($category['title']) ?>">Rename</summary>
                            <form class="inline-form" method="post" action="<?= e(url('Category-CRUD/edit-category.php')) ?>">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                                <?= field('title', 'New name', $failed ? $form['data']['title'] : $category['title'], $failed ? $form['errors'] : [], ['id' => "c$id-", 'attributes' => 'minlength="3" maxlength="50" required']) ?>
                                <button type="submit" class="btn">Save name</button>
                            </form>
                        </details>
                        <?= action_button('Category-CRUD/delete-category.php', 'Delete', ['id' => $id], 'btn btn--red', "Delete {$category['title']}?" . ($category['books'] ? ' Readers will no longer see its ' . plural((int) $category['books'], 'book', 'books') . '. Add the category again to bring them back.' : ''), "Delete {$category['title']}") ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</main>
<?php page_end();
