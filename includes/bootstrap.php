<?php
/**
 * includes/bootstrap.php
 * Single entry point included at the top of every page.
 * Loads config -> session -> database -> security -> auth, in that order.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

set_security_headers();
