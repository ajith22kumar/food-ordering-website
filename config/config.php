<?php
/**
 * config/config.php
 * Global site configuration constants.
 */

// ---- Error display (turn off in production) ----
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ---- Site info ----
define('SITE_NAME', 'TastyBite');
define('SITE_URL', 'http://localhost/FoodOrdering');
define('ADMIN_URL', SITE_URL . '/admin');

// ---- Paths ----
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_FOOD_DIR', ROOT_PATH . '/uploads/foods/');
define('UPLOAD_USER_DIR', ROOT_PATH . '/uploads/users/');
define('UPLOAD_FOOD_URL', SITE_URL . '/uploads/foods/');
define('UPLOAD_USER_URL', SITE_URL . '/uploads/users/');

// ---- Business rules ----
define('DEFAULT_DELIVERY_FEE', 30.00);
define('TAX_PERCENT', 5.00); // GST demo %
define('FREE_DELIVERY_THRESHOLD', 500.00);

// ---- Payment gateway demo keys (replace with real test keys) ----
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'XXXXXXXXXXXXXXXXXXXX');
define('STRIPE_PUBLISHABLE_KEY', 'pk_test_XXXXXXXXXXXX');
define('STRIPE_SECRET_KEY', 'sk_test_XXXXXXXXXXXX');

// ---- Session security ----
define('SESSION_NAME', 'tastybite_session');

// ---- Timezone ----
date_default_timezone_set('Asia/Kolkata');
