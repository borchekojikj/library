<?php

require_once '../Autoload.php';
require_once '../Components/author-form.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    [$data, $errors] = Author::check();
    if ($errors) {
        form_failed('author', 'Author-CRUD/add-author.php', $errors, $data);
    }
    Author::addAuthorToDatabase($data, $connObj);
    redirect('Admin-views/view-authors.php', "{$data['firstname']} {$data['lastname']} was added.");
}

$form = form_state('author');
author_form('Add an author', 'Add author', 'Author-CRUD/add-author.php', $form['data'], $form['errors']);
