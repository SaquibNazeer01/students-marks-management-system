<?php
class COEService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get COE dashboard statistics
     */
    public function getDashboardStatistics() {
        try {
            $query = "SELECT 
                     (SELECT COUNT(*) FROM exams) as total_exams,
                     (SELECT COUNT(*) FROM exams WHERE status = 'scheduled') as active_exams,
                     (SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active') as total_students,
                     (SELECT COUNT(*) FROM users WHERE role = 'student') as active_students,
                     (SELECT COUNT(*) FROM users WHERE role = 'teacher') as total_teachers,
                     (SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active') as active_teachers,
                     (SELECT COUNT(*) FROM results WHERE published_at IS NULL) as pending_approvals,
                     (SELECT COUNT(*) FROM exams WHERE exam_date = CURDATE()) as exams_today";

            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting COE dashboard statistics: " . $e->getMessage());
            return $this->getDefaultStats();
        }
    }

    /**
     * Get pending approvals
     */
    public function getPendingApprovals() {
        try {
            $query = "SELECT r.*, e.name as exam_name, c.name as class_name, 
                     u.full_name as teacher_name, u.username as teacher_username
                     FROM results r
                     JOIN exams e ON r.exam_id = e.id
                     JOIN classes c ON r.class_id = c.id
                     JOIN users u ON r.published_by = u.id
                     WHERE r.published_at IS NULL
                     ORDER BY r.created_at DESC
                     LIMIT 10";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting pending approvals: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent activities
     */
    public function getRecentActivities() {
        try {
            $query = "SELECT 
                     'exam_created' as type, e.name as title, 
                     'New exam created' as description, e.created_at,
                     u.full_name as user_name
                     FROM exams e
                     JOIN users u ON e.created_by = u.id
                     
                     UNION ALL
                     
                     SELECT 
                     'result_published' as type, e.name as title,
                     'Results published' as description, r.published_at as created_at,
                     u.full_name as user_name
                     FROM results r
                     JOIN exams e ON r.exam_id = e.id
                     JOIN users u ON r.published_by = u.id
                     WHERE r.published_at IS NOT NULL
                     
                     ORDER BY created_at DESC
                     LIMIT 10";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting recent activities: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get system health status
     */
    public function getSystemHealth() {
        try {
            // Check database connection
            $dbStatus = $this->conn->query("SELECT 1") !== false ? 'healthy' : 'unhealthy';
            
            // Check if essential tables exist
            $tables = ['users', 'students', 'teachers', 'exams', 'results', 'marks'];
            $missingTables = [];
            
            foreach ($tables as $table) {
                $result = $this->conn->query("SHOW TABLES LIKE '$table'");
                if ($result->rowCount() === 0) {
                    $missingTables[] = $table;
                }
            }
            
            // Check for pending migrations or updates
            $pendingUpdates = $this->checkPendingUpdates();
            
            return [
                'database' => $dbStatus,
                'missing_tables' => $missingTables,
                'pending_updates' => $pendingUpdates,
                'last_backup' => $this->getLastBackupDate(),
                'system_uptime' => $this->getSystemUptime()
            ];
            
        } catch (PDOException $e) {
            error_log("Error getting system health: " . $e->getMessage());
            return ['database' => 'unhealthy', 'missing_tables' => [], 'pending_updates' => 0];
        }
    }

    /**
     * Approve exam results
     */
    public function approveResults($resultId, $coeId) {
        try {
            $query = "UPDATE results 
                     SET published_at = NOW(), published_by = :coe_id
                     WHERE id = :result_id";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                ':coe_id' => $coeId,
                ':result_id' => $resultId
            ]);
            
        } catch (PDOException $e) {
            error_log("Error approving results: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Reject exam results
     */
    public function rejectResults($resultId, $reason, $coeId) {
        try {
            $query = "UPDATE results 
                     SET published_at = NULL, published_by = NULL,
                         rejection_reason = :reason, rejected_by = :coe_id,
                         rejected_at = NOW()
                     WHERE id = :result_id";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                ':reason' => $reason,
                ':coe_id' => $coeId,
                ':result_id' => $resultId
            ]);
            
        } catch (PDOException $e) {
            error_log("Error rejecting results: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Publish all pending results
     */
    public function publishAllPendingResults() {
        try {
            $query = "UPDATE results 
                     SET published_at = NOW(), published_by = 1
                     WHERE published_at IS NULL";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error publishing all results: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Approve all pending exams
     */
    public function approveAllPendingExams() {
        try {
            $query = "UPDATE exams 
                     SET status = 'approved', approved_by = 1, approved_at = NOW()
                     WHERE status = 'pending'";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute();
            
        } catch (PDOException $e) {
            error_log("Error approving all exams: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get exam statistics for charts
     */
    public function getExamStatistics($timeframe = 'monthly') {
        try {
            $dateFormat = $timeframe === 'monthly' ? '%Y-%m' : '%Y-%U';
            
            $query = "SELECT 
                     DATE_FORMAT(exam_date, :date_format) as period,
                     COUNT(*) as total_exams,
                     COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_exams,
                     COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_exams,
                     COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_exams
                     FROM exams
                     WHERE exam_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                     GROUP BY period
                     ORDER BY period DESC
                     LIMIT 12";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':date_format' => $dateFormat]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting exam statistics: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get user management statistics
     */
    public function getUserStatistics() {
        try {
            $query = "SELECT 
                     role,
                     COUNT(*) as total_users,
                     COUNT(CASE WHEN status = 'active' THEN 1 END) as active_users,
                     COUNT(CASE WHEN status = 'inactive' THEN 1 END) as inactive_users,
                     COUNT(CASE WHEN last_login >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_logins
                     FROM users
                     GROUP BY role";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting user statistics: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Generate comprehensive report
     */
    public function generateComprehensiveReport($startDate, $endDate) {
        try {
            $report = [];
            
            // Exam statistics
            $examQuery = "SELECT 
                         COUNT(*) as total_exams,
                         COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_exams,
                         COUNT(CASE WHEN status = 'scheduled' THEN 1 END) as scheduled_exams,
                         AVG(total_marks) as avg_total_marks
                         FROM exams
                         WHERE exam_date BETWEEN :start_date AND :end_date";
            
            $examStmt = $this->conn->prepare($examQuery);
            $examStmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
            $report['exam_stats'] = $examStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            
            // Result statistics
            $resultQuery = "SELECT 
                           COUNT(DISTINCT r.id) as total_results,
                           COUNT(DISTINCT r.student_id) as students_assessed,
                           AVG(ri.marks_obtained) as avg_marks,
                           COUNT(CASE WHEN ri.marks_obtained >= es.pass_marks THEN 1 END) as passed_students,
                           COUNT(CASE WHEN ri.marks_obtained < es.pass_marks THEN 1 END) as failed_students
                           FROM results r
                           JOIN result_items ri ON r.id = ri.result_id
                           JOIN exam_subjects es ON ri.exam_subject_id = es.id
                           WHERE r.published_at BETWEEN :start_date AND :end_date";
            
            $resultStmt = $this->conn->prepare($resultQuery);
            $resultStmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
            $report['result_stats'] = $resultStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            
            // Teacher performance
            $teacherQuery = "SELECT 
                            u.full_name as teacher_name,
                            COUNT(DISTINCT es.id) as subjects_handled,
                            COUNT(DISTINCT m.id) as marks_entered,
                            AVG(m.marks_obtained) as avg_marks_given
                            FROM users u
                            JOIN exam_subjects es ON u.id = es.teacher_id
                            LEFT JOIN marks m ON es.id = m.exam_subject_id
                            WHERE m.recorded_at BETWEEN :start_date AND :end_date
                            GROUP BY u.id
                            ORDER BY marks_entered DESC
                            LIMIT 10";
            
            $teacherStmt = $this->conn->prepare($teacherQuery);
            $teacherStmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
            $report['teacher_performance'] = $teacherStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
            return $report;
            
        } catch (PDOException $e) {
            error_log("Error generating comprehensive report: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Backup database
     */
    public function backupDatabase($backupPath = null) {
        try {
            if (!$backupPath) {
                $backupPath = '../../backups/' . date('Y-m-d_H-i-s') . '_backup.sql';
            }
            
            // Create backups directory if it doesn't exist
            if (!is_dir(dirname($backupPath))) {
                mkdir(dirname($backupPath), 0755, true);
            }
            
            // This is a simplified backup - in production, use mysqldump
            $tables = ['users', 'students', 'teachers', 'classes', 'subjects', 'exams', 'results', 'marks'];
            $backupContent = "";
            
            foreach ($tables as $table) {
                $backupContent .= "-- Table: $table\n";
                $stmt = $this->conn->query("SELECT * FROM $table");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($rows as $row) {
                    $columns = implode(', ', array_keys($row));
                    $values = implode(', ', array_map(function($value) {
                        return "'" . addslashes($value) . "'";
                    }, array_values($row)));
                    $backupContent .= "INSERT INTO $table ($columns) VALUES ($values);\n";
                }
                $backupContent .= "\n";
            }
            
            if (file_put_contents($backupPath, $backupContent)) {
                return ['success' => true, 'path' => $backupPath];
            } else {
                return ['success' => false, 'error' => 'Could not write backup file'];
            }
            
        } catch (PDOException $e) {
            error_log("Error backing up database: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // Helper methods
    private function getDefaultStats() {
        return [
            'total_exams' => 0,
            'active_exams' => 0,
            'total_students' => 0,
            'active_students' => 0,
            'total_teachers' => 0,
            'active_teachers' => 0,
            'pending_approvals' => 0,
            'exams_today' => 0
        ];
    }

    private function checkPendingUpdates() {
        // Simulate checking for updates
        return rand(0, 2);
    }

    private function getLastBackupDate() {
        $backupDir = '../../backups/';
        if (!is_dir($backupDir)) {
            return 'Never';
        }
        
        $files = glob($backupDir . '*.sql');
        if (empty($files)) {
            return 'Never';
        }
        
        $latestFile = max($files);
        return date('Y-m-d H:i:s', filemtime($latestFile));
    }

    private function getSystemUptime() {
        // Simulate system uptime
        $uptime = rand(3600, 86400 * 30); // 1 hour to 30 days in seconds
        return gmdate("d days, H:i:s", $uptime);
    }

    // Add this to COEService.php

/**
 * Publish exam results to make them visible to students
 */
public function publishExamResults($examId, $classId, $coeId) {
    try {
        // First, update the exam to published status
        $examQuery = "UPDATE exams SET is_published = 1 WHERE id = :exam_id";
        $examStmt = $this->conn->prepare($examQuery);
        $examStmt->execute([':exam_id' => $examId]);

        // Step 1: Update all draft marks to approved for this exam and class
        $approveDraftMarksQuery = "UPDATE marks SET status = 'approved', approved_at = NOW(), approved_by = :coe_id WHERE exam_id = :exam_id AND class_id = :class_id AND status = 'draft'";
        $approveDraftMarksStmt = $this->conn->prepare($approveDraftMarksQuery);
        $approveDraftMarksStmt->execute([
            ':coe_id' => $coeId,
            ':exam_id' => $examId,
            ':class_id' => $classId
        ]);
        $draftAffected = $approveDraftMarksStmt->rowCount();
        error_log("COE publish: draft->approved affected rows: $draftAffected for exam_id=$examId, class_id=$classId");

        // Step 2: Update all approved marks for this exam and class to be published
        $marksQuery = "UPDATE marks 
                      SET status = 'published', 
                          published_at = NOW(),
                          published_by = :coe_id
                      WHERE exam_id = :exam_id 
                      AND class_id = :class_id
                      AND status = 'approved'";

        $marksStmt = $this->conn->prepare($marksQuery);
        $marksStmt->execute([
            ':coe_id' => $coeId,
            ':exam_id' => $examId,
            ':class_id' => $classId
        ]);
        $publishedAffected = $marksStmt->rowCount();
        error_log("COE publish: approved->published affected rows: $publishedAffected for exam_id=$examId, class_id=$classId");
        return true;

    } catch (PDOException $e) {
        error_log("Error publishing exam results: " . $e->getMessage());
        return false;
    }
}

/**
 * Get exams ready for publishing (exams with approved marks that aren't published yet)
 */
public function getExamsReadyForPublishing() {
    try {
        $query = "SELECT 
                 e.id as exam_id,
                 e.name as exam_name,
                 e.exam_date,
                 c.id as class_id,
                 c.name as class_name,
                 COUNT(DISTINCT m.student_id) as students_with_approved_marks,
                 COUNT(DISTINCT s.id) as total_students,
                 e.is_published
                 FROM exams e
                 JOIN classes c ON EXISTS (
                     SELECT 1 FROM marks m2 
                     WHERE m2.exam_id = e.id AND m2.class_id = c.id
                 )
                 JOIN students s ON s.class_id = c.id
                 LEFT JOIN marks m ON m.exam_id = e.id 
                                 AND m.class_id = c.id 
                                 AND m.status = 'approved'
                 WHERE e.status = 'completed'
                 GROUP BY e.id, e.name, e.exam_date, c.id, c.name, e.is_published
                 HAVING students_with_approved_marks > 0
                 ORDER BY e.exam_date DESC, c.name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
    } catch (PDOException $e) {
        error_log("Error getting exams ready for publishing: " . $e->getMessage());
        return [];
    }
}
}
?>