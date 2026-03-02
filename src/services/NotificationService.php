<?php
class NotificationService {
    private $conn;
    private $table = 'notifications';

    public function __construct($db) {
        $this->conn = $db;
        $this->createTableIfNotExists();
    }

    private function createTableIfNotExists() {
        $query = "CREATE TABLE IF NOT EXISTS " . $this->table . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            user_role ENUM('teacher', 'student') NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info', 'success', 'warning', 'danger') DEFAULT 'info',
            related_module VARCHAR(100),
            related_id INT,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        )";
        
        try {
            $this->conn->exec($query);
        } catch (PDOException $e) {
            error_log("Error creating notifications table: " . $e->getMessage());
        }
    }

    /**
     * Create a new notification
     */
    public function createNotification($notificationData) {
        try {
            $query = "INSERT INTO " . $this->table . " 
                     (user_id, user_role, title, message, type, related_module, related_id)
                     VALUES 
                     (:user_id, :user_role, :title, :message, :type, :related_module, :related_id)";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute($notificationData);
            
        } catch (PDOException $e) {
            error_log("Error creating notification: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get notifications for user
     */
    public function getUserNotifications($userId, $limit = 10) {
        try {
            $query = "SELECT * FROM " . $this->table . " 
                     WHERE user_id = :user_id 
                     ORDER BY created_at DESC 
                     LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting user notifications: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get unread notification count
     */
    public function getUnreadCount($userId) {
        try {
            $query = "SELECT COUNT(*) as count FROM " . $this->table . " 
                     WHERE user_id = :user_id AND is_read = FALSE";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':user_id' => $userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['count'] ?? 0;
            
        } catch (PDOException $e) {
            error_log("Error getting unread count: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $userId) {
        try {
            $query = "UPDATE " . $this->table . " 
                     SET is_read = TRUE 
                     WHERE id = :id AND user_id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                ':id' => $notificationId,
                ':user_id' => $userId
            ]);
            
        } catch (PDOException $e) {
            error_log("Error marking notification as read: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead($userId) {
        try {
            $query = "UPDATE " . $this->table . " 
                     SET is_read = TRUE 
                     WHERE user_id = :user_id AND is_read = FALSE";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([':user_id' => $userId]);
            
        } catch (PDOException $e) {
            error_log("Error marking all notifications as read: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create material-related notifications
     */
    public function notifyMaterialUpload($materialData, $uploadedBy) {
        try {
            if ($uploadedBy === 'student') {
                // Notify teacher about student upload
                $notification = [
                    'user_id' => $materialData['teacher_id'],
                    'user_role' => 'teacher',
                    'title' => 'New Material Upload',
                    'message' => 'A student has uploaded new material for your verification',
                    'type' => 'warning',
                    'related_module' => 'materials',
                    'related_id' => $materialData['id']
                ];
                $this->createNotification($notification);
            } else {
                // Notify students in the class about new teacher upload
                $studentQuery = "SELECT s.user_id FROM students s 
                               WHERE s.class_id = :class_id";
                $stmt = $this->conn->prepare($studentQuery);
                $stmt->execute([':class_id' => $materialData['class_id']]);
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($students as $student) {
                    $notification = [
                        'user_id' => $student['user_id'],
                        'user_role' => 'student',
                        'title' => 'New Study Material',
                        'message' => 'Your teacher has uploaded new study material',
                        'type' => 'info',
                        'related_module' => 'materials',
                        'related_id' => $materialData['id']
                    ];
                    $this->createNotification($notification);
                }
            }
            
        } catch (PDOException $e) {
            error_log("Error creating material notifications: " . $e->getMessage());
        }
    }

    /**
     * Notify student about material verification
     */
    public function notifyMaterialVerification($materialId, $status, $studentUserId) {
        try {
            $title = $status === 'approved' ? 'Material Approved' : 'Material Rejected';
            $message = $status === 'approved' 
                ? 'Your uploaded material has been approved by the teacher' 
                : 'Your uploaded material was not approved by the teacher';
            $type = $status === 'approved' ? 'success' : 'danger';
            
            $notification = [
                'user_id' => $studentUserId,
                'user_role' => 'student',
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'related_module' => 'materials',
                'related_id' => $materialId
            ];
            
            return $this->createNotification($notification);
            
        } catch (PDOException $e) {
            error_log("Error creating verification notification: " . $e->getMessage());
            return false;
        }
    }
}
?>