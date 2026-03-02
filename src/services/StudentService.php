<?php
require_once 'AttendanceService.php';
class StudentService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get student by user ID
     */
    public function getStudentByUserId($userId) {
        try {
            $query = "SELECT s.*, u.full_name, u.email, c.name as class_name 
                     FROM students s
                     JOIN users u ON s.user_id = u.id
                     JOIN classes c ON s.class_id = c.id
                     WHERE s.user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting student: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create student record automatically if missing
     */
    public function createStudentRecord($userId) {
        try {
            // Get user details
            $userQuery = "SELECT full_name, email FROM users WHERE id = :user_id";
            $userStmt = $this->conn->prepare($userQuery);
            $userStmt->execute([':user_id' => $userId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return null;
            }
            
            // Get first available class
            $classQuery = "SELECT id FROM classes ORDER BY id LIMIT 1";
            $classStmt = $this->conn->prepare($classQuery);
            $classStmt->execute();
            $class = $classStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$class) {
                // Create a default class if none exists
                $createClassQuery = "INSERT INTO classes (name, code, description) 
                                   VALUES ('Class 10A', 'CLS10A', 'Default Class')";
                $this->conn->exec($createClassQuery);
                $classId = $this->conn->lastInsertId();
            } else {
                $classId = $class['id'];
            }
            
            // Generate roll number
            $rollNumber = 'S' . date('Y') . str_pad($userId, 4, '0', STR_PAD_LEFT);
            
            // Insert student record
            $insertQuery = "INSERT INTO students (user_id, class_id, roll_number, admission_date) 
                           VALUES (:user_id, :class_id, :roll_number, CURDATE())";
            $insertStmt = $this->conn->prepare($insertQuery);
            $insertStmt->execute([
                ':user_id' => $userId,
                ':class_id' => $classId,
                ':roll_number' => $rollNumber
            ]);
            
            // Return the created student record
            return $this->getStudentByUserId($userId);
            
        } catch (PDOException $e) {
            error_log("Error creating student record: " . $e->getMessage());
            return null;
        }
    }

    /**
 * Get student statistics with real data
 */
public function getStudentStatistics($studentId) {
    try {
        // Get student's class
        $studentQuery = "SELECT class_id FROM students WHERE id = :student_id";
        $studentStmt = $this->conn->prepare($studentQuery);
        $studentStmt->execute([':student_id' => $studentId]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            return $this->getDefaultStatistics();
        }
        
        $classId = $student['class_id'];
        
        // Get total exams taken by student
        $totalExamsQuery = "SELECT COUNT(DISTINCT m.exam_id) as total_exams
                           FROM marks m
                           JOIN exams e ON m.exam_id = e.id
                           WHERE m.student_id = :student_id
                           AND m.class_id = :class_id
                           AND m.status = 'approved'";
        
        $stmt = $this->conn->prepare($totalExamsQuery);
        $stmt->execute([':student_id' => $studentId, ':class_id' => $classId]);
        $totalExamsResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalExams = $totalExamsResult['total_exams'] ?? 0;
        
        // Get passed exams
        $passedExamsQuery = "SELECT COUNT(DISTINCT m.exam_id) as passed_exams
                            FROM marks m
                            JOIN exam_subjects es ON m.exam_subject_id = es.id
                            JOIN exams e ON m.exam_id = e.id
                            WHERE m.student_id = :student_id
                            AND m.class_id = :class_id
                            AND m.status = 'approved'
                            AND m.marks_obtained >= es.pass_marks";
        
        $stmt = $this->conn->prepare($passedExamsQuery);
        $stmt->execute([':student_id' => $studentId, ':class_id' => $classId]);
        $passedExamsResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $passedExams = $passedExamsResult['passed_exams'] ?? 0;
        
        // Get overall percentage
        $percentageQuery = "SELECT AVG((m.marks_obtained / es.max_marks) * 100) as overall_percentage
                           FROM marks m
                           JOIN exam_subjects es ON m.exam_subject_id = es.id
                           WHERE m.student_id = :student_id
                           AND m.class_id = :class_id
                           AND m.status = 'approved'";
        
        $stmt = $this->conn->prepare($percentageQuery);
        $stmt->execute([':student_id' => $studentId, ':class_id' => $classId]);
        $percentageResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $overallPercentage = $percentageResult['overall_percentage'] ? round($percentageResult['overall_percentage'], 1) : 0;
        
        // Get class rank (simplified - based on average percentage)
        $rankQuery = "SELECT 
                     student_id,
                     AVG((marks_obtained / max_marks) * 100) as avg_percentage
                     FROM (
                         SELECT m.student_id, m.marks_obtained, es.max_marks
                         FROM marks m
                         JOIN exam_subjects es ON m.exam_subject_id = es.id
                         WHERE m.class_id = :class_id
                         AND m.status = 'approved'
                     ) as student_marks
                     GROUP BY student_id
                     ORDER BY avg_percentage DESC";
        
        $stmt = $this->conn->prepare($rankQuery);
        $stmt->execute([':class_id' => $classId]);
        $rankResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $classRank = 'N/A';
        foreach ($rankResults as $index => $rank) {
            if ($rank['student_id'] == $studentId) {
                $classRank = '#' . ($index + 1);
                break;
            }
        }
        
        // Get real attendance data
        $attendanceService = new AttendanceService($this->conn);
        $attendancePercentage = $attendanceService->getStudentAttendancePercentage($studentId);
        
        // Get total subjects count
        $subjectsQuery = "SELECT COUNT(DISTINCT cs.subject_id) as total_subjects
                         FROM class_subjects cs
                         JOIN students s ON s.class_id = cs.class_id
                         WHERE s.id = :student_id";
        $subjectsStmt = $this->conn->prepare($subjectsQuery);
        $subjectsStmt->execute([':student_id' => $studentId]);
        $subjectsResult = $subjectsStmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'overall_percentage' => $overallPercentage,
            'class_rank' => $classRank,
            'total_subjects' => $subjectsResult['total_subjects'] ?? 0,
            'upcoming_exams' => $this->getUpcomingExamsCount($studentId),
            'total_exams' => $totalExams,
            'passed_exams' => $passedExams,
            'attendance_percentage' => $attendancePercentage
        ];
        
    } catch (PDOException $e) {
        error_log("Error getting student statistics: " . $e->getMessage());
        return $this->getDefaultStatistics();
    }
}

/**
 * Get count of upcoming exams
 */
private function getUpcomingExamsCount($studentId) {
    try {
        // Get student's class
        $studentQuery = "SELECT class_id FROM students WHERE id = :student_id";
        $studentStmt = $this->conn->prepare($studentQuery);
        $studentStmt->execute([':student_id' => $studentId]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            return 0;
        }
        
        $classId = $student['class_id'];
        
        $query = "SELECT COUNT(*) as upcoming_count
                 FROM exams e
                 WHERE e.exam_date >= CURDATE()
                 AND e.status IN ('scheduled', 'active')
                 AND e.is_published = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['upcoming_count'] ?? 0;
        
    } catch (PDOException $e) {
        error_log("Error getting upcoming exams count: " . $e->getMessage());
        return 0;
    }
}
    /**
     * Get recent results
     */
    public function getRecentResults($studentId, $limit = 5) {
        try {
            // Sample data - replace with actual database queries
            return [
                [
                    'subject_name' => 'Mathematics',
                    'exam_name' => 'Mid-Term Examination',
                    'marks_obtained' => 87,
                    'max_marks' => 100,
                    'percentage' => 87.0,
                    'grade' => 'A',
                    'grade_color' => 'bg-green-100 text-green-800'
                ],
                [
                    'subject_name' => 'Physics',
                    'exam_name' => 'Quiz 1',
                    'marks_obtained' => 42,
                    'max_marks' => 50,
                    'percentage' => 84.0,
                    'grade' => 'B+',
                    'grade_color' => 'bg-blue-100 text-blue-800'
                ],
                [
                    'subject_name' => 'Chemistry',
                    'exam_name' => 'Assignment 2',
                    'marks_obtained' => 18,
                    'max_marks' => 20,
                    'percentage' => 90.0,
                    'grade' => 'A+',
                    'grade_color' => 'bg-green-100 text-green-800'
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Error getting recent results: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get upcoming exams
     */
    public function getUpcomingExams($studentId, $limit = 5) {
        try {
            // Sample data - replace with actual database queries
            return [
                [
                    'exam_name' => 'Final Examination',
                    'subject_name' => 'Mathematics',
                    'exam_date' => date('Y-m-d', strtotime('+7 days')),
                    'start_time' => '10:00',
                    'end_time' => '12:00',
                    'room_number' => 'B-205'
                ],
                [
                    'exam_name' => 'Physics Practical',
                    'subject_name' => 'Physics',
                    'exam_date' => date('Y-m-d', strtotime('+10 days')),
                    'start_time' => '14:00',
                    'end_time' => '16:00',
                    'room_number' => 'Lab-1'
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Error getting upcoming exams: " . $e->getMessage());
            return [];
        }
    }


/**
 * Get all published results for student
 */
public function getAllResults($studentId) {
    try {
        // Get student's class
        $studentQuery = "SELECT class_id FROM students WHERE id = :student_id";
        $studentStmt = $this->conn->prepare($studentQuery);
        $studentStmt->execute([':student_id' => $studentId]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            return [];
        }
        
        $classId = $student['class_id'];
        
        $query = "SELECT 
                 e.name as exam_name,
                 s.name as subject_name,
                 m.marks_obtained,
                 es.max_marks,
                 ROUND((m.marks_obtained / es.max_marks) * 100, 2) as percentage,
                 m.grade,
                 e.exam_date,
                 m.status,
                 CASE 
                     WHEN m.marks_obtained >= es.pass_marks THEN 'Pass'
                     ELSE 'Fail'
                 END as result_status,
                 CASE 
                     WHEN m.marks_obtained >= es.pass_marks THEN 'bg-green-100 text-green-800'
                     ELSE 'bg-red-100 text-red-800'
                 END as status_color,
                 CASE 
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 90 THEN 'A+' 
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 80 THEN 'A'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 75 THEN 'B+'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 70 THEN 'B'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 65 THEN 'C+'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 60 THEN 'C'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 50 THEN 'D'
                     ELSE 'F'
                 END as calculated_grade,
                 CASE 
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 90 THEN 'bg-green-100 text-green-800'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 80 THEN 'bg-green-100 text-green-800'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 75 THEN 'bg-blue-100 text-blue-800'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 70 THEN 'bg-blue-100 text-blue-800'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 65 THEN 'bg-yellow-100 text-yellow-800'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 60 THEN 'bg-yellow-100 text-yellow-800'
                     WHEN (m.marks_obtained / es.max_marks) * 100 >= 50 THEN 'bg-orange-100 text-orange-800'
                     ELSE 'bg-red-100 text-red-800'
                 END as grade_color
                 FROM marks m
                 JOIN exams e ON m.exam_id = e.id
                 JOIN exam_subjects es ON m.exam_subject_id = es.id
                 JOIN subjects s ON es.subject_id = s.id
                 WHERE m.student_id = :student_id
                 AND m.class_id = :class_id
                 AND m.status = 'approved'  -- Only show approved marks
                 AND e.is_published = 1     -- Only show published exams
                 ORDER BY e.exam_date DESC, s.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([
            ':student_id' => $studentId,
            ':class_id' => $classId
        ]);
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
        // Format the results with proper grade and status
        foreach ($results as &$result) {
            // Use calculated grade if grade is not set
            $result['grade'] = $result['grade'] ?: $result['calculated_grade'];
            $result['status'] = $result['result_status'];
        }
        
        return $results;
        
    } catch (PDOException $e) {
        error_log("Error getting all results: " . $e->getMessage());
        return [];
    }
}

    /**
 * Get exam schedule for student (both upcoming and completed exams)
 */
public function getExamSchedule($studentId) {
    try {
        // First get student's class
        $studentQuery = "SELECT s.class_id, c.name as class_name 
                        FROM students s 
                        JOIN classes c ON s.class_id = c.id 
                        WHERE s.id = :student_id";
        $studentStmt = $this->conn->prepare($studentQuery);
        $studentStmt->execute([':student_id' => $studentId]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) {
            return ['upcoming' => [], 'completed' => []];
        }
        
        $classId = $student['class_id'];
        $className = $student['class_name'];
        
        // Get all exams that are published and relevant to the student's academic level
        // For now, we'll show all published exams. Later you can filter by academic_term_id if needed
        $query = "SELECT 
                 e.id as exam_id,
                 e.name as exam_name,
                 e.exam_date,
                 e.total_marks,
                 e.passing_marks,
                 e.description,
                 e.status as exam_status,
                 e.exam_type,
                 e.is_published,
                 at.name as academic_term_name,
                 u.full_name as created_by_name,
                 CASE 
                     WHEN e.exam_date < CURDATE() THEN 'completed'
                     WHEN e.exam_date = CURDATE() THEN 'today'
                     ELSE 'upcoming'
                 END as schedule_status
                 FROM exams e
                 LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                 LEFT JOIN users u ON e.created_by = u.id
                 WHERE e.is_published = 1
                 AND e.status IN ('scheduled', 'active', 'completed')
                 AND e.exam_date IS NOT NULL
                 ORDER BY e.exam_date ASC, e.name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $allExams = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
        // Separate upcoming and completed exams
        $upcomingExams = [];
        $completedExams = [];
        
        foreach ($allExams as $exam) {
            // Add default times since they're not in exams table
            $startTime = '09:00'; // Default start time
            $endTime = '12:00';   // Default end time
            
            $formattedExam = [
                'exam_name' => $exam['exam_name'],
                'subject_name' => 'General', // Since exams are not subject-specific in your current setup
                'exam_date' => $exam['exam_date'],
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room_number' => 'To be announced',
                'teacher_name' => $exam['created_by_name'] ?? 'COE',
                'class_name' => $className,
                'total_marks' => $exam['total_marks'],
                'passing_marks' => $exam['passing_marks'],
                'description' => $exam['description'],
                'exam_type' => $exam['exam_type'],
                'exam_status' => $exam['exam_status'],
                'academic_term' => $exam['academic_term_name']
            ];
            
            if ($exam['schedule_status'] === 'completed') {
                $completedExams[] = $formattedExam;
            } else {
                $upcomingExams[] = $formattedExam;
            }
        }
        
        return [
            'upcoming' => $upcomingExams,
            'completed' => $completedExams
        ];
        
    } catch (PDOException $e) {
        error_log("Error getting exam schedule: " . $e->getMessage());
        return ['upcoming' => [], 'completed' => []];
    }
}

    /**
     * Get performance trend
     */
    public function getPerformanceTrend($studentId) {
        // Return empty for now - can implement later
        return [];
    }

    /**
     * Default statistics
     */
    private function getDefaultStatistics() {
        return [
            'overall_percentage' => 0,
            'class_rank' => 'N/A',
            'total_subjects' => 0,
            'upcoming_exams' => 0,
            'total_exams' => 0,
            'passed_exams' => 0,
            'attendance_percentage' => 0
        ];
    }

    /**
     * Get student assignments
     */
    public function getStudentAssignments($studentId) {
        try {
            // Sample assignments data
            return [
                [
                    'id' => 1,
                    'subject' => 'Mathematics',
                    'title' => 'Algebra Problem Set #3',
                    'description' => 'Chapter 5: Quadratic Equations',
                    'due_date' => '2024-12-15',
                    'status' => 'pending',
                    'max_marks' => 20,
                    'obtained_marks' => null
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Error getting student assignments: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get student by ID (helper method)
     */
    private function getStudentById($studentId) {
        try {
            $query = "SELECT s.*, u.full_name, u.email, c.name as class_name, c.id as class_id
                     FROM students s
                     JOIN users u ON s.user_id = u.id
                     JOIN classes c ON s.class_id = c.id
                     WHERE s.id = :student_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':student_id' => $studentId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting student by ID: " . $e->getMessage());
            return null;
        }
    }

    /**
 * Get student attendance summary
 */
public function getStudentAttendanceSummary($studentId, $month = null) {
    if (!$month) {
        $month = date('Y-m');
    }
    
    try {
        $attendanceService = new AttendanceService($this->conn);
        
        // Get detailed attendance by subject
        $subjectAttendance = $attendanceService->getStudentSubjectsWithAttendance($studentId, $month);
        
        // Calculate overall percentage (weighted average by total classes per subject)
        $totalClasses = array_sum(array_column($subjectAttendance, 'total_classes'));
        $totalPresent = array_sum(array_column($subjectAttendance, 'present_count'));
        $overallPercentage = $totalClasses > 0 ? round(($totalPresent / $totalClasses) * 100, 2) : 0;
        
        // Get recent attendance records
        $recentRecords = $attendanceService->getStudentRecentAttendance($studentId, 10);
        
        return [
            'overall_percentage' => $overallPercentage,
            'subject_attendance' => $subjectAttendance,
            'recent_records' => $recentRecords,
            'total_present' => array_sum(array_column($subjectAttendance, 'present_count')),
            'total_absent' => array_sum(array_column($subjectAttendance, 'absent_count')),
            'total_late' => array_sum(array_column($subjectAttendance, 'late_count')),
            'total_classes' => $totalClasses
        ];
        
    } catch (PDOException $e) {
        error_log("Error getting student attendance summary: " . $e->getMessage());
        return $this->getEmptyAttendanceSummary();
    }
}

/**
 * Get student attendance for a specific month
 */
public function getStudentMonthlyAttendance($studentId, $yearMonth) {
    try {
        $attendanceService = new AttendanceService($this->conn);
        return $attendanceService->getStudentMonthlyAttendance($studentId, $yearMonth);
        
    } catch (PDOException $e) {
        error_log("Error getting monthly attendance: " . $e->getMessage());
        return [];
    }
}

/**
 * Get student's subjects with attendance status
 */
public function getStudentSubjects($studentId) {
    try {
        $attendanceService = new AttendanceService($this->conn);
        return $attendanceService->getStudentSubjectsWithAttendance($studentId);
        
    } catch (PDOException $e) {
        error_log("Error getting student subjects: " . $e->getMessage());
        return [];
    }
}

    /**
     * Empty attendance summary
     */
    private function getEmptyAttendanceSummary() {
        return [
            'overall_percentage' => 0,
            'subject_attendance' => [],
            'recent_records' => [],
            'total_present' => 0,
            'total_absent' => 0,
            'total_late' => 0
        ];
    }

   /**
 * Get student classes
 */
public function getStudentClasses($studentId) {
    try {
        $query = "SELECT c.* 
                 FROM classes c
                 JOIN students s ON s.class_id = c.id
                 WHERE s.id = :student_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':student_id' => $studentId]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Error getting student classes: " . $e->getMessage());
        return [];
    }
}
}
?>