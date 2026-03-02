
<?php
class ExamService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Create exam (simplified - no assignments)
     */
    public function createExam($data) {
        try {
            $query = "INSERT INTO exams (name, academic_term_id, exam_date, total_marks, passing_marks, description, status, exam_type, created_by) 
                     VALUES (:name, :academic_term_id, :exam_date, :total_marks, :passing_marks, :description, :status, :exam_type, :created_by)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                ':name' => $data['name'],
                ':academic_term_id' => $data['academic_term_id'],
                ':exam_date' => $data['exam_date'],
                ':total_marks' => $data['total_marks'],
                ':passing_marks' => $data['passing_marks'],
                ':description' => $data['description'],
                ':status' => $data['status'],
                ':exam_type' => $data['exam_type'],
                ':created_by' => $data['created_by']
            ]);
            
            if ($result) {
                $examId = $this->conn->lastInsertId();
                error_log("Exam created successfully with ID: " . $examId);
                return $examId;
            } else {
                error_log("Failed to create exam");
                return false;
            }
            
        } catch (PDOException $e) {
            error_log("Error creating exam: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update exam
     */
    public function updateExam($examId, $data) {
        try {
            $query = "UPDATE exams SET 
                     name = :name,
                     academic_term_id = :academic_term_id,
                     exam_date = :exam_date,
                     total_marks = :total_marks,
                     passing_marks = :passing_marks,
                     description = :description,
                     status = :status,
                     exam_type = :exam_type,
                     updated_at = NOW()
                     WHERE id = :exam_id";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                ':name' => $data['name'],
                ':academic_term_id' => $data['academic_term_id'],
                ':exam_date' => $data['exam_date'],
                ':total_marks' => $data['total_marks'],
                ':passing_marks' => $data['passing_marks'],
                ':description' => $data['description'],
                ':status' => $data['status'],
                ':exam_type' => $data['exam_type'],
                ':exam_id' => $examId
            ]);
            
            if ($result) {
                error_log("Exam updated successfully: ID " . $examId);
                return true;
            } else {
                error_log("Failed to update exam: ID " . $examId);
                return false;
            }
            
        } catch (PDOException $e) {
            error_log("Error updating exam: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get exams for teachers (simplified)
     */
    public function getExamsForTeacher($teacherId) {
        try {
            $query = "SELECT e.*, at.name as academic_term_name
                     FROM exams e
                     LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                     WHERE e.status IN ('scheduled', 'active')
                     ORDER BY e.exam_date ASC, e.name ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting exams for teacher: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent exams for dashboard
     */
    public function getRecentExams($limit = 5) {
        try {
            $query = "SELECT e.*, at.name as academic_term_name
                     FROM exams e
                     LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                     ORDER BY e.created_at DESC
                     LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting recent exams: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get upcoming exams
     */
    public function getUpcomingExams() {
        try {
            $query = "SELECT e.*, at.name as academic_term_name
                     FROM exams e
                     LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                     WHERE e.exam_date >= CURDATE()
                     AND e.status IN ('scheduled', 'active')
                     ORDER BY e.exam_date ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting upcoming exams: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get exam by ID
     */
    public function getExamById($examId) {
        try {
            $query = "SELECT e.*, at.name as academic_term_name 
                     FROM exams e
                     LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                     WHERE e.id = :exam_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':exam_id' => $examId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            
        } catch (PDOException $e) {
            error_log("Error getting exam by ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get all exams
     */
    public function getAllExams() {
        try {
            $query = "SELECT e.*, at.name as academic_term_name
                     FROM exams e
                     LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                     ORDER BY e.exam_date DESC, e.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting all exams: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Update exam status
     */
    public function updateExamStatus($examId, $status) {
        try {
            $query = "UPDATE exams SET status = :status, updated_at = NOW() WHERE id = :exam_id";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                ':status' => $status,
                ':exam_id' => $examId
            ]);
            
        } catch (PDOException $e) {
            error_log("Error updating exam status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete exam
     */
    public function deleteExam($examId) {
        try {
            $query = "DELETE FROM exams WHERE id = :exam_id";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([':exam_id' => $examId]);
            
        } catch (PDOException $e) {
            error_log("Error deleting exam: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get completed exam count
     */
    public function getCompletedExamCount() {
        try {
            $query = "SELECT COUNT(*) as count FROM exams WHERE status = 'completed'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Error getting completed exam count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get teacher count
     */
    public function getTeacherCount() {
        try {
            $query = "SELECT COUNT(*) as count 
                     FROM users u
                     JOIN user_roles ur ON u.id = ur.user_id
                     JOIN roles r ON ur.role_id = r.id
                     WHERE r.name = 'teacher' AND u.status = 'active'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Error getting teacher count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get total exams count
     */
    public function getTotalExamsCount() {
        try {
            $query = "SELECT COUNT(*) as total FROM exams";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Error getting total exams count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Check if exam exists
     */
    public function examExists($examId) {
        try {
            $query = "SELECT id FROM exams WHERE id = :exam_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':exam_id' => $examId]);
            return $stmt->fetch() !== false;
            
        } catch (PDOException $e) {
            error_log("Error checking if exam exists: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get scheduled exam count
     */
    public function getScheduledExamCount() {
        try {
            $query = "SELECT COUNT(*) as count FROM exams WHERE status = 'scheduled'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Error getting scheduled exam count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get active exam count
     */
    public function getActiveExamCount() {
        try {
            $query = "SELECT COUNT(*) as count FROM exams WHERE status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Error getting active exam count: " . $e->getMessage());
            return 0;
        }
    }

    /**
 * Get pending approval marks for COE dashboard
 */
public function getPendingApprovalMarks() {
    try {
        $query = "SELECT 
                 m.*,
                 e.name as exam_name,
                 e.exam_date,
                 c.name as class_name,
                 s.name as subject_name,
                 u.full_name as teacher_name,
                 st.roll_number,
                 stu.full_name as student_name
                 FROM marks m
                 JOIN exams e ON m.exam_id = e.id
                 JOIN classes c ON m.class_id = c.id
                 JOIN subjects s ON m.exam_subject_id IN (
                     SELECT id FROM exam_subjects WHERE subject_id = s.id
                 )
                 JOIN users u ON m.teacher_id = u.id
                 JOIN students st ON m.student_id = st.id
                 JOIN users stu ON st.user_id = stu.id
                 WHERE m.status = 'pending_approval'
                 ORDER BY e.exam_date DESC, c.name, s.name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
    } catch (PDOException $e) {
        error_log("Error getting pending approval marks: " . $e->getMessage());
        return [];
    }
}

/**
 * Get marks statistics for COE dashboard
 */
public function getMarksStatistics() {
    try {
        $query = "SELECT 
                 COUNT(*) as total_marks,
                 COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_marks,
                 COUNT(CASE WHEN status = 'pending_approval' THEN 1 END) as pending_marks,
                 COUNT(CASE WHEN status = 'draft' THEN 1 END) as draft_marks
                 FROM marks";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        
    } catch (PDOException $e) {
        error_log("Error getting marks statistics: " . $e->getMessage());
        return [];
    }
}
}
?>