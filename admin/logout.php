<?php
require_once __DIR__ . '/../includes/bootstrap.php';
logout_admin();
redirect(ADMIN_URL . '/login.php');
