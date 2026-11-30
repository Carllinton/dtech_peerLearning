<?php
declare(strict_types=1);

// Local XAMPP defaults. Use environment variables on shared installations.
define('DB_HOST', getenv('DTECH_DB_HOST') ?: 'localhost');
define('DB_PORT', (int) (getenv('DTECH_DB_PORT') ?: 3306));
define('DB_NAME', getenv('DTECH_DB_NAME') ?: 'dtech_peerlearn');
define('DB_USER', getenv('DTECH_DB_USER') ?: 'root');
define('DB_PASS', getenv('DTECH_DB_PASS') ?: '');
define('BASE_URL', rtrim(getenv('DTECH_BASE_URL') ?: '/dtech', '/'));
const SCHOOL_NAME = 'DTech Private Complete High School';
const SCHOOL_ADDRESS = 'Quezon City';
const SCHOOL_WORDMARK = 'DTech';
const SCHOOL_LOGO = 'img/logo.png';
const SESSION_NAME = 'dtech_peerlearn_sid';

ini_set('display_errors', '0');
date_default_timezone_set('Asia/Manila');
