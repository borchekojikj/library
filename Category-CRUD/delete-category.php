<?php

require_once '../Autoload.php';
require_post();
require_admin();

$category = Category::fetchCategorieWithId((int) input('id'), $connObj) ?? stop(404, 'This category is not here', 'It may have been deleted already.');

Category::deleteCategory((int) $category['id'], $connObj);
redirect('Admin-views/view-categories.php', "{$category['title']} was deleted.");
