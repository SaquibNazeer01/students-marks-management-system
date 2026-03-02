<?php
class UserService {
    private $conn;
    private $table = 'users';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAllUsersWithDetails() {
        $query = "SELECT u.*, 
                 s.roll_number, s.admission_date,
                 c.name as class_name,
                 CASE 
                     WHEN u.role = 'student' THEN 'Student'
                     WHEN u.role = 'teacher' THEN 'Teacher'
                     WHEN u.role = 'coe' THEN 'COE'
                     ELSE 'Admin'
                 END as user_type_display
                 FROM " . $this->table . " u
                 LEFT JOIN students s ON u.id = s.user_id
                 LEFT JOIN classes c ON s.class_id = c.id
                 ORDER BY u.role, u.full_name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createUser($userData) {
        $query = "INSERT INTO " . $this->table . " 
                 (username, password, role, email, full_name, must_change_password) 
                 VALUES 
                 (:username, :password, :role, :email, :full_name, TRUE)";
        
        $stmt = $this->conn->prepare($query);
        
        $hashedPassword = password_hash($userData['password'], PASSWORD_BCRYPT);
        
        return $stmt->execute([
            ':username' => $userData['username'],
            ':password' => $hashedPassword,
            ':role' => $userData['role'],
            ':email' => $userData['email'],
            ':full_name' => $userData['full_name']
        ]);
    }

    public function updateUserRole($userId, $newRole) {
        $query = "UPDATE " . $this->table . " SET role = :role WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id' => $userId,
            ':role' => $newRole
        ]);
    }

    // Other methods from previous implementation...
    public function getUserStatistics() {
        $query = "SELECT 
                 COUNT(*) as total_users,
                 SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as total_students,
                 SUM(CASE WHEN role = 'teacher' THEN 1 ELSE 0 END) as total_teachers,
                 SUM(CASE WHEN role IN ('coe', 'admin') THEN 1 ELSE 0 END) as total_admins,
                 SUM(CASE WHEN must_change_password = TRUE THEN 1 ELSE 0 END) as pending_password_changes
                 FROM " . $this->table;
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateUserStatus($userId, $status) {
        $query = "UPDATE " . $this->table . " SET status = :status WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id' => $userId,
            ':status' => $status
        ]);
    }

    public function resetPassword($userId) {
        $query = "UPDATE " . $this->table . " 
                 SET password = :password, 
                     must_change_password = TRUE,
                     updated_at = NOW()
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Reset to default password (username)
        $userQuery = "SELECT username FROM " . $this->table . " WHERE id = :id";
        $userStmt = $this->conn->prepare($userQuery);
        $userStmt->execute([':id' => $userId]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $hashedPassword = password_hash($user['username'], PASSWORD_BCRYPT);
            return $stmt->execute([
                ':id' => $userId,
                ':password' => $hashedPassword
            ]);
        }
        
        return false;
    }
}