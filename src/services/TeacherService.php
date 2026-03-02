
<?php
class TeacherService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get teacher statistics with proper table structure
     */
    public function getTeacherStatistics($teacherId) {
        try {
            // Total students in teacher's classes
            $studentsQuery = "SELECT COUNT(DISTINCT s.id) as total_students
                            FROM students s
                            JOIN classes c ON s.class_id = c.id
                            WHERE c.id IN (
                                SELECT DISTINCT class_id FROM class_subjects 
                                WHERE teacher_id = :teacher_id
                            )";
            
            $stmt = $this->conn->prepare($studentsQuery);
            $stmt->execute([':teacher_id' => $teacherId]);
            $studentsResult = $stmt->fetch(PDO::FETCH_ASSOC);
            $totalStudents = $studentsResult['total_students'] ?? 0;

            // Total classes taught by teacher
            $classesQuery = "SELECT COUNT(DISTINCT class_id) as total_classes 
                           FROM class_subjects 
                           WHERE teacher_id = :teacher_id";
            
            $stmt = $this->conn->prepare($classesQuery);
            $stmt->execute([':teacher_id' => $teacherId]);
            $classesResult = $stmt->fetch(PDO::FETCH_ASSOC);
            $totalClasses = $classesResult['total_classes'] ?? 0;

            // Total subjects taught by teacher
            $subjectsQuery = "SELECT COUNT(DISTINCT subject_id) as total_subjects 
                            FROM class_subjects 
                            WHERE teacher_id = :teacher_id";
            
            $stmt = $this->conn->prepare($subjectsQuery);
            $stmt->execute([':teacher_id' => $teacherId]);
            $subjectsResult = $stmt->fetch(PDO::FETCH_ASSOC);
            $totalSubjects = $subjectsResult['total_subjects'] ?? 0;

            // Pending marks (exams that need marking)
            $pendingQuery = "SELECT COUNT(DISTINCT e.id) as pending_marks
                           FROM exams e
                           JOIN exam_subjects es ON e.id = es.exam_id
                           WHERE es.teacher_id = :teacher_id
                           AND e.exam_date <= CURDATE()
                           AND e.status IN ('scheduled', 'active')
                           AND NOT EXISTS (
                               SELECT 1 FROM marks m 
                               WHERE m.exam_id = e.id 
                               AND m.teacher_id = :teacher_id
                               AND m.class_id = es.class_id
                               AND m.exam_subject_id = es.id
                           )";
            
            $stmt = $this->conn->prepare($pendingQuery);
            $stmt->execute([':teacher_id' => $teacherId]);
            $pendingResult = $stmt->fetch(PDO::FETCH_ASSOC);
            $pendingMarks = $pendingResult['pending_marks'] ?? 0;

            return [
                'total_students' => $totalStudents,
                'total_classes' => $totalClasses,
                'total_subjects' => $totalSubjects,
                'pending_marks' => $pendingMarks
            ];
            
        } catch (PDOException $e) {
            error_log("Error in getTeacherStatistics: " . $e->getMessage());
            return [
                'total_students' => 0,
                'total_classes' => 0,
                'total_subjects' => 0,
                'pending_marks' => 0
            ];
        }
    }

    /**
 * Get teacher's assigned subjects with class information
 */
public function getTeacherSubjects($teacherId, $classId = null) {
    try {
        // First try to get from teacher_assignments table
        $query = "SELECT DISTINCT 
                 s.id, 
                 s.name, 
                 s.code,
                 c.id as class_id,
                 c.name as class_name
                 FROM teacher_assignments ta
                 JOIN subjects s ON ta.subject_id = s.id
                 JOIN classes c ON ta.class_id = c.id
                 WHERE ta.teacher_id = :teacher_id";
        
        if ($classId) {
            $query .= " AND ta.class_id = :class_id";
        }
        
        $query .= " ORDER BY c.name, s.name";
        
        $stmt = $this->conn->prepare($query);
        
        $params = [':teacher_id' => $teacherId];
        if ($classId) {
            $params[':class_id'] = $classId;
        }
        
        $stmt->execute($params);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no assignments found, try to get from exam_subjects as fallback
        if (empty($subjects)) {
            $query = "SELECT DISTINCT 
                     s.id, 
                     s.name, 
                     s.code,
                     c.id as class_id,
                     c.name as class_name
                     FROM exam_subjects es
                     JOIN subjects s ON es.subject_id = s.id
                     JOIN classes c ON es.class_id = c.id
                     WHERE es.teacher_id = :teacher_id";
            
            if ($classId) {
                $query .= " AND es.class_id = :class_id";
            }
            
            $query .= " ORDER BY c.name, s.name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $subjects ?: [];
        
    } catch (PDOException $e) {
        error_log("Error getting teacher subjects: " . $e->getMessage());
        return [];
    }
}

    /**
     * Get common subjects as fallback
     */
    private function getCommonSubjects() {
        return [
            ['id' => 1, 'name' => 'Mathematics', 'class_name' => 'General', 'class_id' => 1, 'code' => 'MATH'],
            ['id' => 2, 'name' => 'Science', 'class_name' => 'General', 'class_id' => 1, 'code' => 'SCI'],
            ['id' => 3, 'name' => 'English', 'class_name' => 'General', 'class_id' => 1, 'code' => 'ENG'],
            ['id' => 4, 'name' => 'Social Studies', 'class_name' => 'General', 'class_id' => 1, 'code' => 'SOC'],
        ];
    }

    /**
 * Get teacher's assigned classes
 */
public function getTeacherClasses($teacherId) {
    try {
        // First try teacher_assignments table
        $query = "SELECT DISTINCT 
                 c.id, 
                 c.name, 
                 c.code,
                 COUNT(DISTINCT ta.subject_id) as subject_count,
                 (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count
                 FROM classes c
                 JOIN teacher_assignments ta ON c.id = ta.class_id
                 LEFT JOIN students s ON s.class_id = c.id
                 WHERE ta.teacher_id = :teacher_id
                 GROUP BY c.id, c.name, c.code
                 ORDER BY c.name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':teacher_id' => $teacherId]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no assignments found, try exam_subjects as fallback
        if (empty($classes)) {
            $query = "SELECT DISTINCT 
                     c.id, 
                     c.name, 
                     c.code,
                     COUNT(DISTINCT es.subject_id) as subject_count,
                     (SELECT COUNT(*) FROM students WHERE class_id = c.id) as student_count
                     FROM classes c
                     JOIN exam_subjects es ON c.id = es.class_id
                     LEFT JOIN students s ON s.class_id = c.id
                     WHERE es.teacher_id = :teacher_id
                     GROUP BY c.id, c.name, c.code
                     ORDER BY c.name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $classes ?: [];
        
    } catch (PDOException $e) {
        error_log("Error in getTeacherClasses: " . $e->getMessage());
        return [];
    }
}

    /**
     * Get pending marks entries with proper subject information
     */
    public function getPendingMarksEntries($teacherId) {
        try {
            $query = "SELECT e.id as exam_id, e.name as exam_name, 
                     c.id as class_id, c.name as class_name,
                     s.id as subject_id, s.name as subject_name,
                     e.exam_date as due_date
                     FROM exams e
                     JOIN exam_subjects es ON e.id = es.exam_id
                     JOIN classes c ON es.class_id = c.id
                     JOIN subjects s ON es.subject_id = s.id
                     WHERE es.teacher_id = :teacher_id
                     AND e.exam_date <= CURDATE()
                     AND e.status IN ('scheduled', 'active')
                     AND NOT EXISTS (
                         SELECT 1 FROM marks m 
                         WHERE m.exam_id = e.id 
                         AND m.teacher_id = :teacher_id
                         AND m.class_id = es.class_id
                         AND m.exam_subject_id = es.id
                     )
                     ORDER BY e.exam_date ASC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error in getPendingMarksEntries: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get upcoming exams for teacher
     */
    public function getUpcomingExams($teacherId) {
        try {
            $query = "SELECT e.*, 
                     c.name as class_name,
                     s.name as subject_name,
                     es.max_marks,
                     es.pass_marks
                     FROM exams e
                     JOIN exam_subjects es ON e.id = es.exam_id
                     JOIN classes c ON es.class_id = c.id
                     JOIN subjects s ON es.subject_id = s.id
                     WHERE es.teacher_id = :teacher_id
                     AND e.exam_date >= CURDATE()
                     AND e.status IN ('scheduled', 'active')
                     ORDER BY e.exam_date ASC
                     LIMIT 5";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error in getUpcomingExams: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent activity
     */
    public function getRecentActivity($teacherId) {
        try {
            $query = "SELECT 
                     CONCAT('Marks entered for ', e.name, ' - ', c.name, ' - ', s.name) as description,
                     m.recorded_at as created_at
                     FROM marks m
                     JOIN exams e ON m.exam_id = e.id
                     JOIN classes c ON m.class_id = c.id
                     JOIN subjects s ON m.exam_subject_id IN (
                         SELECT id FROM exam_subjects WHERE subject_id = s.id
                     )
                     WHERE m.teacher_id = :teacher_id
                     ORDER BY m.recorded_at DESC
                     LIMIT 5";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error in getRecentActivity: " . $e->getMessage());
            return [];
        }
    }

   /**
 * DIRECT DATABASE DEBUG VERSION
 */
public function saveStudentMark($examId, $classId, $subjectId, $studentId, $marks, $teacherId) {
    try {
        $marks = floatval($marks);
        // Use static exam_subject_id=1 as in debug version
        $examSubjectId = 1;
        // Check exam status
        $queryStatus = "SELECT status FROM exams WHERE id = ? LIMIT 1";
        $stmtStatus = $this->conn->prepare($queryStatus);
        $stmtStatus->execute([$examId]);
        $examRow = $stmtStatus->fetch(PDO::FETCH_ASSOC);
        if ($examRow && strtolower($examRow['status']) === 'completed') {
            // Block mark entry if exam is completed
            return false;
        }
        // Check if mark already exists
        $queryCheck = "SELECT id, status FROM marks WHERE student_id = ? AND exam_subject_id = ? AND exam_id = ? AND class_id = ? AND teacher_id = ? LIMIT 1";
        $stmtCheck = $this->conn->prepare($queryCheck);
        $stmtCheck->execute([$studentId, $examSubjectId, $examId, $classId, $teacherId]);
        $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            if ($existing['status'] === 'approved') {
                // Do not update approved marks
                return false;
            } else {
                // Update draft mark
                $queryUpdate = "UPDATE marks SET marks_obtained = ?, grade = 'B', recorded_by = ?, updated_at = NOW() WHERE id = ?";
                $stmtUpdate = $this->conn->prepare($queryUpdate);
                $result = $stmtUpdate->execute([$marks, $teacherId, $existing['id']]);
                return $result;
            }
        } else {
            // Insert new draft mark
            $queryInsert = "INSERT INTO marks (student_id, exam_subject_id, exam_id, class_id, teacher_id, marks_obtained, grade, recorded_by, status, recorded_at) VALUES (?, ?, ?, ?, ?, ?, 'B', ?, 'draft', NOW())";
            $stmtInsert = $this->conn->prepare($queryInsert);
            $result = $stmtInsert->execute([$studentId, $examSubjectId, $examId, $classId, $teacherId, $marks, $teacherId]);
            return $result;
        }
    } catch (PDOException $e) {
        error_log("Error saving student mark: " . $e->getMessage());
        return false;
    }
}

/**
 * Get student's existing mark
 */
public function getStudentMark($examId, $classId, $subjectId, $studentId) {
    try {
        // Use static exam_subject_id=1 to match saveStudentMark
        $query = "SELECT * FROM marks WHERE student_id = ? AND exam_subject_id = 1 AND exam_id = ? AND class_id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$studentId, $examId, $classId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $e) {
        error_log("Error getting student mark: " . $e->getMessage());
        return null;
    }
}

/**
 * Approve results - updates status from draft to approved
 */
public function approveResults($examId, $classId, $subjectId, $teacherId) {
    try {
        $query = "UPDATE marks m
                 JOIN exam_subjects es ON m.exam_subject_id = es.id
                 SET m.status = 'approved', m.approved_at = NOW()
                 WHERE es.exam_id = :exam_id 
                 AND es.class_id = :class_id 
                 AND es.subject_id = :subject_id
                 AND m.teacher_id = :teacher_id
                 AND m.status = 'draft'";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':exam_id' => $examId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':teacher_id' => $teacherId
        ]);
        
    } catch (PDOException $e) {
        error_log("Error approving results: " . $e->getMessage());
        return false;
    }
}

/**
 * Fixed getOrCreateExamSubject method
 */
private function getOrCreateExamSubject($examId, $classId, $subjectId, $teacherId) {
    try {
        // Try to find existing exam_subject
        $query = "SELECT id FROM exam_subjects 
                 WHERE exam_id = :exam_id 
                 AND class_id = :class_id 
                 AND subject_id = :subject_id
                 AND teacher_id = :teacher_id 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':exam_id' => $examId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':teacher_id' => $teacherId
        ]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            return $result['id'];
        }
        
        // Create new exam_subject
        $insertQuery = "INSERT INTO exam_subjects 
                       (exam_id, class_id, subject_id, teacher_id, max_marks, pass_marks, status, created_at) 
                       VALUES 
                       (:exam_id, :class_id, :subject_id, :teacher_id, 100, 40, 'active', NOW())";
        
        $stmt = $this->conn->prepare($insertQuery);
        $success = $stmt->execute([
            ':exam_id' => $examId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':teacher_id' => $teacherId
        ]);
        
        if ($success) {
            return $this->conn->lastInsertId();
        }
        
        error_log("Failed to create exam_subject entry");
        return null;
        
    } catch (PDOException $e) {
        error_log("Error in getOrCreateExamSubject: " . $e->getMessage());
        return null;
    }
}

/**
 * Get max marks from exam
 */
private function getExamMaxMarks($examId) {
    try {
        $query = "SELECT total_marks FROM exams WHERE id = :exam_id";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':exam_id' => $examId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total_marks'] ?? 100;
    } catch (PDOException $e) {
        error_log("Error getting exam max marks: " . $e->getMessage());
        return 100;
    }
}

/**
 * Test database connectivity
 */
public function testConnection() {
    try {
        // Test basic connection
        $test = $this->conn->query("SELECT 1")->fetch();
        error_log("Database connection: OK");
        
        // Test if we can insert into marks table
        $testInsert = $this->conn->prepare("INSERT INTO marks (student_id, exam_subject_id, exam_id, class_id, teacher_id, marks_obtained, grade, recorded_by, status, recorded_at) VALUES (999, 1, 999, 999, 999, 85.5, 'A', 999, 'test', NOW())");
        $insertResult = $testInsert->execute();
        error_log("Test insert into marks: " . ($insertResult ? 'SUCCESS' : 'FAILED'));
        
        if (!$insertResult) {
            $errorInfo = $testInsert->errorInfo();
            error_log("Test insert error: " . $errorInfo[2]);
        }
        
        // Clean up
        $this->conn->exec("DELETE FROM marks WHERE student_id = 999 AND exam_id = 999");
        
        return true;
    } catch (Exception $e) {
        error_log("Database test failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Test database connection and basic insert
 */
public function testDatabase() {
    try {
        // Test 1: Basic connection
        $testQuery = "SELECT 1 as test";
        $stmt = $this->conn->prepare($testQuery);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        error_log("Database connection test: " . ($result ? 'SUCCESS' : 'FAILED'));

        // Test 2: Check if marks table exists and is writable
        $testInsert = "INSERT INTO marks (
                      student_id, exam_subject_id, exam_id, class_id, teacher_id, 
                      marks_obtained, grade, recorded_by, status, recorded_at
                      ) VALUES (
                      999, 1, 999, 999, 999,
                      85.5, 'A', 999, 'draft', NOW()
                      )";
        $stmt = $this->conn->prepare($testInsert);
        $insertResult = $stmt->execute();
        error_log("Test insert: " . ($insertResult ? 'SUCCESS' : 'FAILED'));
        
        if (!$insertResult) {
            $errorInfo = $stmt->errorInfo();
            error_log("Test insert error: " . print_r($errorInfo, true));
        }

        // Clean up test record
        $deleteTest = "DELETE FROM marks WHERE student_id = 999 AND exam_id = 999";
        $this->conn->exec($deleteTest);

        return true;
    } catch (Exception $e) {
        error_log("Database test failed: " . $e->getMessage());
        return false;
    }
}



/**
 * Simple method to get or create exam_subject
 */
private function getOrCreateExamSubjectSimple($examId, $classId, $subjectId, $teacherId) {
    try {
        // Try to find existing exam_subject
        $query = "SELECT id FROM exam_subjects 
                 WHERE exam_id = :exam_id 
                 AND class_id = :class_id 
                 AND subject_id = :subject_id
                 AND teacher_id = :teacher_id 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':exam_id' => $examId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':teacher_id' => $teacherId
        ]);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            return $result['id'];
        }
        
        // Create new exam_subject
        $insertQuery = "INSERT INTO exam_subjects 
                       (exam_id, class_id, subject_id, teacher_id, max_marks, pass_marks, status, created_at) 
                       VALUES 
                       (:exam_id, :class_id, :subject_id, :teacher_id, 100, 40, 'active', NOW())";
        
        $stmt = $this->conn->prepare($insertQuery);
        $success = $stmt->execute([
            ':exam_id' => $examId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':teacher_id' => $teacherId
        ]);
        
        if ($success) {
            return $this->conn->lastInsertId();
        }
        
        return null;
        
    } catch (PDOException $e) {
        error_log("Error in getOrCreateExamSubjectSimple: " . $e->getMessage());
        return null;
    }
}

    /**
     * Get max marks for exam subject
     */
    private function getExamSubjectMaxMarks($examSubjectId) {
        try {
            $query = "SELECT max_marks FROM exam_subjects WHERE id = :exam_subject_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':exam_subject_id' => $examSubjectId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['max_marks'] ?? 100;
        } catch (PDOException $e) {
            error_log("Error getting exam subject max marks: " . $e->getMessage());
            return 100;
        }
    }



    /**
     * Calculate grade from percentage
     */
    public function calculateGrade($percentage, $marksObtained = null, $maxMarks = null) {
        if ($marksObtained !== null && $maxMarks !== null && $maxMarks > 0) {
            $percentage = ($marksObtained / $maxMarks) * 100;
        }
        
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 75) return 'B+';
        if ($percentage >= 70) return 'B';
        if ($percentage >= 65) return 'C+';
        if ($percentage >= 60) return 'C';
        if ($percentage >= 50) return 'D';
        return 'F';
    }

    /**
     * Check if results are approved
     */
    public function areResultsApproved($examId, $classId, $subjectId, $teacherId) {
        try {
            $query = "SELECT COUNT(*) as approved 
                     FROM marks m
                     JOIN exam_subjects es ON m.exam_subject_id = es.id
                     WHERE es.exam_id = :exam_id 
                     AND es.class_id = :class_id 
                     AND es.subject_id = :subject_id
                     AND m.teacher_id = :teacher_id 
                     AND m.status = 'approved'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':exam_id' => $examId,
                ':class_id' => $classId,
                ':subject_id' => $subjectId,
                ':teacher_id' => $teacherId
            ]);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['approved'] > 0;
            
        } catch (PDOException $e) {
            error_log("Error checking results approval: " . $e->getMessage());
            return false;
        }
    }


    /**
 * Get exam performance analytics
 */
public function getExamPerformance($examId, $classId, $subjectId, $teacherId) {
    try {
        $query = "SELECT 
                 COUNT(DISTINCT s.id) as total_students,
                 COUNT(DISTINCT m.student_id) as students_marked,
                 AVG(m.marks_obtained) as average_marks,
                 MAX(m.marks_obtained) as highest_marks,
                 MIN(m.marks_obtained) as lowest_marks,
                 e.total_marks,
                 e.passing_marks,
                 COUNT(CASE WHEN m.marks_obtained >= e.passing_marks THEN 1 END) as passed_count,
                 COUNT(CASE WHEN m.marks_obtained < e.passing_marks THEN 1 END) as failed_count,
                 ROUND((COUNT(CASE WHEN m.marks_obtained >= e.passing_marks THEN 1 END) * 100.0 / 
                       NULLIF(COUNT(DISTINCT m.student_id), 0)), 2) as pass_percentage
                 FROM students s
                 JOIN classes c ON s.class_id = c.id
                 JOIN exams e ON e.id = :exam_id
                 LEFT JOIN marks m ON m.exam_id = e.id AND m.student_id = s.id AND m.class_id = c.id
                 LEFT JOIN exam_subjects es ON m.exam_subject_id = es.id
                 WHERE c.id = :class_id
                 AND (es.subject_id = :subject_id OR es.subject_id IS NULL)
                 AND (es.teacher_id = :teacher_id OR es.teacher_id IS NULL)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':exam_id' => $examId,
            ':class_id' => $classId,
            ':subject_id' => $subjectId,
            ':teacher_id' => $teacherId
        ]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        
    } catch (PDOException $e) {
        error_log("Error getting exam performance: " . $e->getMessage());
        return [];
    }
}

    /**
     * Get grade distribution
     */
    public function getGradeDistribution($examId, $classId, $subjectId, $teacherId) {
        try {
            $query = "SELECT 
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 90 THEN 1 END) as a_plus,
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 80 AND (m.marks_obtained/es.max_marks)*100 < 90 THEN 1 END) as a,
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 75 AND (m.marks_obtained/es.max_marks)*100 < 80 THEN 1 END) as b_plus,
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 70 AND (m.marks_obtained/es.max_marks)*100 < 75 THEN 1 END) as b,
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 65 AND (m.marks_obtained/es.max_marks)*100 < 70 THEN 1 END) as c_plus,
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 60 AND (m.marks_obtained/es.max_marks)*100 < 65 THEN 1 END) as c,
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 50 AND (m.marks_obtained/es.max_marks)*100 < 60 THEN 1 END) as d,
                     COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 < 50 THEN 1 END) as f
                     FROM marks m
                     JOIN exam_subjects es ON m.exam_subject_id = es.id
                     WHERE es.exam_id = :exam_id 
                     AND es.class_id = :class_id
                     AND es.subject_id = :subject_id
                     AND m.teacher_id = :teacher_id
                     AND m.status = 'approved'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':exam_id' => $examId,
                ':class_id' => $classId,
                ':subject_id' => $subjectId,
                ':teacher_id' => $teacherId
            ]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting grade distribution: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get subject details
     */
    public function getSubjectDetails($subjectId) {
        try {
            $query = "SELECT * FROM subjects WHERE id = :subject_id";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':subject_id' => $subjectId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log("Error getting subject details: " . $e->getMessage());
            return null;
        }
    }

    /**
 * Test method to check database connectivity and basic operations
 */
public function testMarkSaving($examId, $classId, $subjectId, $studentId, $teacherId) {
    try {
        error_log("Testing mark saving functionality");
        
        // Test 1: Check if tables exist
        $tables = ['marks', 'exam_subjects', 'students', 'exams', 'classes', 'subjects'];
        foreach ($tables as $table) {
            try {
                $result = $this->conn->query("SELECT 1 FROM $table LIMIT 1");
                error_log("Table $table: EXISTS");
            } catch (Exception $e) {
                error_log("Table $table: MISSING - " . $e->getMessage());
                return false;
            }
        }
        
        // Test 2: Check if student exists
        $stmt = $this->conn->prepare("SELECT id FROM students WHERE id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        error_log("Student $studentId: " . ($student ? 'EXISTS' : 'MISSING'));
        
        // Test 3: Create test exam_subject
        $examSubjectId = $this->getOrCreateExamSubjectSimple($examId, $classId, $subjectId, $teacherId);
        error_log("Exam Subject ID: " . ($examSubjectId ?? 'FAILED'));
        
        return true;
        
    } catch (Exception $e) {
        error_log("Test failed: " . $e->getMessage());
        return false;
    }
}
}