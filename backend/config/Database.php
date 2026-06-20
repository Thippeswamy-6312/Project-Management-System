<?php
namespace Config;

class Database {
    private $host = "localhost";
    private $db_name = "project_management";
    private $username = "root"; // Default XAMPP username
    private $password = ""; // Default XAMPP password
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new \PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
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
