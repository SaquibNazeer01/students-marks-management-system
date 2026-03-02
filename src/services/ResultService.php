<?php
class ResultService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getPendingApprovals() {
        $query = "SELECT r.id, e.name as exam_name, c.name as class_name, 
                 CONCAT(u.full_name, ' (', u.username, ')') as teacher_name
                 FROM results r
                 JOIN exams e ON r.exam_id = e.id
                 JOIN classes c ON r.class_id = c.id
                 JOIN users u ON e.created_by = u.id
                 WHERE r.published_at IS NULL
                 ORDER BY r.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function approveResult($resultId, $approvedBy) {
        $this->conn->beginTransaction();
        
        try {
            // Update result status
            $query = "UPDATE results 
                     SET published_at = NOW(), published_by = :published_by
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':id' => $resultId,
                ':published_by' => $approvedBy
            ]);
            
            // Calculate positions for each subject
            $this->calculatePositions($resultId);
            
            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    private function calculatePositions($resultId) {
        // Get all subjects for this result
        $query = "SELECT DISTINCT subject_id FROM result_items WHERE result_id = :result_id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':result_id' => $resultId]);
        $subjects = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($subjects as $subjectId) {
            // Update positions for each subject
            $query = "UPDATE result_items ri
                     JOIN (
                         SELECT id, 
                         RANK() OVER (ORDER BY marks_obtained DESC) as position
                         FROM result_items
                         WHERE result_id = :result_id AND subject_id = :subject_id
                     ) as ranked ON ri.id = ranked.id
                     SET ri.position = ranked.position
                     WHERE ri.result_id = :result_id AND ri.subject_id = :subject_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':result_id' => $resultId,
                ':subject_id' => $subjectId
            ]);
        }
    }
}