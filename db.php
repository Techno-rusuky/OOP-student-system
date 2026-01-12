<?php 

class Database
{
    public $conn;

    public function __construct()
    {
        $this->conn = new mysqli("localhost", "root", "", "courseEnrollment_db");

        if ($this->conn->connect_error) {
            die("Database Connection Failed");
        }
    }
}

$db = new Database();
$conn = $db->conn;

?>
