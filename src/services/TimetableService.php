<?php
class TimetableService {
    private $conn;
    private $table = 'class_timetable';

    public function __construct($db) {
        $this->conn = $db;
        $this->createTableIfNotExists();
    }

    private function createTableIfNotExists() {
        $query = "CREATE TABLE IF NOT EXISTS " . $this->table . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class_id INT NOT NULL,
            subject_id INT NOT NULL,
            teacher_id INT NOT NULL,
            day_of_week ENUM('monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday') NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            room_number VARCHAR(20),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES classes(id),
            FOREIGN KEY (subject_id) REFERENCES subjects(id),
            FOREIGN KEY (teacher_id) REFERENCES users(id)
        )";
        
        try {
            $this->conn->exec($query);
        } catch (PDOException $e) {
            error_log("Error creating timetable table: " . $e->getMessage());
        }
    }

    /**
     * Get timetable for a class
     */
    public function getClassTimetable($classId) {
        try {
            $query = "SELECT tt.*, s.name as subject_name, u.full_name as teacher_name, c.name as class_name
                     FROM " . $this->table . " tt
                     JOIN subjects s ON tt.subject_id = s.id
                     JOIN users u ON tt.teacher_id = u.id
                     JOIN classes c ON tt.class_id = c.id
                     WHERE tt.class_id = :class_id
                     ORDER BY 
                         FIELD(tt.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
                         tt.start_time";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':class_id' => $classId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting class timetable: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get teacher's timetable
     */
    public function getTeacherTimetable($teacherId) {
        try {
            $query = "SELECT tt.*, s.name as subject_name, c.name as class_name
                     FROM " . $this->table . " tt
                     JOIN subjects s ON tt.subject_id = s.id
                     JOIN classes c ON tt.class_id = c.id
                     WHERE tt.teacher_id = :teacher_id
                     ORDER BY 
                         FIELD(tt.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'),
                         tt.start_time";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([':teacher_id' => $teacherId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting teacher timetable: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get today's classes for a student
     */
    public function getTodaysClassesForStudent($studentId) {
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
            $today = strtolower(date('l')); // Get current day name
            
            $query = "SELECT tt.*, s.name as subject_name, u.full_name as teacher_name, c.name as class_name
                     FROM " . $this->table . " tt
                     JOIN subjects s ON tt.subject_id = s.id
                     JOIN users u ON tt.teacher_id = u.id
                     JOIN classes c ON tt.class_id = c.id
                     WHERE tt.class_id = :class_id AND tt.day_of_week = :day_of_week
                     ORDER BY tt.start_time";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':class_id' => $classId,
                ':day_of_week' => $today
            ]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting today's classes for student: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get today's classes for a teacher
     */
    public function getTodaysClassesForTeacher($teacherId) {
        try {
            $today = strtolower(date('l')); // Get current day name
            
            $query = "SELECT tt.*, s.name as subject_name, c.name as class_name
                     FROM " . $this->table . " tt
                     JOIN subjects s ON tt.subject_id = s.id
                     JOIN classes c ON tt.class_id = c.id
                     WHERE tt.teacher_id = :teacher_id AND tt.day_of_week = :day_of_week
                     ORDER BY tt.start_time";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':teacher_id' => $teacherId,
                ':day_of_week' => $today
            ]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            
        } catch (PDOException $e) {
            error_log("Error getting today's classes for teacher: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create or update timetable entry
     */
    public function saveTimetableEntry($timetableData) {
        try {
            if (isset($timetableData['id'])) {
                // Update existing entry
                $query = "UPDATE " . $this->table . " 
                         SET class_id = :class_id, subject_id = :subject_id, teacher_id = :teacher_id,
                         day_of_week = :day_of_week, start_time = :start_time, end_time = :end_time,
                         room_number = :room_number
                         WHERE id = :id";
            } else {
                // Create new entry
                $query = "INSERT INTO " . $this->table . " 
                         (class_id, subject_id, teacher_id, day_of_week, start_time, end_time, room_number)
                         VALUES 
                         (:class_id, :subject_id, :teacher_id, :day_of_week, :start_time, :end_time, :room_number)";
            }
            
            $stmt = $this->conn->prepare($query);
            
            $params = [
                ':class_id' => $timetableData['class_id'],
                ':subject_id' => $timetableData['subject_id'],
                ':teacher_id' => $timetableData['teacher_id'],
                ':day_of_week' => $timetableData['day_of_week'],
                ':start_time' => $timetableData['start_time'],
                ':end_time' => $timetableData['end_time'],
                ':room_number' => $timetableData['room_number'] ?? null
            ];
            
            if (isset($timetableData['id'])) {
                $params[':id'] = $timetableData['id'];
            }
            
            return $stmt->execute($params);
            
        } catch (PDOException $e) {
            error_log("Error saving timetable entry: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete timetable entry
     */
    public function deleteTimetableEntry($entryId, $teacherId) {
        try {
            $query = "DELETE FROM " . $this->table . " 
                     WHERE id = :id AND teacher_id = :teacher_id";
            
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                ':id' => $entryId,
                ':teacher_id' => $teacherId
            ]);
            
        } catch (PDOException $e) {
            error_log("Error deleting timetable entry: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get available time slots for a class
     */
    public function getAvailableTimeSlots() {
        // Define the school schedule with breaks
        return [
            ['start' => '09:00:00', 'end' => '10:00:00', 'type' => 'class'],
            ['start' => '10:00:00', 'end' => '11:00:00', 'type' => 'class'],
            ['start' => '11:00:00', 'end' => '11:30:00', 'type' => 'break', 'name' => 'Break 1'],
            ['start' => '11:30:00', 'end' => '12:30:00', 'type' => 'class'],
            ['start' => '12:30:00', 'end' => '13:30:00', 'type' => 'class'],
            ['start' => '13:30:00', 'end' => '14:30:00', 'type' => 'lunch', 'name' => 'Lunch Break'],
            ['start' => '14:30:00', 'end' => '15:30:00', 'type' => 'class'],
            ['start' => '15:30:00', 'end' => '16:00:00', 'type' => 'break', 'name' => 'Break 2'],
            ['start' => '16:00:00', 'end' => '17:00:00', 'type' => 'class']
        ];
    }

    /**
     * Check if time slot is available
     */
    public function isTimeSlotAvailable($classId, $dayOfWeek, $startTime, $endTime, $excludeId = null) {
        try {
            $query = "SELECT COUNT(*) as count FROM " . $this->table . " 
                     WHERE class_id = :class_id 
                     AND day_of_week = :day_of_week
                     AND ((start_time <= :start_time AND end_time > :start_time)
                         OR (start_time < :end_time AND end_time >= :end_time)
                         OR (start_time >= :start_time AND end_time <= :end_time))";
            
            $params = [
                ':class_id' => $classId,
                ':day_of_week' => $dayOfWeek,
                ':start_time' => $startTime,
                ':end_time' => $endTime
            ];
            
            if ($excludeId) {
                $query .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['count'] == 0;
            
        } catch (PDOException $e) {
            error_log("Error checking time slot availability: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get next class for student
     */
    public function getNextClassForStudent($studentId) {
        try {
            $studentQuery = "SELECT class_id FROM students WHERE id = :student_id";
            $studentStmt = $this->conn->prepare($studentQuery);
            $studentStmt->execute([':student_id' => $studentId]);
            $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$student) {
                return null;
            }
            
            $classId = $student['class_id'];
            $today = strtolower(date('l'));
            $currentTime = date('H:i:s');
            
            $query = "SELECT tt.*, s.name as subject_name, u.full_name as teacher_name
                     FROM " . $this->table . " tt
                     JOIN subjects s ON tt.subject_id = s.id
                     JOIN users u ON tt.teacher_id = u.id
                     WHERE tt.class_id = :class_id 
                     AND (tt.day_of_week = :day_of_week AND tt.start_time > :current_time)
                     ORDER BY tt.start_time ASC
                     LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':class_id' => $classId,
                ':day_of_week' => $today,
                ':current_time' => $currentTime
            ]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error getting next class for student: " . $e->getMessage());
            return null;
        }
    }

    /**
 * Get sample classes for today (for demonstration when no database entries)
 */
public function getTodaysSampleClasses() {
    $today = strtolower(date('l'));
    $currentTime = date('H:i:s');
    
    // Sample classes based on the day of week
    $sampleClasses = [
    
        'monday' => [
        [
            'subject_name' => 'Mathematics',
            'teacher_name' => 'Dr. Smith',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'room_number' => 'B-201',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Physics Lab',
            'teacher_name' => 'Prof. Johnson',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'room_number' => 'Physics-1',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Computer Science',
            'teacher_name' => 'Mr. Davis',
            'start_time' => '11:30:00',
            'end_time' => '12:30:00',
            'room_number' => 'C-101',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Chemistry',
            'teacher_name' => 'Dr. Wilson',
            'start_time' => '12:30:00',
            'end_time' => '13:30:00',
            'room_number' => 'B-203',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'English',
            'teacher_name' => 'Ms. Garcia',
            'start_time' => '14:30:00',
            'end_time' => '15:30:00',
            'room_number' => 'A-101',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Physical Education',
            'teacher_name' => 'Coach Miller',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'room_number' => 'Ground',
            'class_name' => 'Class 10A'
        ]
    ],
    'tuesday' => [
        [
            'subject_name' => 'Physics',
            'teacher_name' => 'Prof. Johnson',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'room_number' => 'B-205',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Mathematics',
            'teacher_name' => 'Dr. Smith',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'room_number' => 'B-201',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Biology',
            'teacher_name' => 'Dr. Brown',
            'start_time' => '11:30:00',
            'end_time' => '12:30:00',
            'room_number' => 'B-207',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Computer Science',
            'teacher_name' => 'Mr. Davis',
            'start_time' => '12:30:00',
            'end_time' => '13:30:00',
            'room_number' => 'C-101',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Social Studies',
            'teacher_name' => 'Mr. Thompson',
            'start_time' => '14:30:00',
            'end_time' => '15:30:00',
            'room_number' => 'A-102',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Art & Craft',
            'teacher_name' => 'Ms. Rodriguez',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'room_number' => 'Art-1',
            'class_name' => 'Class 10A'
        ]
    ],
    'wednesday' => [
        [
            'subject_name' => 'Mathematics',
            'teacher_name' => 'Dr. Smith',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'room_number' => 'B-201',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Chemistry Lab',
            'teacher_name' => 'Dr. Wilson',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'room_number' => 'Chemistry-1',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Computer Science',
            'teacher_name' => 'Mr. Davis',
            'start_time' => '11:30:00',
            'end_time' => '12:30:00',
            'room_number' => 'C-101',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Physics',
            'teacher_name' => 'Prof. Johnson',
            'start_time' => '12:30:00',
            'end_time' => '13:30:00',
            'room_number' => 'B-205',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'English',
            'teacher_name' => 'Ms. Garcia',
            'start_time' => '14:30:00',
            'end_time' => '15:30:00',
            'room_number' => 'A-101',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Physical Education',
            'teacher_name' => 'Coach Miller',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'room_number' => 'Ground',
            'class_name' => 'Class 10A'
        ]
    ],
    'thursday' => [
        [
            'subject_name' => 'Chemistry',
            'teacher_name' => 'Dr. Wilson',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'room_number' => 'B-203',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Biology',
            'teacher_name' => 'Dr. Brown',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'room_number' => 'B-207',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Computer Lab',
            'teacher_name' => 'Mr. Davis',
            'start_time' => '11:30:00',
            'end_time' => '12:30:00',
            'room_number' => 'Computer-2',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Mathematics',
            'teacher_name' => 'Dr. Smith',
            'start_time' => '12:30:00',
            'end_time' => '13:30:00',
            'room_number' => 'B-201',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Social Studies',
            'teacher_name' => 'Mr. Thompson',
            'start_time' => '14:30:00',
            'end_time' => '15:30:00',
            'room_number' => 'A-102',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Art & Craft',
            'teacher_name' => 'Ms. Rodriguez',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'room_number' => 'Art-1',
            'class_name' => 'Class 10A'
        ]
    ],
    'friday' => [
        [
            'subject_name' => 'Physics',
            'teacher_name' => 'Prof. Johnson',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'room_number' => 'B-205',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Mathematics',
            'teacher_name' => 'Dr. Smith',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'room_number' => 'B-201',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Biology Lab',
            'teacher_name' => 'Dr. Brown',
            'start_time' => '11:30:00',
            'end_time' => '12:30:00',
            'room_number' => 'Biology-1',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Biology',
            'teacher_name' => 'Dr. Brown',
            'start_time' => '12:30:00',
            'end_time' => '13:30:00',
            'room_number' => 'B-207',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'English',
            'teacher_name' => 'Ms. Garcia',
            'start_time' => '14:30:00',
            'end_time' => '15:30:00',
            'room_number' => 'A-101',
            'class_name' => 'Class 10A'
        ],
        [
            'subject_name' => 'Club Activities',
            'teacher_name' => 'Various Teachers',
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
            'room_number' => 'Various Rooms',
            'class_name' => 'Class 10A'
        ]
    ]
];


    return $sampleClasses[$today] ?? [];
}

    /**
 * Populate sample timetable data for demonstration
 */
public function populateSampleTimetable($teacherId) {
    try {
        // Sample timetable data based on the schedule we designed
        $sampleData = [
            // Monday
            ['class_id' => 1, 'subject_id' => 1, 'teacher_id' => $teacherId, 'day_of_week' => 'monday', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'room_number' => 'B-201'],
            ['class_id' => 1, 'subject_id' => 2, 'teacher_id' => $teacherId, 'day_of_week' => 'monday', 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'room_number' => 'Physics-1'],
            ['class_id' => 1, 'subject_id' => 3, 'teacher_id' => $teacherId, 'day_of_week' => 'monday', 'start_time' => '11:30:00', 'end_time' => '12:30:00', 'room_number' => 'C-101'],
            ['class_id' => 1, 'subject_id' => 4, 'teacher_id' => $teacherId, 'day_of_week' => 'monday', 'start_time' => '12:30:00', 'end_time' => '13:30:00', 'room_number' => 'B-203'],
            ['class_id' => 1, 'subject_id' => 5, 'teacher_id' => $teacherId, 'day_of_week' => 'monday', 'start_time' => '14:30:00', 'end_time' => '15:30:00', 'room_number' => 'A-101'],
            ['class_id' => 1, 'subject_id' => 6, 'teacher_id' => $teacherId, 'day_of_week' => 'monday', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'room_number' => 'Ground'],
            
            // Tuesday
            ['class_id' => 1, 'subject_id' => 2, 'teacher_id' => $teacherId, 'day_of_week' => 'tuesday', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'room_number' => 'B-205'],
            ['class_id' => 1, 'subject_id' => 1, 'teacher_id' => $teacherId, 'day_of_week' => 'tuesday', 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'room_number' => 'B-201'],
            ['class_id' => 1, 'subject_id' => 7, 'teacher_id' => $teacherId, 'day_of_week' => 'tuesday', 'start_time' => '11:30:00', 'end_time' => '12:30:00', 'room_number' => 'B-207'],
            ['class_id' => 1, 'subject_id' => 3, 'teacher_id' => $teacherId, 'day_of_week' => 'tuesday', 'start_time' => '12:30:00', 'end_time' => '13:30:00', 'room_number' => 'C-101'],
            ['class_id' => 1, 'subject_id' => 8, 'teacher_id' => $teacherId, 'day_of_week' => 'tuesday', 'start_time' => '14:30:00', 'end_time' => '15:30:00', 'room_number' => 'A-102'],
            ['class_id' => 1, 'subject_id' => 9, 'teacher_id' => $teacherId, 'day_of_week' => 'tuesday', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'room_number' => 'Art-1'],
            
            // Wednesday
            ['class_id' => 1, 'subject_id' => 1, 'teacher_id' => $teacherId, 'day_of_week' => 'wednesday', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'room_number' => 'B-201'],
            ['class_id' => 1, 'subject_id' => 4, 'teacher_id' => $teacherId, 'day_of_week' => 'wednesday', 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'room_number' => 'Chemistry-1'],
            ['class_id' => 1, 'subject_id' => 3, 'teacher_id' => $teacherId, 'day_of_week' => 'wednesday', 'start_time' => '11:30:00', 'end_time' => '12:30:00', 'room_number' => 'C-101'],
            ['class_id' => 1, 'subject_id' => 2, 'teacher_id' => $teacherId, 'day_of_week' => 'wednesday', 'start_time' => '12:30:00', 'end_time' => '13:30:00', 'room_number' => 'B-205'],
            ['class_id' => 1, 'subject_id' => 5, 'teacher_id' => $teacherId, 'day_of_week' => 'wednesday', 'start_time' => '14:30:00', 'end_time' => '15:30:00', 'room_number' => 'A-101'],
            ['class_id' => 1, 'subject_id' => 6, 'teacher_id' => $teacherId, 'day_of_week' => 'wednesday', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'room_number' => 'Ground'],
            
            // Thursday
            ['class_id' => 1, 'subject_id' => 4, 'teacher_id' => $teacherId, 'day_of_week' => 'thursday', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'room_number' => 'B-203'],
            ['class_id' => 1, 'subject_id' => 7, 'teacher_id' => $teacherId, 'day_of_week' => 'thursday', 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'room_number' => 'B-207'],
            ['class_id' => 1, 'subject_id' => 3, 'teacher_id' => $teacherId, 'day_of_week' => 'thursday', 'start_time' => '11:30:00', 'end_time' => '12:30:00', 'room_number' => 'Computer-2'],
            ['class_id' => 1, 'subject_id' => 1, 'teacher_id' => $teacherId, 'day_of_week' => 'thursday', 'start_time' => '12:30:00', 'end_time' => '13:30:00', 'room_number' => 'B-201'],
            ['class_id' => 1, 'subject_id' => 8, 'teacher_id' => $teacherId, 'day_of_week' => 'thursday', 'start_time' => '14:30:00', 'end_time' => '15:30:00', 'room_number' => 'A-102'],
            ['class_id' => 1, 'subject_id' => 9, 'teacher_id' => $teacherId, 'day_of_week' => 'thursday', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'room_number' => 'Art-1'],
            
            // Friday
            ['class_id' => 1, 'subject_id' => 2, 'teacher_id' => $teacherId, 'day_of_week' => 'friday', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'room_number' => 'B-205'],
            ['class_id' => 1, 'subject_id' => 1, 'teacher_id' => $teacherId, 'day_of_week' => 'friday', 'start_time' => '10:00:00', 'end_time' => '11:00:00', 'room_number' => 'B-201'],
            ['class_id' => 1, 'subject_id' => 7, 'teacher_id' => $teacherId, 'day_of_week' => 'friday', 'start_time' => '11:30:00', 'end_time' => '12:30:00', 'room_number' => 'Biology-1'],
            ['class_id' => 1, 'subject_id' => 7, 'teacher_id' => $teacherId, 'day_of_week' => 'friday', 'start_time' => '12:30:00', 'end_time' => '13:30:00', 'room_number' => 'B-207'],
            ['class_id' => 1, 'subject_id' => 5, 'teacher_id' => $teacherId, 'day_of_week' => 'friday', 'start_time' => '14:30:00', 'end_time' => '15:30:00', 'room_number' => 'A-101'],
            ['class_id' => 1, 'subject_id' => 10, 'teacher_id' => $teacherId, 'day_of_week' => 'friday', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'room_number' => 'Various'],
        ];

        $count = 0;
        foreach ($sampleData as $data) {
            $query = "INSERT IGNORE INTO " . $this->table . " 
                     (class_id, subject_id, teacher_id, day_of_week, start_time, end_time, room_number)
                     VALUES 
                     (:class_id, :subject_id, :teacher_id, :day_of_week, :start_time, :end_time, :room_number)";
            
            $stmt = $this->conn->prepare($query);
            if ($stmt->execute($data)) {
                $count++;
            }
        }
        
        return $count;
        
    } catch (PDOException $e) {
        error_log("Error populating sample timetable: " . $e->getMessage());
        return 0;
    }
}
}
?>