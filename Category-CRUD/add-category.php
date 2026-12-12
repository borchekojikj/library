<?php

require_once '../Autoload.php';
require_post();
require_admin();

$title = input('title');
if ($error = Category::check($title, null, $connObj)) {
    form_failed('category', 'Admin-views/view-categories.php', ['title' => $error], ['title' => $title]);
}

Category::addCategoryToDatabase($title, $connObj);
redirect('Admin-views/view-categories.php', "$title was added.");
