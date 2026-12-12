<?php

require_once '../Autoload.php';
require_post();

$userId = require_login();
$bookId = (int) input('bookId');
$note = input('note');

if (!Book::fetchBookWithId($bookId, $connObj)) {
    stop(404, 'This book is not here', 'It may have been removed from the library.');
}
if ($error = Note::checkText($note)) {
    form_failed('note', "book-display.php?id=$bookId#notes", ['note' => $error], ['note' => $note]);
}

Note::addNoteToDatabase($bookId, $userId, $note, $connObj);
redirect("book-display.php?id=$bookId#notes");
