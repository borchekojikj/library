<?php

require_once '../Autoload.php';
require_once '../Components/author-form.php';
require_admin();

$authorId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$author = Author::fetchAuthorWithId($authorId, $connObj) ?? stop(404, 'This author is not here', 'The address may have a mistake.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    [$data, $errors] = Author::check();
    if ($errors) {
        form_failed("author$authorId", "Author-CRUD/edit-author.php?id=$authorId", $errors, $data);
    }
    Author::editAuthor($authorId, $data, $connObj);
    redirect('Admin-views/view-authors.php', "{$data['firstname']} {$data['lastname']} was saved.");
}

$form = form_state("author$authorId");
author_form("Edit {$author['firstname']} {$author['lastname']}", 'Save changes', "Author-CRUD/edit-author.php?id=$authorId", $form['data'] ?: $author, $form['errors']);
