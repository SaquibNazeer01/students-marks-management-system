<?php
class PerformanceService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get comprehensive individual student performance with real data
     */
    public function getStudentPerformance($studentId, $subjectId = null) {
        try {
            // Basic student performance data with real calculations
            $query = "SELECT 
                     COUNT(DISTINCT m.exam_id) as total_exams,
                     AVG(m.marks_obtained) as average_marks,
                     MAX(m.marks_obtained) as best_score,
                     MIN(m.marks_obtained) as worst_score,
                     (SELECT COUNT(DISTINCT s2.id) FROM students s2 WHERE s2.class_id = s.class_id) as class_size,
                     COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) as passed_exams,
                     AVG((m.marks_obtained/es.max_marks)*100) as overall_percentage
                     FROM marks m
                     JOIN students s ON m.student_id = s.id
                     JOIN exam_subjects es ON m.exam_subject_id = es.id
                     WHERE m.student_id = :student_id AND m.status = 'approved'";
            
            $params = [':student_id' => $studentId];
            
            if ($subjectId) {
                $query .= " AND es.subject_id = :subject_id";
                $params[':subject_id'] = $subjectId;
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $basicStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Subject-wise performance with real trend analysis
            $subjectQuery = "SELECT 
                           s.id as subject_id,
                           s.name as subject_name,
                           s.code as subject_code,
                           COUNT(DISTINCT m.exam_id) as exam_count,
                           AVG(m.marks_obtained) as average_marks,
                           MAX(m.marks_obtained) as best_score,
                           MIN(m.marks_obtained) as worst_score,
                           AVG(es.max_marks) as max_marks,
                           AVG((m.marks_obtained/es.max_marks)*100) as percentage,
                           STDDEV(m.marks_obtained) as score_std_dev
                           FROM marks m
                           JOIN exam_subjects es ON m.exam_subject_id = es.id
                           JOIN subjects s ON es.subject_id = s.id
                           WHERE m.student_id = :student_id AND m.status = 'approved'
                           GROUP BY s.id, s.name, s.code
                           ORDER BY percentage DESC";
            
            $subjectStmt = $this->conn->prepare($subjectQuery);
            $subjectStmt->execute([':student_id' => $studentId]);
            $subjectPerformance = $subjectStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Performance trend over time
            $trendQuery = "SELECT 
                          e.name as exam_name,
                          e.exam_date,
                          m.marks_obtained,
                          es.max_marks,
                          (m.marks_obtained/es.max_marks)*100 as percentage,
                          s.name as subject_name
                          FROM marks m
                          JOIN exam_subjects es ON m.exam_subject_id = es.id
                          JOIN exams e ON es.exam_id = e.id
                          JOIN subjects s ON es.subject_id = s.id
                          WHERE m.student_id = :student_id AND m.status = 'approved'
                          ORDER BY e.exam_date ASC";
            
            $trendStmt = $this->conn->prepare($trendQuery);
            $trendStmt->execute([':student_id' => $studentId]);
            $performanceTrend = $trendStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Add grades, trends, and analytics
            foreach ($subjectPerformance as &$subject) {
                $subject['grade'] = $this->calculateGrade($subject['percentage']);
                $subject['grade_color'] = $this->getGradeColor($subject['grade']);
                $subject['trend'] = $this->calculateRealTrend($studentId, $subject['subject_id']);
                $subject['trend_icon'] = $subject['trend'] === 'improving' ? 'up' : ($subject['trend'] === 'declining' ? 'down' : 'right');
                $subject['trend_color'] = $subject['trend'] === 'improving' ? 'green-600' : ($subject['trend'] === 'declining' ? 'red-600' : 'gray-600');
                $subject['consistency'] = $this->calculateConsistency($subject['score_std_dev'], $subject['average_marks']);
            }
            
            return [
                'overall_percentage' => round($basicStats['overall_percentage'] ?? 0, 2),
                'total_exams' => $basicStats['total_exams'] ?? 0,
                'average_marks' => round($basicStats['average_marks'] ?? 0, 2),
                'passed_exams' => $basicStats['passed_exams'] ?? 0,
                'class_size' => $basicStats['class_size'] ?? 0,
                'best_score' => $basicStats['best_score'] ?? 0,
                'worst_score' => $basicStats['worst_score'] ?? 0,
                'rank' => $this->calculateStudentRank($studentId),
                'attendance' => $this->getStudentAttendance($studentId),
                'subjects' => $subjectPerformance,
                'performance_trend' => $performanceTrend,
                'weak_areas' => $this->identifyWeakAreas($subjectPerformance),
                'strengths' => $this->identifyStrengths($subjectPerformance)
            ];
            
        } catch (PDOException $e) {
            error_log("Error getting student performance: " . $e->getMessage());
            return $this->getDefaultPerformanceData();
        }
    }

    /**
     * Get comprehensive class performance analytics
     */
    public function getClassPerformance($classId, $subjectId = null) {
        try {
            // Class basic stats with real calculations
            $query = "SELECT 
                     COUNT(DISTINCT s.id) as total_students,
                     AVG(m.marks_obtained) as average_marks,
                     AVG((m.marks_obtained/es.max_marks)*100) as average_percentage,
                     MAX(m.marks_obtained) as highest_marks,
                     MIN(m.marks_obtained) as lowest_marks,
                     COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) as passed_count,
                     COUNT(CASE WHEN m.marks_obtained < es.pass_marks THEN 1 END) as failed_count,
                     (COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) * 100.0 / COUNT(*)) as pass_percentage,
                     STDDEV(m.marks_obtained) as marks_std_dev
                     FROM marks m
                     JOIN students s ON m.student_id = s.id
                     JOIN exam_subjects es ON m.exam_subject_id = es.id
                     WHERE s.class_id = :class_id AND m.status = 'approved'";
            
            $params = [':class_id' => $classId];
            
            if ($subjectId) {
                $query .= " AND es.subject_id = :subject_id";
                $params[':subject_id'] = $subjectId;
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $classStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Grade distribution with real data
            $gradeQuery = "SELECT 
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 90 THEN 1 END) as grade_a_plus,
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 80 AND (m.marks_obtained/es.max_marks)*100 < 90 THEN 1 END) as grade_a,
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 75 AND (m.marks_obtained/es.max_marks)*100 < 80 THEN 1 END) as grade_b_plus,
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 70 AND (m.marks_obtained/es.max_marks)*100 < 75 THEN 1 END) as grade_b,
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 65 AND (m.marks_obtained/es.max_marks)*100 < 70 THEN 1 END) as grade_c_plus,
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 60 AND (m.marks_obtained/es.max_marks)*100 < 65 THEN 1 END) as grade_c,
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 >= 50 AND (m.marks_obtained/es.max_marks)*100 < 60 THEN 1 END) as grade_d,
                          COUNT(CASE WHEN (m.marks_obtained/es.max_marks)*100 < 50 THEN 1 END) as grade_f
                          FROM marks m
                          JOIN students s ON m.student_id = s.id
                          JOIN exam_subjects es ON m.exam_subject_id = es.id
                          WHERE s.class_id = :class_id AND m.status = 'approved'";
            
            if ($subjectId) {
                $gradeQuery .= " AND es.subject_id = :subject_id";
            }
            
            $gradeStmt = $this->conn->prepare($gradeQuery);
            $gradeStmt->execute($params);
            $gradeDistribution = $gradeStmt->fetch(PDO::FETCH_ASSOC);
            
            // Top performers with comprehensive data
            $topPerformersQuery = "SELECT 
                                  s.id, 
                                  u.full_name, 
                                  s.roll_number,
                                  AVG((m.marks_obtained/es.max_marks)*100) as percentage,
                                  MAX(m.marks_obtained) as best_score,
                                  COUNT(DISTINCT m.exam_id) as exams_taken,
                                  (SELECT sub.name FROM subjects sub 
                                   JOIN exam_subjects es2 ON sub.id = es2.subject_id 
                                   JOIN marks m2 ON es2.id = m2.exam_subject_id 
                                   WHERE m2.student_id = s.id AND m2.status = 'approved'
                                   ORDER BY m2.marks_obtained DESC LIMIT 1) as best_subject,
                                  (SELECT sub.name FROM subjects sub 
                                   JOIN exam_subjects es2 ON sub.id = es2.subject_id 
                                   JOIN marks m2 ON es2.id = m2.exam_subject_id 
                                   WHERE m2.student_id = s.id AND m2.status = 'approved'
                                   ORDER BY m2.marks_obtained ASC LIMIT 1) as weak_subject
                                  FROM marks m
                                  JOIN students s ON m.student_id = s.id
                                  JOIN users u ON s.user_id = u.id
                                  JOIN exam_subjects es ON m.exam_subject_id = es.id
                                  WHERE s.class_id = :class_id AND m.status = 'approved'";
            
            if ($subjectId) {
                $topPerformersQuery .= " AND es.subject_id = :subject_id";
            }
            
            $topPerformersQuery .= " GROUP BY s.id, u.full_name, s.roll_number
                                   HAVING COUNT(m.id) > 0
                                   ORDER BY percentage DESC
                                   LIMIT 10";
            
            $topStmt = $this->conn->prepare($topPerformersQuery);
            $topStmt->execute($params);
            $topPerformers = $topStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Subject-wise class performance
            $subjectPerformanceQuery = "SELECT 
                                       s.id as subject_id,
                                       s.name as subject_name,
                                       AVG((m.marks_obtained/es.max_marks)*100) as average_percentage,
                                       COUNT(DISTINCT m.student_id) as students_assessed,
                                       COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) as passed_count,
                                       (COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) * 100.0 / COUNT(*)) as pass_rate
                                       FROM marks m
                                       JOIN exam_subjects es ON m.exam_subject_id = es.id
                                       JOIN subjects s ON es.subject_id = s.id
                                       JOIN students st ON m.student_id = st.id
                                       WHERE st.class_id = :class_id AND m.status = 'approved'
                                       GROUP BY s.id, s.name
                                       ORDER BY average_percentage DESC";
            
            $subjectStmt = $this->conn->prepare($subjectPerformanceQuery);
            $subjectStmt->execute([':class_id' => $classId]);
            $subjectPerformance = $subjectStmt->fetchAll(PDO::FETCH_ASSOC);
            
            return array_merge($classStats ?: [], $gradeDistribution ?: [], [
                'top_performers' => $topPerformers,
                'subject_performance' => $subjectPerformance,
                'performance_consistency' => $this->calculateClassConsistency($classStats['marks_std_dev'] ?? 0),
                'improvement_areas' => $this->identifyClassImprovementAreas($subjectPerformance)
            ]);
            
        } catch (PDOException $e) {
            error_log("Error getting class performance: " . $e->getMessage());
            return $this->getDefaultPerformanceData();
        }
    }

    /**
     * Get advanced teacher performance analytics
     */
    public function getTeacherPerformanceSummary($teacherId) {
        try {
            // Comprehensive teacher statistics
            $query = "SELECT 
                     COUNT(DISTINCT s.id) as total_students,
                     COUNT(DISTINCT cs.subject_id) as total_subjects,
                     COUNT(DISTINCT cs.class_id) as total_classes,
                     AVG((m.marks_obtained/es.max_marks)*100) as average_performance,
                     COUNT(DISTINCT m.exam_id) as total_exams_conducted,
                     COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) as total_passed,
                     (COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) * 100.0 / COUNT(*)) as overall_pass_rate
                     FROM class_subjects cs
                     JOIN classes c ON cs.class_id = c.id
                     JOIN students s ON s.class_id = c.id
                     LEFT JOIN marks m ON m.student_id = s.id
                     LEFT JOIN exam_subjects es ON m.exam_subject_id = es.id AND es.teacher_id = cs.teacher_id
                     WHERE cs.teacher_id = :teacher_id AND (m.status = 'approved' OR m.status IS NULL)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            $teacherStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Class-wise performance with trends
            $classQuery = "SELECT 
                          c.id, 
                          c.name,
                          COUNT(DISTINCT s.id) as student_count,
                          AVG((m.marks_obtained/es.max_marks)*100) as average_percentage,
                          COUNT(DISTINCT m.exam_id) as exams_conducted,
                          COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) as passed_students,
                          (COUNT(CASE WHEN m.marks_obtained >= es.pass_marks THEN 1 END) * 100.0 / COUNT(*)) as pass_rate
                          FROM class_subjects cs
                          JOIN classes c ON cs.class_id = c.id
                          JOIN students s ON s.class_id = c.id
                          LEFT JOIN marks m ON m.student_id = s.id
                          LEFT JOIN exam_subjects es ON m.exam_subject_id = es.id AND es.teacher_id = cs.teacher_id
                          WHERE cs.teacher_id = :teacher_id AND (m.status = 'approved' OR m.status IS NULL)
                          GROUP BY c.id, c.name
                          ORDER BY average_percentage DESC";
            
            $classStmt = $this->conn->prepare($classQuery);
            $classStmt->execute([':teacher_id' => $teacherId]);
            $classPerformance = $classStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Subject-wise performance
            $subjectQuery = "SELECT 
                            s.id,
                            s.name,
                            COUNT(DISTINCT c.id) as classes_taught,
                            AVG((m.marks_obtained/es.max_marks)*100) as average_percentage,
                            COUNT(DISTINCT m.student_id) as students_assessed
                            FROM class_subjects cs
                            JOIN subjects s ON cs.subject_id = s.id
                            JOIN classes c ON cs.class_id = c.id
                            LEFT JOIN marks m ON m.teacher_id = cs.teacher_id
                            LEFT JOIN exam_subjects es ON m.exam_subject_id = es.id
                            WHERE cs.teacher_id = :teacher_id AND (m.status = 'approved' OR m.status IS NULL)
                            GROUP BY s.id, s.name
                            ORDER BY average_percentage DESC";
            
            $subjectStmt = $this->conn->prepare($subjectQuery);
            $subjectStmt->execute([':teacher_id' => $teacherId]);
            $subjectPerformance = $subjectStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Performance over time (last 6 months)
            $monthlyQuery = "SELECT 
                            DATE_FORMAT(e.exam_date, '%Y-%m') as month,
                            AVG((m.marks_obtained/es.max_marks)*100) as monthly_average,
                            COUNT(DISTINCT m.student_id) as students_assessed
                            FROM marks m
                            JOIN exam_subjects es ON m.exam_subject_id = es.id
                            JOIN exams e ON es.exam_id = e.id
                            WHERE m.teacher_id = :teacher_id 
                            AND m.status = 'approved'
                            AND e.exam_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                            GROUP BY DATE_FORMAT(e.exam_date, '%Y-%m')
                            ORDER BY month ASC";
            
            $monthlyStmt = $this->conn->prepare($monthlyQuery);
            $monthlyStmt->execute([':teacher_id' => $teacherId]);
            $monthlyTrend = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);
            
            return array_merge($teacherStats ?: [], [
                'class_performance' => $classPerformance,
                'subject_performance' => $subjectPerformance,
                'monthly_trend' => $monthlyTrend,
                'average_performance' => round($teacherStats['average_performance'] ?? 0, 2),
                'overall_pass_rate' => round($teacherStats['overall_pass_rate'] ?? 0, 2)
            ]);
            
        } catch (PDOException $e) {
            error_log("Error getting teacher performance summary: " . $e->getMessage());
            return $this->getDefaultPerformanceData();
        }
    }

    /**
     * Get performance comparison data
     */
    public function getPerformanceComparison($studentId, $comparisonType = 'class') {
        try {
            $comparisonData = [];
            
            if ($comparisonType === 'class') {
                // Compare with class average
                $query = "SELECT 
                         s.id as student_id,
                         u.full_name,
                         AVG((m.marks_obtained/es.max_marks)*100) as average_percentage,
                         COUNT(DISTINCT m.exam_id) as exams_taken
                         FROM marks m
                         JOIN students s ON m.student_id = s.id
                         JOIN users u ON s.user_id = u.id
                         JOIN exam_subjects es ON m.exam_subject_id = es.id
                         WHERE s.class_id = (SELECT class_id FROM students WHERE id = :student_id)
                         AND m.status = 'approved'
                         GROUP BY s.id, u.full_name
                         HAVING exams_taken > 0
                         ORDER BY average_percentage DESC";
                
                $stmt = $this->conn->prepare($query);
                $stmt->execute([':student_id' => $studentId]);
                $classData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $studentRank = 0;
                foreach ($classData as $index => $student) {
                    if ($student['student_id'] == $studentId) {
                        $studentRank = $index + 1;
                        break;
                    }
                }
                
                $comparisonData = [
                    'type' => 'class',
                    'total_students' => count($classData),
                    'student_rank' => $studentRank,
                    'class_average' => array_sum(array_column($classData, 'average_percentage')) / count($classData),
                    'top_performer' => $classData[0] ?? null,
                    'distribution' => $this->calculateDistribution($classData)
                ];
            }
            
            return $comparisonData;
            
        } catch (PDOException $e) {
            error_log("Error getting performance comparison: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get predictive analytics for student
     */
    public function getPredictiveAnalytics($studentId) {
        try {
            $query = "SELECT 
                     s.name as subject_name,
                     AVG((m.marks_obtained/es.max_marks)*100) as current_percentage,
                     COUNT(m.id) as data_points,
                     STDDEV((m.marks_obtained/es.max_marks)*100) as volatility,
                     (AVG((m.marks_obtained/es.max_marks)*100) + 
                      (STDDEV((m.marks_obtained/es.max_marks)*100) * 0.5)) as predicted_score
                     FROM marks m
                     JOIN exam_subjects es ON m.exam_subject_id = es.id
                     JOIN subjects s ON es.subject_id = s.id
                     WHERE m.student_id = :student_id AND m.status = 'approved'
                     GROUP BY s.id, s.name
                     HAVING data_points >= 2";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':student_id' => $studentId]);
            $predictions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $overallPrediction = 0;
            $confidentPredictions = 0;
            
            foreach ($predictions as $prediction) {
                if ($prediction['volatility'] < 15) { // Low volatility = more confident prediction
                    $overallPrediction += $prediction['predicted_score'];
                    $confidentPredictions++;
                }
            }
            
            return [
                'subject_predictions' => $predictions,
                'overall_prediction' => $confidentPredictions > 0 ? $overallPrediction / $confidentPredictions : 0,
                'confidence_level' => $this->calculateConfidenceLevel($predictions)
            ];
            
        } catch (PDOException $e) {
            error_log("Error getting predictive analytics: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Calculate real performance trend based on historical data
     */
    private function calculateRealTrend($studentId, $subjectId) {
        try {
            $query = "SELECT 
                     e.exam_date,
                     (m.marks_obtained/es.max_marks)*100 as percentage
                     FROM marks m
                     JOIN exam_subjects es ON m.exam_subject_id = es.id
                     JOIN exams e ON es.exam_id = e.id
                     WHERE m.student_id = :student_id 
                     AND es.subject_id = :subject_id
                     AND m.status = 'approved'
                     ORDER BY e.exam_date ASC
                     LIMIT 5";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':student_id' => $studentId, ':subject_id' => $subjectId]);
            $scores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($scores) < 2) {
                return 'stable';
            }
            
            // Simple linear regression to determine trend
            $firstScore = $scores[0]['percentage'];
            $lastScore = $scores[count($scores) - 1]['percentage'];
            $difference = $lastScore - $firstScore;
            
            if ($difference > 5) {
                return 'improving';
            } elseif ($difference < -5) {
                return 'declining';
            } else {
                return 'stable';
            }
            
        } catch (PDOException $e) {
            error_log("Error calculating real trend: " . $e->getMessage());
            return 'stable';
        }
    }

    /**
     * Calculate performance consistency
     */
    private function calculateConsistency($stdDev, $averageMarks) {
        if ($averageMarks == 0) return 'unknown';
        
        $coefficient = ($stdDev / $averageMarks) * 100;
        
        if ($coefficient < 10) return 'high';
        if ($coefficient < 20) return 'medium';
        return 'low';
    }

    /**
     * Identify weak areas for student
     */
    private function identifyWeakAreas($subjects) {
        $weakAreas = [];
        foreach ($subjects as $subject) {
            if ($subject['percentage'] < 60) {
                $weakAreas[] = [
                    'subject' => $subject['subject_name'],
                    'percentage' => $subject['percentage'],
                    'grade' => $subject['grade']
                ];
            }
        }
        return $weakAreas;
    }

    /**
     * Identify strengths for student
     */
    private function identifyStrengths($subjects) {
        $strengths = [];
        foreach ($subjects as $subject) {
            if ($subject['percentage'] >= 80) {
                $strengths[] = [
                    'subject' => $subject['subject_name'],
                    'percentage' => $subject['percentage'],
                    'grade' => $subject['grade']
                ];
            }
        }
        return $strengths;
    }

    /**
     * Calculate class performance consistency
     */
    private function calculateClassConsistency($stdDev) {
        if ($stdDev < 10) return 'very_consistent';
        if ($stdDev < 20) return 'consistent';
        if ($stdDev < 30) return 'moderate';
        return 'inconsistent';
    }

    /**
     * Identify class improvement areas
     */
    private function identifyClassImprovementAreas($subjects) {
        $improvementAreas = [];
        foreach ($subjects as $subject) {
            if ($subject['average_percentage'] < 60) {
                $improvementAreas[] = [
                    'subject' => $subject['subject_name'],
                    'average_percentage' => $subject['average_percentage'],
                    'pass_rate' => $subject['pass_rate']
                ];
            }
        }
        return $improvementAreas;
    }

    /**
     * Calculate distribution for comparison
     */
    private function calculateDistribution($classData) {
        $percentages = array_column($classData, 'average_percentage');
        return [
            'excellent' => count(array_filter($percentages, function($p) { return $p >= 80; })),
            'good' => count(array_filter($percentages, function($p) { return $p >= 60 && $p < 80; })),
            'average' => count(array_filter($percentages, function($p) { return $p >= 50 && $p < 60; })),
            'needs_improvement' => count(array_filter($percentages, function($p) { return $p < 50; }))
        ];
    }

    /**
     * Calculate confidence level for predictions
     */
    private function calculateConfidenceLevel($predictions) {
        if (empty($predictions)) return 'low';
        
        $lowVolatilityCount = 0;
        foreach ($predictions as $prediction) {
            if ($prediction['volatility'] < 15) {
                $lowVolatilityCount++;
            }
        }
        
        $confidenceRatio = $lowVolatilityCount / count($predictions);
        
        if ($confidenceRatio >= 0.7) return 'high';
        if ($confidenceRatio >= 0.4) return 'medium';
        return 'low';
    }

    // ... Keep the existing methods (calculateStudentRank, getStudentAttendance, calculateGrade, getGradeColor, etc.)
    // These remain the same as in your original file

    /**
     * Enhanced student rank calculation
     */
    private function calculateStudentRank($studentId) {
        try {
            // Get student's class
            $classQuery = "SELECT class_id FROM students WHERE id = :student_id";
            $classStmt = $this->conn->prepare($classQuery);
            $classStmt->execute([':student_id' => $studentId]);
            $student = $classStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) return 'N/A';
            
            // Calculate ranks based on average performance with minimum exam requirement
            $rankQuery = "SELECT s.id, AVG((m.marks_obtained/es.max_marks)*100) as avg_percentage
                         FROM students s
                         JOIN marks m ON s.id = m.student_id
                         JOIN exam_subjects es ON m.exam_subject_id = es.id
                         WHERE s.class_id = :class_id AND m.status = 'approved'
                         GROUP BY s.id
                         HAVING COUNT(m.id) >= 1  -- At least one exam
                         ORDER BY avg_percentage DESC";
            
            $rankStmt = $this->conn->prepare($rankQuery);
            $rankStmt->execute([':class_id' => $student['class_id']]);
            $rankings = $rankStmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($rankings as $index => $ranking) {
                if ($ranking['id'] == $studentId) {
                    return '#' . ($index + 1) . ' of ' . count($rankings);
                }
            }
            
            return 'N/A (Insufficient Data)';
            
        } catch (PDOException $e) {
            error_log("Error calculating student rank: " . $e->getMessage());
            return 'N/A';
        }
    }

    /**
     * Get real student attendance from database
     */
    private function getStudentAttendance($studentId) {
        try {
            $query = "SELECT 
                     COUNT(*) as total_days,
                     COUNT(CASE WHEN status = 'present' THEN 1 END) as present_days
                     FROM attendance 
                     WHERE student_id = :student_id 
                     AND attendance_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':student_id' => $studentId]);
            $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($attendance && $attendance['total_days'] > 0) {
                return round(($attendance['present_days'] / $attendance['total_days']) * 100, 2);
            }
            
            return 0;
            
        } catch (PDOException $e) {
            error_log("Error getting student attendance: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Enhanced default performance data
     */
    private function getDefaultPerformanceData() {
        return [
            'overall_percentage' => 0,
            'total_exams' => 0,
            'average_marks' => 0,
            'passed_exams' => 0,
            'class_size' => 0,
            'rank' => 'N/A',
            'attendance' => 0,
            'subjects' => [],
            'performance_trend' => [],
            'weak_areas' => [],
            'strengths' => [],
            'total_students' => 0,
            'average_percentage' => 0,
            'pass_percentage' => 0,
            'top_performers' => [],
            'class_performance' => [],
            'subject_performance' => [],
            'monthly_trend' => []
        ];
    }
}
?>