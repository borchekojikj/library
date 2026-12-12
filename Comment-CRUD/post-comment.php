<?php

require_once '../Autoload.php';
require_post();

// Who writes comes from the session. The form cannot name somebody else.
$userId = require_login();
$bookId = (int) input('bookId');
$text = input('comment');
$back = "book-display.php?id=$bookId#comments";

if (!Book::fetchBookWithId($bookId, $connObj)) {
    stop(404, 'This book is not here', 'It may have been removed from the library.');
}
if (Comment::checkIfAuthorHasComment($bookId, $userId, $connObj)) {
    redirect($back, 'You have a comment on this book already. Delete it to write a new one.');
}
if ($error = Note::checkText($text)) {
    form_failed('comment', $back, ['comment' => $error], ['comment' => $text]);
}

Comment::addCommentToDatabase($bookId, $userId, $text, $connObj);
redirect($back);
