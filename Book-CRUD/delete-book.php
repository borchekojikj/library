<?php

require_once '../Autoload.php';
require_post();
require_admin();

$book = Book::fetchBookWithId((int) input('id'), $connObj) ?? stop(404, 'This book is not here', 'It may have been deleted already.');

Book::deleteBook((int) $book['id'], $connObj);
redirect('Admin-views/view-books.php', "{$book['title']} was deleted.");
