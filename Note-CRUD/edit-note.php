<?php

require_once '../Autoload.php';
require_post();

$userId = require_login();
$noteId = (int) input('id');
$text = input('note');
$note = Note::fetchNote($noteId, $userId, $connObj) ?? stop(404, 'This note is not here', 'It may have been deleted.');

if ($error = Note::checkText($text)) {
    form_failed('note', "book-display.php?id={$note['book_id']}#notes", ['note' => $error], ['id' => $noteId, 'note' => $text]);
}

Note::editNote($noteId, $userId, $text, $connObj);
redirect("book-display.php?id={$note['book_id']}#notes");
