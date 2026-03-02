<?php
class ClassService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAllClasses() {
        try {
            $query = "SELECT * FROM classes ORDER BY name";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error getting all classes: " . $e->getMessage());
            return [];
        }
    }

    public function getClassWithDetails($classId) {
        try {
            $query = "SELECT c.*, 
                     COUNT(DISTINCT s.id) as student_count,
                     COUNT(DISTINCT cs.subject_id) as subject_count
                     FROM classes c
                     LEFT JOIN students s ON s.class_id = c.id
                     LEFT JOIN class_subjects cs ON cs.class_id = c.id
                     WHERE c.id = :class_id
                     GROUP BY c.id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':class_id' => $classId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log("Error getting class details: " . $e->getMessage());
            return null;
        }
    }

    public function getClassStudents($classId) {
        try {
            $query = "SELECT s.*, u.full_name, u.email 
                     FROM students s
                     JOIN users u ON s.user_id = u.id
                     WHERE s.class_id = :class_id
                     ORDER BY s.roll_number, u.full_name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':class_id' => $classId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log("Error getting class students: " . $e->getMessage());
            return [];
        }
    }
}
?>