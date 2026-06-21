<?php
namespace Config;

class Database {
    private $host = "127.0.0.1";
    private $db_name = "project_management";
    private $username = "root"; // Replace with your MySQL user configured in MySQL Workbench
    private $password = ""; // Replace with your MySQL password
    public $conn;

    public function getConnection() {
        $this->conn = null;

        // Load .env file from the root directory if it exists
        $envPath = dirname(__DIR__, 2) . '/.env';
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line) || strpos($line, '#') === 0) continue;
                if (strpos($line, '=') !== false) {
                    list($name, $value) = explode('=', $line, 2);
                    $name = trim($name);
                    $value = trim($value);
                    putenv("{$name}={$value}");
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }
            }
        }

        $this->host = getenv('DB_HOST') ?: $this->host;
        $this->db_name = getenv('DB_DATABASE') ?: getenv('DB_NAME') ?: $this->db_name;
        $this->username = getenv('DB_USERNAME') ?: $this->username;
        $this->password = getenv('DB_PASSWORD') ?: $this->password;

        try {
            $this->conn = new \PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8", $this->username, $this->password);
            $this->conn->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        } catch(\PDOException $exception) {
            http_response_code(500);
            echo json_encode(array("message" => "Database Connection Error: " . $exception->getMessage()));
            exit();
        }
        return $this->conn;
    }

}
?>
