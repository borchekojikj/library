<?php

require_once '../Autoload.php';
require_once '../Components/book-form.php';
require_admin();

$authors = Author::fetchAuthors($connObj);
$categories = Category::fetchCategories($connObj);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    [$data, $errors] = Book::check($authors, $categories);
    if ($errors) {
        form_failed('book', 'Book-CRUD/add-book.php', $errors, $data);
    }
    Book::addBookToDatabase($data, $connObj);
    redirect('Admin-views/view-books.php', "{$data['title']} is in the library.");
}

$form = form_state('book');
book_form('Add a book', 'Add book', 'Book-CRUD/add-book.php', $form['data'], $form['errors'], $authors, $categories);
