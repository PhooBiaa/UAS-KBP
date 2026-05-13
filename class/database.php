<?php
class Database {
    private $host = "localhost";
    private $user = "root";
    private $pass = "";
    private $db   = "absent_db";
    protected $conn;

    public function __construct() {
        $this->conn = mysqli_connect($this->host, $this->user, $this->pass, $this->db);
        if (!$this->conn) {
            die(json_encode(['error' => 'Connection failed: ' . mysqli_connect_error()]));
        }
        mysqli_set_charset($this->conn, 'utf8mb4');
    }

    public function getConnection() {
        return $this->conn;
    }
}
?>
