<?php
class DBController {
    private $host = "localhost";
    private $user = "root";
    private $password = "";
    private $database = "jzgmsat_maintenance_system";
    public $conn; // Changed to public for error handling
    
    function __construct() {
        $this->conn = $this->connectDB();
    }
    
    function connectDB() {
        $conn = mysqli_connect($this->host, $this->user, $this->password, $this->database);
        if (!$conn) {
            die("Connection failed: " . mysqli_connect_error());
        }
        return $conn;
    }
    
    function runQuery($query) {
        $result = mysqli_query($this->conn, $query);
        return $result;
    }
    
    function numRows($query) {
        $result = mysqli_query($this->conn, $query);
        $rowcount = mysqli_num_rows($result);
        return $rowcount;
    }
    
    function insertQuery($query) {
        $result = mysqli_query($this->conn, $query);
        if ($result) {
            return mysqli_insert_id($this->conn);
        }
        return false;
    }
    
    function escapeString($value) {
        return mysqli_real_escape_string($this->conn, $value);
    }
    
    function getError() {
        return mysqli_error($this->conn);
    }
    
    function closeDB() {
        mysqli_close($this->conn);
    }
}
?>