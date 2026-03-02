<?php
class MaterialService {
    private $conn;
    private $table = 'teaching_materials';

    public function __construct($db) {
        $this->conn = $db;
        $this->createTableIfNotExists();
    }

    /**
     * Create teaching_materials table if it doesn't exist
     */
    private function createTableIfNotExists() {
        $query = "CREATE TABLE IF NOT EXISTS " . $this->table . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            file_path VARCHAR(500) NOT NULL,
            file_type ENUM('pdf', 'video', 'presentation', 'document', 'image', 'audio') NOT NULL,
            file_size INT,
            subject_id INT,
            class_id INT,
            teacher_id INT NOT NULL,
            uploaded_by ENUM('teacher', 'student') DEFAULT 'teacher',
            student_id INT NULL,
            verified_by INT NULL,
            verified_at TIMESTAMP NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
            material_type ENUM('study_material', 'syllabus', 'question_bank') DEFAULT 'study_material',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (subject_id) REFERENCES subjects(id),
            FOREIGN KEY (class_id) REFERENCES classes(id),
            FOREIGN KEY (teacher_id) REFERENCES users(id),
            FOREIGN KEY (student_id) REFERENCES students(id),
            FOREIGN KEY (verified_by) REFERENCES users(id)
        )";
        
        try {
            $this->conn->exec($query);
        } catch (PDOException $e) {
            error_log("Error creating materials table: " . $e->getMessage());
        }
    }

    /**
     * Get material by ID
     */
    public function getMaterialById($materialId) {
        try {
            $query = "SELECT tm.*, s.name as subject_name, c.name as class_name,
                     u.full_name as teacher_name,
                     st.user_id as student_user_id,
                     su.full_name as student_name,
                     vu.full_name as verified_by_name
                     FROM " . $this->table . " tm
                     LEFT JOIN subjects s ON tm.subject_id = s.id
                     LEFT JOIN classes c ON tm.class_id = c.id
                     LEFT JOIN users u ON tm.teacher_id = u.id
                     LEFT JOIN students st ON tm.student_id = st.id
                     LEFT JOIN users su ON st.user_id = su.id
                     LEFT JOIN users vu ON tm.verified_by = vu.id
                     WHERE tm.id = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':id' => $materialId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting material by ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get all materials for a teacher (both uploaded and pending verification)
     */
    public function getTeacherMaterials($teacherId) {
        try {
            $query = "SELECT tm.*, s.name as subject_name, c.name as class_name,
                     u.full_name as teacher_name,
                     st.user_id as student_user_id,
                     su.full_name as student_name,
                     vu.full_name as verified_by_name,
                     CASE 
                         WHEN tm.file_type = 'pdf' THEN 'file-pdf'
                         WHEN tm.file_type = 'video' THEN 'video'
                         WHEN tm.file_type = 'presentation' THEN 'file-powerpoint'
                         WHEN tm.file_type = 'document' THEN 'file-word'
                         WHEN tm.file_type = 'image' THEN 'image'
                         WHEN tm.file_type = 'audio' THEN 'music'
                         ELSE 'file'
                     END as file_type_icon,
                     CASE 
                         WHEN tm.file_type = 'pdf' THEN 'red'
                         WHEN tm.file_type = 'video' THEN 'purple'
                         WHEN tm.file_type = 'presentation' THEN 'orange'
                         WHEN tm.file_type = 'document' THEN 'blue'
                         WHEN tm.file_type = 'image' THEN 'green'
                         WHEN tm.file_type = 'audio' THEN 'indigo'
                         ELSE 'gray'
                     END as file_type_color,
                     CASE 
                         WHEN tm.status = 'pending' THEN 'bg-yellow-100 text-yellow-800'
                         WHEN tm.status = 'approved' THEN 'bg-green-100 text-green-800'
                         WHEN tm.status = 'rejected' THEN 'bg-red-100 text-red-800'
                         ELSE 'bg-gray-100 text-gray-800'
                     END as status_color
                     FROM " . $this->table . " tm
                     LEFT JOIN subjects s ON tm.subject_id = s.id
                     LEFT JOIN classes c ON tm.class_id = c.id
                     LEFT JOIN users u ON tm.teacher_id = u.id
                     LEFT JOIN students st ON tm.student_id = st.id
                     LEFT JOIN users su ON st.user_id = su.id
                     LEFT JOIN users vu ON tm.verified_by = vu.id
                     WHERE tm.teacher_id = :teacher_id OR tm.uploaded_by = 'student'
                     ORDER BY tm.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting teacher materials: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get materials accessible to students (approved only)
     */
    public function getStudentMaterials($studentId) {
        try {
            // First get student's class
            $studentQuery = "SELECT class_id FROM students WHERE id = :student_id";
            $studentStmt = $this->conn->prepare($studentQuery);
            $studentStmt->execute([':student_id' => $studentId]);
            $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) {
                return [];
            }
            
            $classId = $student['class_id'];
            
            $query = "SELECT tm.*, s.name as subject_name, c.name as class_name,
                     u.full_name as teacher_name,
                     su.full_name as uploaded_by_name,
                     tm.uploaded_by as uploaded_by_type,
                     CASE 
                         WHEN tm.file_type = 'pdf' THEN 'file-pdf'
                         WHEN tm.file_type = 'video' THEN 'video'
                         WHEN tm.file_type = 'presentation' THEN 'file-powerpoint'
                         WHEN tm.file_type = 'document' THEN 'file-word'
                         WHEN tm.file_type = 'image' THEN 'image'
                         WHEN tm.file_type = 'audio' THEN 'music'
                         ELSE 'file'
                     END as file_type_icon,
                     CASE 
                         WHEN tm.file_type = 'pdf' THEN 'red'
                         WHEN tm.file_type = 'video' THEN 'purple'
                         WHEN tm.file_type = 'presentation' THEN 'orange'
                         WHEN tm.file_type = 'document' THEN 'blue'
                         WHEN tm.file_type = 'image' THEN 'green'
                         WHEN tm.file_type = 'audio' THEN 'indigo'
                         ELSE 'gray'
                     END as file_type_color
                     FROM " . $this->table . " tm
                     LEFT JOIN subjects s ON tm.subject_id = s.id
                     LEFT JOIN classes c ON tm.class_id = c.id
                     LEFT JOIN users u ON tm.teacher_id = u.id
                     LEFT JOIN students st ON tm.student_id = st.id
                     LEFT JOIN users su ON st.user_id = su.id
                     WHERE tm.status = 'approved' 
                     AND (tm.class_id = :class_id OR tm.class_id IS NULL)
                     ORDER BY tm.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':class_id' => $classId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting student materials: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get pending materials for teacher verification
     */
    public function getPendingMaterials($teacherId) {
        try {
            $query = "SELECT tm.*, s.name as subject_name, c.name as class_name,
                     st.user_id as student_user_id,
                     su.full_name as student_name,
                     CASE 
                         WHEN tm.file_type = 'pdf' THEN 'file-pdf'
                         WHEN tm.file_type = 'video' THEN 'video'
                         WHEN tm.file_type = 'presentation' THEN 'file-powerpoint'
                         WHEN tm.file_type = 'document' THEN 'file-word'
                         WHEN tm.file_type = 'image' THEN 'image'
                         WHEN tm.file_type = 'audio' THEN 'music'
                         ELSE 'file'
                     END as file_type_icon
                     FROM " . $this->table . " tm
                     LEFT JOIN subjects s ON tm.subject_id = s.id
                     LEFT JOIN classes c ON tm.class_id = c.id
                     LEFT JOIN students st ON tm.student_id = st.id
                     LEFT JOIN users su ON st.user_id = su.id
                     WHERE tm.teacher_id = :teacher_id 
                     AND tm.uploaded_by = 'student'
                     AND tm.status = 'pending'
                     ORDER BY tm.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting pending materials: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create a new material
     */
    public function createMaterial($materialData) {
        try {
            $query = "INSERT INTO " . $this->table . " 
                     (title, description, file_path, file_type, file_size, subject_id, class_id, teacher_id, uploaded_by, student_id, status, material_type)
                     VALUES 
                     (:title, :description, :file_path, :file_type, :file_size, :subject_id, :class_id, :teacher_id, :uploaded_by, :student_id, :status, :material_type)";
            
            $stmt = $this->conn->prepare($query);
            
            $result = $stmt->execute([
                ':title' => $materialData['title'],
                ':description' => $materialData['description'],
                ':file_path' => $materialData['file_path'],
                ':file_type' => $materialData['file_type'],
                ':file_size' => $materialData['file_size'],
                ':subject_id' => $materialData['subject_id'],
                ':class_id' => $materialData['class_id'],
                ':teacher_id' => $materialData['teacher_id'],
                ':uploaded_by' => $materialData['uploaded_by'] ?? 'teacher',
                ':student_id' => $materialData['student_id'] ?? null,
                ':status' => $materialData['status'] ?? 'approved',
                ':material_type' => $materialData['material_type'] ?? 'study_material'
            ]);

            // Trigger notifications
            if ($result) {
                require_once 'NotificationService.php';
                $notificationService = new NotificationService($this->conn);
                $materialData['id'] = $this->conn->lastInsertId();
                $notificationService->notifyMaterialUpload($materialData, $materialData['uploaded_by']);
            }

            return $result;
            
        } catch (PDOException $e) {
            error_log("Error creating material: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update material status (approve/reject)
     */
    public function updateMaterialStatus($materialId, $status, $verifiedBy) {
        try {
            $query = "UPDATE " . $this->table . " 
                     SET status = :status, verified_by = :verified_by, verified_at = NOW() 
                     WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([
                ':status' => $status,
                ':verified_by' => $verifiedBy,
                ':id' => $materialId
            ]);

            // Notify student about approval
            if ($result && $status === 'approved') {
                $material = $this->getMaterialById($materialId);
                if ($material && $material['student_id']) {
                    $studentQuery = "SELECT user_id FROM students WHERE id = :student_id";
                    $stmt = $this->conn->prepare($studentQuery);
                    $stmt->execute([':student_id' => $material['student_id']]);
                    $student = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($student) {
                        require_once 'NotificationService.php';
                        $notificationService = new NotificationService($this->conn);
                        $notificationService->notifyMaterialVerification($materialId, $status, $student['user_id']);
                    }
                }
            }

            return $result;
            
        } catch (PDOException $e) {
            error_log("Error updating material status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a material
     */
    public function deleteMaterial($materialId, $teacherId) {
        try {
            // First get file path to delete physical file
            $fileQuery = "SELECT file_path FROM " . $this->table . " WHERE id = :id AND (teacher_id = :teacher_id OR uploaded_by = 'student')";
            $fileStmt = $this->conn->prepare($fileQuery);
            $fileStmt->execute([':id' => $materialId, ':teacher_id' => $teacherId]);
            $material = $fileStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($material && file_exists($material['file_path'])) {
                unlink($material['file_path']);
            }
            
            // Delete from database
            $query = "DELETE FROM " . $this->table . " WHERE id = :id AND (teacher_id = :teacher_id OR uploaded_by = 'student')";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([':id' => $materialId, ':teacher_id' => $teacherId]);
            
        } catch (PDOException $e) {
            error_log("Error deleting material: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Handle file upload
     */
    public function handleFileUpload($file) {
        $uploadDir = '../../uploads/teaching_materials/';
        
        // Create upload directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Validate file
        $allowedTypes = [
            'pdf' => 'application/pdf',
            'video' => ['video/mp4', 'video/mpeg', 'video/quicktime'],
            'presentation' => ['application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            'document' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'image' => ['image/jpeg', 'image/png', 'image/gif'],
            'audio' => ['audio/mpeg', 'audio/wav', 'audio/ogg']
        ];
        
        $maxSize = 50 * 1024 * 1024; // 50MB
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'File upload error: ' . $file['error']];
        }
        
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'File too large. Maximum size is 50MB.'];
        }
        
        // Determine file type
        $fileType = $this->getFileType($file['type'], $file['name']);
        if (!$fileType) {
            return ['success' => false, 'error' => 'Invalid file type.'];
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', pathinfo($file['name'], PATHINFO_FILENAME)) . '.' . $extension;
        $filePath = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return [
                'success' => true,
                'file_path' => $filePath,
                'file_type' => $fileType
            ];
        } else {
            return ['success' => false, 'error' => 'Failed to move uploaded file.'];
        }
    }

    /**
     * Determine file type from MIME type and extension
     */
    private function getFileType($mimeType, $filename) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        $typeMapping = [
            'pdf' => ['application/pdf'],
            'video' => ['video/mp4', 'video/mpeg', 'video/quicktime', 'video/x-msvideo'],
            'presentation' => [
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation'
            ],
            'document' => [
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/rtf',
                'text/plain'
            ],
            'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp'],
            'audio' => ['audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/x-wav']
        ];
        
        foreach ($typeMapping as $type => $mimes) {
            if (in_array($mimeType, $mimes)) {
                return $type;
            }
        }
        
        // Fallback to extension check
        $extensionMapping = [
            'pdf' => ['pdf'],
            'video' => ['mp4', 'mpeg', 'avi', 'mov', 'wmv'],
            'presentation' => ['ppt', 'pptx'],
            'document' => ['doc', 'docx', 'txt', 'rtf'],
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'],
            'audio' => ['mp3', 'wav', 'ogg']
        ];
        
        foreach ($extensionMapping as $type => $extensions) {
            if (in_array($extension, $extensions)) {
                return $type;
            }
        }
        
        return null;
    }

    /**
     * Format file size for display
     */
    public function formatFileSize($bytes) {
        if ($bytes == 0) return '0 Bytes';
        
        $k = 1024;
        $sizes = ['Bytes', 'KB', 'MB', 'GB'];
        $i = floor(log($bytes) / log($k));
        
        return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
    }

    /**
 * Get materials by type (syllabus, question_bank, study_material)
 */
public function getMaterialsByType($teacherId, $materialType, $classId = null, $subjectId = null) {
    try {
        $query = "SELECT tm.*, s.name as subject_name, c.name as class_name,
                 CASE 
                     WHEN tm.file_type = 'pdf' THEN 'file-pdf'
                     WHEN tm.file_type = 'video' THEN 'video'
                     WHEN tm.file_type = 'presentation' THEN 'file-powerpoint'
                     WHEN tm.file_type = 'document' THEN 'file-word'
                     WHEN tm.file_type = 'image' THEN 'image'
                     WHEN tm.file_type = 'audio' THEN 'music'
                     ELSE 'file'
                 END as file_type_icon,
                 CASE 
                     WHEN tm.file_type = 'pdf' THEN 'red'
                     WHEN tm.file_type = 'video' THEN 'purple'
                     WHEN tm.file_type = 'presentation' THEN 'orange'
                     WHEN tm.file_type = 'document' THEN 'blue'
                     WHEN tm.file_type = 'image' THEN 'green'
                     WHEN tm.file_type = 'audio' THEN 'indigo'
                     ELSE 'gray'
                 END as file_type_color
                 FROM " . $this->table . " tm
                 LEFT JOIN subjects s ON tm.subject_id = s.id
                 LEFT JOIN classes c ON tm.class_id = c.id
                 WHERE tm.teacher_id = :teacher_id 
                 AND tm.material_type = :material_type
                 AND tm.status = 'approved'";
        
        $params = [
            ':teacher_id' => $teacherId,
            ':material_type' => $materialType
        ];
        
        if ($classId) {
            $query .= " AND tm.class_id = :class_id";
            $params[':class_id'] = $classId;
        }
        
        if ($subjectId) {
            $query .= " AND tm.subject_id = :subject_id";
            $params[':subject_id'] = $subjectId;
        }
        
        $query .= " ORDER BY tm.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
    } catch (PDOException $e) {
        error_log("Error getting materials by type: " . $e->getMessage());
        return [];
    }
}

    /**
     * Get material statistics for teacher
     */
    public function getMaterialStatistics($teacherId) {
        try {
            $query = "SELECT 
                     COUNT(*) as total_materials,
                     COUNT(CASE WHEN uploaded_by = 'teacher' THEN 1 END) as teacher_materials,
                     COUNT(CASE WHEN uploaded_by = 'student' THEN 1 END) as student_materials,
                     COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_materials,
                     COUNT(DISTINCT class_id) as classes_covered,
                     COUNT(DISTINCT subject_id) as subjects_covered,
                     SUM(file_size) as total_storage_used
                     FROM " . $this->table . " 
                     WHERE teacher_id = :teacher_id OR uploaded_by = 'student'";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting material statistics: " . $e->getMessage());
            return [];
        }
    }

    
}
?>