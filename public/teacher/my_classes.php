<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/ClassService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$classService = new ClassService($db);

$teacherId = $_SESSION['user_id'];
$teacherClasses = $teacherService->getTeacherClasses($teacherId);
$teacherSubjects = $teacherService->getTeacherSubjects($teacherId);

// Get class details if specific class is selected
$selectedClassId = $_GET['class_id'] ?? null;
$classDetails = null;
$classStudents = [];

if ($selectedClassId) {
    $classDetails = $classService->getClassWithDetails($selectedClassId);
    $classStudents = $classService->getClassStudents($selectedClassId);
}

$title = $selectedClassId ? "Class Details" : "My Classes";
include '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">
                <?= $selectedClassId ? htmlspecialchars($classDetails['name']) : 'My Classes' ?>
            </h1>
            <div class="flex space-x-2">
                <?php if ($selectedClassId): ?>
                    <a href="my_classes.php" class="btn bg-gray-200 hover:bg-gray-300">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Classes
                    </a>
                <?php endif; ?>
                <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                </a>
            </div>
        </div>

        <?php if (!$selectedClassId): ?>
            <!-- Classes Grid View -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                <?php if (empty($teacherClasses)): ?>
                    <div class="col-span-full text-center py-12">
                        <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">No Classes Assigned</h3>
                        <p class="text-gray-600">You haven't been assigned to any classes yet.</p>
                        <p class="text-sm text-gray-500 mt-2">Please contact the administrator.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($teacherClasses as $class): ?>
                        <div class="class-card">
                            <div class="class-card-header">
                                <div class="class-icon">
                                    <i class="fas fa-chalkboard"></i>
                                </div>
                                <div class="class-info">
                                    <h3 class="class-name"><?= htmlspecialchars($class['name']) ?></h3>
                                    <p class="class-description"><?= htmlspecialchars($class['description'] ?? 'Class') ?></p>
                                </div>
                            </div>
                            <div class="class-stats">
                                <div class="stat">
                                    <span class="stat-number">
                                        <?= $classService->getClassStudentCount($class['id']) ?>
                                    </span>
                                    <span class="stat-label">Students</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-number">
                                        <?= $teacherService->getClassSubjectCount($teacherId, $class['id']) ?>
                                    </span>
                                    <span class="stat-label">Subjects</span>
                                </div>
                            </div>
                            <div class="class-actions">
                                <a href="my_classes.php?class_id=<?= $class['id'] ?>" class="btn-primary">
                                    <i class="fas fa-eye mr-1"></i> View Details
                                </a>
                                <a href="enter_marks.php?class_id=<?= $class['id'] ?>" class="btn-secondary">
                                    <i class="fas fa-edit mr-1"></i> Enter Marks
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Teacher's Subjects -->
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">My Subjects</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($teacherSubjects)): ?>
                        <p class="text-gray-500 text-center py-4">No subjects assigned.</p>
                    <?php else: ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach ($teacherSubjects as $subject): ?>
                                <div class="subject-item">
                                    <div class="subject-icon">
                                        <i class="fas fa-book"></i>
                                    </div>
                                    <div class="subject-info">
                                        <h4 class="subject-name"><?= htmlspecialchars($subject['name']) ?></h4>
                                        <p class="subject-class"><?= htmlspecialchars($subject['class_name']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <!-- Class Details View -->
            <?php if ($classDetails): ?>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Class Information -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Class Information</h2>
                        </div>
                        <div class="card-body">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Class Name</label>
                                    <p class="font-semibold"><?= htmlspecialchars($classDetails['name']) ?></p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Description</label>
                                    <p class="text-gray-700"><?= htmlspecialchars($classDetails['description'] ?? 'No description available') ?></p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600">Class Code</label>
                                    <p class="font-mono"><?= htmlspecialchars($classDetails['code']) ?></p>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-600">Total Students</label>
                                        <p class="text-2xl font-bold text-primary"><?= $classDetails['student_count'] ?? 0 ?></p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-600">Subjects</label>
                                        <p class="text-2xl font-bold text-primary"><?= $classDetails['subject_count'] ?? 0 ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Quick Actions</h2>
                        </div>
                        <div class="card-body">
                            <div class="space-y-3">
                                <a href="enter_marks.php?class_id=<?= $classDetails['id'] ?>" class="quick-action-btn">
                                    <i class="fas fa-edit"></i>
                                    <span>Enter Marks</span>
                                </a>
                                <a href="attendance.php?class_id=<?= $classDetails['id'] ?>" class="quick-action-btn">
                                    <i class="fas fa-calendar-check"></i>
                                    <span>Take Attendance</span>
                                </a>
                                <a href="student_performance.php?class_id=<?= $classDetails['id'] ?>" class="quick-action-btn">
                                    <i class="fas fa-chart-bar"></i>
                                    <span>View Performance</span>
                                </a>
                                <a href="reports.php?class_id=<?= $classDetails['id'] ?>" class="quick-action-btn">
                                    <i class="fas fa-file-pdf"></i>
                                    <span>Generate Report</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Class Statistics -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Class Statistics</h2>
                        </div>
                        <div class="card-body">
                            <div class="space-y-4">
                                <div class="stat-item">
                                    <div class="stat-icon bg-green-100 text-green-600">
                                        <i class="fas fa-user-check"></i>
                                    </div>
                                    <div>
                                        <p class="stat-number"><?= round(($classDetails['student_count'] ?? 0) * 0.85) ?></p>
                                        <p class="stat-label">Average Attendance</p>
                                    </div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-icon bg-blue-100 text-blue-600">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div>
                                        <p class="stat-number">78%</p>
                                        <p class="stat-label">Overall Performance</p>
                                    </div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-icon bg-purple-100 text-purple-600">
                                        <i class="fas fa-tasks"></i>
                                    </div>
                                    <div>
                                        <p class="stat-number"><?= $teacherService->getPendingMarksForClass($teacherId, $classDetails['id']) ?></p>
                                        <p class="stat-label">Pending Marks</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students List -->
                <div class="card">
                    <div class="card-header flex justify-between items-center">
                        <h2 class="text-lg font-semibold">Students (<?= count($classStudents) ?>)</h2>
                        <div class="flex space-x-2">
                            <button class="btn bg-gray-200 hover:bg-gray-300 text-sm">
                                <i class="fas fa-download mr-1"></i> Export
                            </button>
                            <button class="btn btn-primary text-sm">
                                <i class="fas fa-print mr-1"></i> Print List
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($classStudents)): ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-users text-4xl mb-4 text-gray-300"></i>
                                <p>No students enrolled in this class.</p>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Student</th>
                                            <th>Roll Number</th>
                                            <th>Email</th>
                                            <th>Admission Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($classStudents as $index => $student): ?>
                                            <tr>
                                                <td class="font-medium"><?= $index + 1 ?></td>
                                                <td>
                                                    <div class="flex items-center">
                                                        <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center mr-3">
                                                            <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                                                        </div>
                                                        <?= htmlspecialchars($student['full_name']) ?>
                                                    </div>
                                                </td>
                                                <td class="font-mono"><?= htmlspecialchars($student['roll_number']) ?></td>
                                                <td><?= htmlspecialchars($student['email'] ?? 'N/A') ?></td>
                                                <td><?= date('M j, Y', strtotime($student['admission_date'])) ?></td>
                                                <td>
                                                    <div class="flex space-x-2">
                                                        <a href="student_profile.php?student_id=<?= $student['id'] ?>" 
                                                           class="text-primary hover:text-primary-dark" title="View Profile">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="student_performance.php?student_id=<?= $student['id'] ?>" 
                                                           class="text-blue-600 hover:text-blue-800" title="Performance">
                                                            <i class="fas fa-chart-line"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-8">
                        <i class="fas fa-exclamation-triangle text-4xl text-yellow-300 mb-4"></i>
                        <p class="text-gray-500">Class not found or you don't have access to this class.</p>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<style>
.class-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    transition: all 0.3s ease;
}

.class-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

.class-card-header {
    padding: 1.5rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
}

.class-icon {
    width: 50px;
    height: 50px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-size: 1.5rem;
}

.class-info {
    flex: 1;
}

.class-name {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.class-description {
    opacity: 0.9;
    font-size: 0.875rem;
}

.class-stats {
    padding: 1rem 1.5rem;
    display: flex;
    justify-content: space-around;
    border-bottom: 1px solid #e5e7eb;
}

.stat {
    text-align: center;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: 700;
    color: #374151;
}

.stat-label {
    font-size: 0.75rem;
    color: #6b7280;
}

.class-actions {
    padding: 1rem 1.5rem;
    display: flex;
    gap: 0.5rem;
}

.btn-primary, .btn-secondary {
    flex: 1;
    padding: 0.5rem;
    text-align: center;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.875rem;
    transition: all 0.3s ease;
}

.btn-primary {
    background: #6366f1;
    color: white;
}

.btn-primary:hover {
    background: #4f46e5;
}

.btn-secondary {
    background: #f3f4f6;
    color: #374151;
    border: 1px solid #e5e7eb;
}

.btn-secondary:hover {
    background: #e5e7eb;
}

.subject-item {
    display: flex;
    align-items: center;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}

.subject-icon {
    width: 40px;
    height: 40px;
    background: #e0e7ff;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    color: #6366f1;
}

.subject-info {
    flex: 1;
}

.subject-name {
    font-weight: 600;
    color: #374151;
}

.subject-class {
    font-size: 0.875rem;
    color: #6b7280;
}

.quick-action-btn {
    display: flex;
    align-items: center;
    padding: 0.75rem;
    background: #f8fafc;
    border-radius: 8px;
    text-decoration: none;
    color: #374151;
    transition: all 0.3s ease;
}

.quick-action-btn:hover {
    background: #6366f1;
    color: white;
}

.quick-action-btn i {
    margin-right: 0.5rem;
    width: 16px;
}

.stat-item {
    display: flex;
    align-items: center;
}

.stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
}

.stat-number {
    font-size: 1.25rem;
    font-weight: 700;
    color: #374151;
}

.stat-label {
    font-size: 0.875rem;
    color: #6b7280;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add any class-specific JavaScript here
    console.log('My Classes page loaded');
});
</script>

<?php include '../../src/views/teacher/footer.php'; ?>