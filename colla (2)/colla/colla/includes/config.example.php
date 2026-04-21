<?php
/**
 * Copy this file to `config.php` and fill in your MySQL details.
 *
 * Typical class setup: MySQL on localhost (WAMP), one database per machine.
 * This project is written for that environment, not for untrusted internet users.
 */
return [
    // MySQL connection (create empty database first, then import sql/schema.sql).
    'db' => [
        'host' => 'localhost',
        'name' => 'study_planner',
        'user' => 'your_db_user',
        'pass' => 'your_db_password',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'debug' => false, // true = more error detail (fine on localhost only).
        'trust_forwarded_https' => true, // behind reverse proxy that sets X-Forwarded-Proto.
        'cookie_path' => '/', // e.g. /colla/ if the app is not at web root.
        'cookie_domain' => '', // rarely needed; for shared cookies across subdomains.
    ],
];
