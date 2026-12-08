<?php

require_once __DIR__ . '/bootstrap.php';

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    public $conn;

    public function __construct() {
        $this->host = appEnv('DB_HOST', 'localhost');
        $this->db_name = appEnv('DB_NAME', 'capstone_db');
        $this->username = appEnv('DB_USERNAME', 'root');
        $this->password = appEnv('DB_PASSWORD', '');
    }

    public function connect() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name}",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $timezone = new DateTimeZone(appEnv('APP_TIMEZONE', 'Asia/Manila'));
            $timezoneOffset = (new DateTimeImmutable('now', $timezone))->format('P');
            $this->conn->exec("SET time_zone = '{$timezoneOffset}'");
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Database connection failed.']);
            exit;
        }
        return $this->conn;
    }
}