<?php
require_once __DIR__ . '/config/db.php';

unset($_SESSION['user_id']);
redirect('index.php');
