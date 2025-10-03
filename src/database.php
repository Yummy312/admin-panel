<?php

/**
 * Establishes and returns a PDO connection to the database.
 * @return PDO
 */
function getDbConnection(): PDO {
    
    $host = $_ENV['DB_HOST'] ?? 'db'; 
    $db   = $_ENV['DB_NAME'] ?? 'app_db';
    $user = $_ENV['DB_USER'] ?? 'user';
    $pass = $_ENV['DB_PASSWORD'] ?? 'password';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    try {
         return new PDO($dsn, $user, $pass, $options);
    } catch (\PDOException $e) {
         http_response_code(500);
         
         die("Database connection error: " . htmlspecialchars($e->getMessage())); 
    }
}