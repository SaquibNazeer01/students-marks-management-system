<?php
class AcademicTermService {
    private $conn;
    private $table = 'academic_terms';

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get all academic terms
     */
    public function getAllTerms() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY start_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get current academic term
     */
    public function getCurrentTerm() {
        $query = "SELECT * FROM " . $this->table . " 
                 WHERE is_current = TRUE 
                 ORDER BY start_date DESC 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get academic term by ID
     */
    public function getTermById($id) {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new academic term
     */
    public function createTerm($data) {
        $query = "INSERT INTO " . $this->table . " 
                 (name, start_date, end_date, is_current) 
                 VALUES 
                 (:name, :start_date, :end_date, :is_current)";
        
        $stmt = $this->conn->prepare($query);
        
        return $stmt->execute([
            ':name' => $data['name'],
            ':start_date' => $data['start_date'],
            ':end_date' => $data['end_date'],
            ':is_current' => $data['is_current'] ?? false
        ]);
    }

    /**
     * Update academic term
     */
    public function updateTerm($id, $data) {
        $query = "UPDATE " . $this->table . " 
                 SET name = :name, 
                     start_date = :start_date, 
                     end_date = :end_date, 
                     is_current = :is_current,
                     updated_at = NOW()
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['name'],
            ':start_date' => $data['start_date'],
            ':end_date' => $data['end_date'],
            ':is_current' => $data['is_current'] ?? false
        ]);
    }

    /**
     * Delete academic term
     */
    public function deleteTerm($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Set current academic term (only one term can be current at a time)
     */
    public function setCurrentTerm($id) {
        // First, set all terms to not current
        $resetQuery = "UPDATE " . $this->table . " SET is_current = FALSE";
        $resetStmt = $this->conn->prepare($resetQuery);
        $resetStmt->execute();

        // Then set the specified term as current
        $query = "UPDATE " . $this->table . " 
                 SET is_current = TRUE, updated_at = NOW()
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Get terms for dropdown selection
     */
    public function getTermsForDropdown() {
        $query = "SELECT id, name, start_date, end_date 
                 FROM " . $this->table . " 
                 ORDER BY start_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $terms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $dropdown = [];
        foreach ($terms as $term) {
            $dropdown[$term['id']] = $term['name'] . ' (' . 
                                   date('M Y', strtotime($term['start_date'])) . ' - ' . 
                                   date('M Y', strtotime($term['end_date'])) . ')';
        }
        
        return $dropdown;
    }

    /**
     * Check if term dates overlap with existing terms
     */
    public function checkDateOverlap($startDate, $endDate, $excludeId = null) {
        $query = "SELECT COUNT(*) as count FROM " . $this->table . " 
                 WHERE (
                    (start_date BETWEEN :start_date AND :end_date) OR
                    (end_date BETWEEN :start_date AND :end_date) OR
                    (start_date <= :start_date AND end_date >= :end_date)
                 )";
        
        if ($excludeId) {
            $query .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($query);
        $params = [
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ];
        
        if ($excludeId) {
            $params[':exclude_id'] = $excludeId;
        }
        
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] > 0;
    }

    /**
     * Get terms with exam counts
     */
    public function getTermsWithExamCounts() {
        $query = "SELECT at.*, COUNT(e.id) as exam_count
                 FROM " . $this->table . " at
                 LEFT JOIN exams e ON at.id = e.academic_term_id
                 GROUP BY at.id
                 ORDER BY at.start_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Validate term dates
     */
    public function validateTermDates($startDate, $endDate) {
        if (strtotime($startDate) >= strtotime($endDate)) {
            return "End date must be after start date";
        }
        
        if (strtotime($startDate) < strtotime('2020-01-01')) {
            return "Start date cannot be before 2020";
        }
        
        if (strtotime($endDate) > strtotime('+5 years')) {
            return "End date cannot be more than 5 years in the future";
        }
        
        return true;
    }

    /**
     * Get upcoming terms (starting within next 30 days)
     */
    public function getUpcomingTerms() {
        $query = "SELECT * FROM " . $this->table . " 
                 WHERE start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                 ORDER BY start_date ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get active terms (current date is within term dates)
     */
    public function getActiveTerms() {
        $query = "SELECT * FROM " . $this->table . " 
                 WHERE CURDATE() BETWEEN start_date AND end_date
                 ORDER BY start_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get terms by year
     */
    public function getTermsByYear($year) {
        $query = "SELECT * FROM " . $this->table . " 
                 WHERE YEAR(start_date) = :year OR YEAR(end_date) = :year
                 ORDER BY start_date ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':year' => $year]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get recent terms (last 5 terms)
     */
    public function getRecentTerms($limit = 5) {
        $query = "SELECT * FROM " . $this->table . " 
                 ORDER BY start_date DESC 
                 LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}