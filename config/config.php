<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'Facturation Supermarche');
define('TVA_RATE', 0.18);
define('ROOT_PATH', dirname(__DIR__));
define('DATA_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'data');
define('USERS_FILE', DATA_PATH . DIRECTORY_SEPARATOR . 'utilisateurs.json');
define('PRODUCTS_FILE', DATA_PATH . DIRECTORY_SEPARATOR . 'produits.json');
define('INVOICES_FILE', DATA_PATH . DIRECTORY_SEPARATOR . 'factures.json');

require_once ROOT_PATH . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'functions.php';

init_data_files();
