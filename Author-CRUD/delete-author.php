<?php

require_once '../Autoload.php';
require_post();
require_admin();

$author = Author::fetchAuthorWithId((int) input('id'), $connObj) ?? stop(404, 'This author is not here', 'It may have been deleted already.');

Author::deleteAuthor((int) $author['id'], $connObj);
redirect('Admin-views/view-authors.php', "{$author['firstname']} {$author['lastname']} was deleted.");
