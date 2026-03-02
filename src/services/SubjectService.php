<?php
class SubjectService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAllSubjects() {
        try {
            $query = "SELECT * FROM subjects ORDER BY name";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error getting all subjects: " . $e->getMessage());
            return [];
        }
    }
}
?>