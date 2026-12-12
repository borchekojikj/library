<?php

require_once './Autoload.php';
require_post();

$_SESSION = [];
session_regenerate_id(true);
redirect('index.php');
