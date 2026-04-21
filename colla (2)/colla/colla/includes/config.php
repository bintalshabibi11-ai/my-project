<?php
/**
 * Local / deployment settings (do not commit secrets for production — use config.example.php as template).
 * First run: phpMyAdmin → Import → sql/schema.sql
 */
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'study_planner',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'debug' => true,
        'trust_forwarded_https' => false,
        'cookie_path' => '/',
        'cookie_domain' => '',
    ],
];
