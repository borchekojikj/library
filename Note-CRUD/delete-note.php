<?php

require_once '../Autoload.php';
require_post();

$userId = require_login();
$noteId = (int) input('id');
$note = Note::fetchNote($noteId, $userId, $connObj) ?? stop(404, 'This note is not here', 'It may have been deleted already.');

Note::deleteNoteById($noteId, $userId, $connObj);
redirect("book-display.php?id={$note['book_id']}#notes");
