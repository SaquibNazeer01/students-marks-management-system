<?php
class ReportService {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getExamReport($examId) {
        // Get exam basic info
        $examQuery = "SELECT e.*, at.name as term_name 
                     FROM exams e
                     LEFT JOIN academic_terms at ON e.academic_term_id = at.id
                     WHERE e.id = :exam_id";
        
        $examStmt = $this->conn->prepare($examQuery);
        $examStmt->execute([':exam_id' => $examId]);
        $exam = $examStmt->fetch(PDO::FETCH_ASSOC);

        if (!$exam) {
            return null;
        }

        // Get student results
        $resultsQuery = "SELECT COUNT(DISTINCT student_id) as total_students,
                        SUM(CASE WHEN marks_obtained >= e.passing_marks THEN 1 ELSE 0 END) as pass_count,
                        SUM(CASE WHEN marks_obtained < e.passing_marks THEN 1 ELSE 0 END) as fail_count
                        FROM result_items ri
                        JOIN exams e ON ri.exam_id = e.id
                        WHERE ri.exam_id = :exam_id";
        
        $resultsStmt = $this->conn->prepare($resultsQuery);
        $resultsStmt->execute([':exam_id' => $examId]);
        $results = $resultsStmt->fetch(PDO::FETCH_ASSOC);

        // Get top performers
        $topQuery = "SELECT s.full_name as student_name, 
                    SUM(ri.marks_obtained) as total_marks,
                    (SUM(ri.marks_obtained) / (COUNT(ri.id) * e.total_marks)) * 100 as percentage
                    FROM result_items ri
                    JOIN students st ON ri.student_id = st.id
                    JOIN users s ON st.user_id = s.id
                    JOIN exams e ON ri.exam_id = e.id
                    WHERE ri.exam_id = :exam_id
                    GROUP BY ri.student_id
                    ORDER BY total_marks DESC
                    LIMIT 5";
        
        $topStmt = $this->conn->prepare($topQuery);
        $topStmt->execute([':exam_id' => $examId]);
        $topPerformers = $topStmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate pass percentage
        $passPercentage = $results['total_students'] > 0 ? 
                         round(($results['pass_count'] / $results['total_students']) * 100, 2) : 0;

        return [
            'exam_name' => $exam['name'],
            'exam_date' => $exam['exam_date'],
            'term_name' => $exam['term_name'],
            'total_students' => $results['total_students'] ?? 0,
            'pass_count' => $results['pass_count'] ?? 0,
            'fail_count' => $results['fail_count'] ?? 0,
            'pass_percentage' => $passPercentage,
            'top_performers' => $topPerformers
        ];
    }
}