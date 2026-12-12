<?php

require_once '../Autoload.php';
require_post();
require_admin();

Comment::setStatus((int) input('id'), Comment::DECLINED, $connObj);
redirect('adminDashboard.php' . (in_array(input('show'), ['approved', 'declined'], true) ? '?show=' . input('show') : ''));
