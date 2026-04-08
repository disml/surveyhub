<?php
// logout.php
require_once 'includes/auth.php';
logoutUser();
redirect(APP_URL . '/login.php');
