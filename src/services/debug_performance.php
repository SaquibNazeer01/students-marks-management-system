<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/ClassService.php';
require_once '../../src/services/PerformanceService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$classService = new ClassService($db);
$performanceService = new PerformanceService($db);

$teacherId = $_SESSION['user_id'];

echo "<h2>Debug Information</h2>";

// Test database connection
try {
    $test = $db->query("SELECT 1")->fetch();
    echo "<p style='color: green;'>✓ Database connection: SUCCESS</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection: FAILED - " . $e->getMessage() . "</p>";
}

// Check if tables exist
$tables = ['students', 'users', 'classes', 'subjects', 'marks', 'exam_subjects', 'attendance'];
foreach ($tables as $table) {
    try {
        $result = $db->query("SELECT 1 FROM $table LIMIT 1");
        echo "<p style='color: green;'>✓ Table $table: EXISTS</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Table $table: MISSING</p>";
    }
}

// Check teacher data
$teacherClasses = $teacherService->getTeacherClasses($teacherId);
echo "<p>Teacher Classes: " . count($teacherClasses) . " found</p>";

// Check if there's any data in key tables
$tablesToCheck = ['marks', 'exam_subjects', 'students'];
foreach ($tablesToCheck as $table) {
    $count = $db->query("SELECT COUNT(*) as count FROM $table")->fetch(PDO::FETCH_ASSOC);
    echo "<p>Table $table: " . $count['count'] . " records</p>";
}

// Test the performance service
echo "<h3>Testing Performance Service</h3>";

// Get first student if exists
$student = $db->query("SELECT id FROM students LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($student) {
    echo "<p>Testing with student ID: " . $student['id'] . "</p>";
    $performanceData = $performanceService->getStudentPerformance($student['id']);
    echo "<p>Performance data retrieved: " . (!empty($performanceData) ? 'SUCCESS' : 'EMPTY') . "</p>";
    echo "<pre>" . print_r($performanceData, true) . "</pre>";
} else {
    echo "<p style='color: orange;'>No students found in database</p>";
}

// Get first class if exists
$class = $db->query("SELECT id FROM classes LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($class) {
    echo "<p>Testing with class ID: " . $class['id'] . "</p>";
    $classPerformance = $performanceService->getClassPerformance($class['id']);
    echo "<p>Class performance data retrieved: " . (!empty($classPerformance) ? 'SUCCESS' : 'EMPTY') . "</p>";
} else {
    echo "<p style='color: orange;'>No classes found in database</p>";
}

echo "<h3>Sample Data Setup</h3>";
echo "<p>If you see no data above, you need to add sample data to your database.</p>";

?>
<a href="student_performance.php" class="btn btn-primary">Back to Performance Page</a>