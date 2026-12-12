<?php

require_once '../Autoload.php';
require_post();

if (!Comment::deleteComment((int) input('id'), require_login(), $connObj)) {
    stop(404, 'This comment is not yours', 'You can delete the comments you wrote.');
}
redirect('book-display.php?id=' . (int) input('bookId') . '#comments');
