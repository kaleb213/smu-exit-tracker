<?php
/**
 * Application configuration — Web-Based Exit Exam Preparation and
 * Progress Tracker (St. Mary's University, Senior Project).
 *
 * Edit DB_* constants to match your XAMPP MySQL installation.
 * The default account of phpMyAdmin in XAMPP is root with no password.
 */

declare(strict_types=1);

/* ---------- application ---------- */
define('APP_NAME', 'Exit Exam Prep & Progress Tracker');
define('APP_INSTITUTION', "St. Mary's University");
define('APP_DEPARTMENT', 'Faculty of Informatics · Department of Computer Science');

/* ---------- database (MySQL on XAMPP) ---------- */
define('DB_DRIVER', getenv('SMU_DB_DRIVER') ?: 'mysql'); // 'mysql' (documented) | 'sqlite' (offline test profile)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'smu_exit_exam');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_SQLITE_PATH', getenv('SMU_SQLITE_PATH') ?: BASE_PATH . '/tests/local_test/smu_exit_exam.sqlite');

/* ---------- security / behaviour defaults ----------
   Values here are fallbacks; live values come from the `settings`
   table and can be changed by the Admin (Exam Configuration). */
define('SESSION_TIMEOUT_MINUTES', 30);   // NFR: auto-timeout after 30 min idle
define('MIN_PASSWORD_LENGTH', 8);        // registration rule
define('PAGINATION_PER_PAGE', 10);       // boundary condition: paginated history

/* ---------- display errors (dev) — set to false in production ---------- */
define('APP_DEBUG', false);

date_default_timezone_set('UTC');
