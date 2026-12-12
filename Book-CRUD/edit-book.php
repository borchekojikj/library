<?php

require_once '../Autoload.php';
require_once '../Components/book-form.php';
require_admin();

$bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$book = Book::fetchBookWithId($bookId, $connObj) ?? stop(404, 'This book is not here', 'It may have been deleted.');
$authors = Author::fetchAuthors($connObj);
$categories = Category::fetchCategories($connObj);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    [$data, $errors] = Book::check($authors, $categories);
    if ($errors) {
        form_failed("book$bookId", "Book-CRUD/edit-book.php?id=$bookId", $errors, $data);
    }
    Book::editBook($bookId, $data, $connObj);
    redirect('Admin-views/view-books.php', "{$data['title']} was saved.");
}

$form = form_state("book$bookId");
book_form('Edit ' . shorten($book['title'], 60), 'Save changes', "Book-CRUD/edit-book.php?id=$bookId", $form['data'] ?: $book, $form['errors'], $authors, $categories);
