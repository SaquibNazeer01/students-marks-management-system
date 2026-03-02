<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'student_marks_system'; // Make sure this matches exactly
    private $username = 'root'; // Default XAMPP username
    private $password = 'Bhatskb@19140'; // Default XAMPP password is empty
    private $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name, 
                $this->username, 
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            // More detailed error reporting
            echo "Database connection error: " . $e->getMessage();
            error_log("Database connection failed: " . $e->getMessage());
        }
        return $this->conn;
    }
}
?>