<?php

require_once '../Autoload.php';
require_post();
require_admin();

$title = input('title');
$category = Category::fetchCategorieWithId((int) input('id'), $connObj) ?? stop(404, 'This category is not here', 'It may have been deleted.');
$categoryId = (int) $category['id'];
if ($error = Category::check($title, $categoryId, $connObj)) {
    form_failed('category', 'Admin-views/view-categories.php', ['title' => $error], ['id' => $categoryId, 'title' => $title]);
}

Category::editCategory($categoryId, $title, $connObj);
redirect('Admin-views/view-categories.php', "{$category['title']} is now called $title.");
