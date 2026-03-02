<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/ClassService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$examService = new ExamService($db);
$classService = new ClassService($db);

// Get teacher-specific data
$teacherId = $_SESSION['user_id'];
$teacherStats = $teacherService->getTeacherStatistics($teacherId);
$upcomingExams = $teacherService->getUpcomingExams($teacherId);
$pendingMarks = $teacherService->getPendingMarksEntries($teacherId);
$recentActivity = $teacherService->getRecentActivity($teacherId);
$teacherClasses = $teacherService->getTeacherClasses($teacherId);

// Handle quick actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'mark_all_done':
            // Logic to mark all pending tasks as done
            $success = "All tasks marked as completed!";
            break;
    }
}

$title = "Teacher Dashboard";
include_once '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <!-- Header with Quick Stats -->
    <div class="mb-8">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Teacher Portal</h1>
                <p class="text-gray-600">Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</p>
            </div>
            <div class="flex items-center space-x-4">
                <span class="text-sm text-gray-500">Today: <?= date('F j, Y') ?></span>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="stat-card animate-fadeIn" style="animation-delay: 0.1s;">
            <div class="stat-icon primary">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['total_students'] ?? 0 ?></h3>
                <p>Total Students</p>
                <span class="text-xs text-green-600">+5% this term</span>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.2s;">
            <div class="stat-icon success">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['total_subjects'] ?? 0 ?></h3>
                <p>Subjects</p>
                <span class="text-xs text-blue-600"><?= count($teacherClasses) ?> classes</span>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.3s;">
            <div class="stat-icon warning">
                <i class="fas fa-tasks"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['pending_marks'] ?? 0 ?></h3>
                <p>Pending Marks</p>
                <?php if ($teacherStats['pending_marks'] > 0): ?>
                    <span class="text-xs text-red-600">Attention needed</span>
                <?php else: ?>
                    <span class="text-xs text-green-600">All caught up!</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.4s;">
            <div class="stat-icon danger">
                <i class="fas fa-chalkboard"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['total_classes'] ?? 0 ?></h3>
                <p>Classes</p>
                <span class="text-xs text-purple-600">Active</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Pending Tasks -->
        <div class="card animate-fadeIn" style="animation-delay: 0.5s;">
            <div class="card-header flex justify-between items-center">
                <h2>Pending Tasks</h2>
                <?php if (!empty($pendingMarks)): ?>
                    <form method="POST" class="inline">
                        <input type="hidden" name="action" value="mark_all_done">
                        <button type="submit" class="text-xs text-primary hover:underline">
                            Mark all done
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <?php if (empty($pendingMarks)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-check-circle text-4xl mb-4 text-green-300"></i>
                            <p>No pending tasks</p>
                            <p class="text-sm mt-2">All marks are up to date!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingMarks as $task): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border-l-4 border-orange-500">
                                <div class="flex-1">
                                    <h3 class="font-medium text-sm"><?= htmlspecialchars($task['exam_name'] ?? 'Unknown Exam') ?></h3>
                                    <p class="text-xs text-gray-600">
                                        <?= htmlspecialchars($task['class_name'] ?? 'Unknown Class') ?> • 
                                        <?= htmlspecialchars($task['subject_name'] ?? 'Unknown Subject') ?>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <i class="fas fa-clock mr-1"></i>
                                        Due: <?= isset($task['due_date']) ? date('M j, Y', strtotime($task['due_date'])) : 'ASAP' ?>
                                    </p>
                                </div>
                                <a href="enter_marks.php?exam_id=<?= $task['exam_id'] ?? '' ?>&class_id=<?= $task['class_id'] ?? '' ?>" 
                                   class="btn btn-primary px-3 py-1 text-xs whitespace-nowrap">
                                    <i class="fas fa-edit mr-1"></i> Enter
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- My Classes -->
        <div class="card animate-fadeIn" style="animation-delay: 0.6s;">
            <div class="card-header">
                <h2>My Classes</h2>
            </div>
            <div class="card-body">
                <div class="space-y-3">
                    <?php if (empty($teacherClasses)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-users text-4xl mb-4 text-gray-300"></i>
                            <p>No classes assigned</p>
                            <p class="text-sm mt-2">Contact administrator</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($teacherClasses as $class): ?>
                            <a href="class_details.php?id=<?= $class['id'] ?>" class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-chalkboard text-blue-600"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-sm"><?= htmlspecialchars($class['name']) ?></h3>
                                        <p class="text-xs text-gray-600"><?= htmlspecialchars($class['description'] ?? 'Class') ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">
                                        <?= $classService->getClassStudentCount($class['id']) ?> students
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="mt-4 pt-4 border-t">
                    <a href="my_classes.php" class="btn btn-outline w-full text-center">
                        <i class="fas fa-list mr-2"></i> View All Classes
                    </a>
                </div>
            </div>
        </div>

        <!-- Upcoming Exams -->
        <div class="card animate-fadeIn" style="animation-delay: 0.7s;">
            <div class="card-header">
                <h2>Upcoming Exams</h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <?php if (empty($upcomingExams)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-calendar-times text-4xl mb-4 text-gray-300"></i>
                            <p>No upcoming exams</p>
                            <p class="text-sm mt-2">Check back later for scheduled exams</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingExams as $exam): ?>
                            <div class="flex items-start p-3 bg-gray-50 rounded-lg border-l-4 border-purple-500">
                                <div class="flex-shrink-0 bg-purple-100 p-2 rounded-full text-purple-600 mr-3">
                                    <i class="fas fa-calendar-day"></i>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-medium text-sm"><?= htmlspecialchars($exam['name'] ?? 'Unknown Exam') ?></h3>
                                    <p class="text-xs text-gray-600">
                                        <i class="fas fa-chalkboard mr-1"></i>
                                        <?= htmlspecialchars($exam['class_name'] ?? 'Unknown Class') ?>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <i class="fas fa-clock mr-1"></i>
                                        <?= isset($exam['exam_date']) ? date('M j, Y', strtotime($exam['exam_date'])) : 'Date TBD' ?>
                                    </p>
                                    <div class="mt-2 flex space-x-2">
                                        <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                            <?= ucfirst($exam['status'] ?? 'scheduled') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity & Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Activity -->
        <div class="card animate-fadeIn" style="animation-delay: 0.8s;">
            <div class="card-header">
                <h2>Recent Activity</h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <?php if (empty($recentActivity)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-history text-4xl mb-4 text-gray-300"></i>
                            <p>No recent activity</p>
                            <p class="text-sm mt-2">Your activity will appear here</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentActivity as $activity): ?>
                            <div class="flex items-start">
                                <div class="flex-shrink-0 bg-green-100 p-2 rounded-full text-green-600 mr-3">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900">
                                        <?= htmlspecialchars($activity['description'] ?? 'Unknown activity') ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        <i class="fas fa-clock mr-1"></i>
                                        <?= isset($activity['created_at']) ? date('M j, Y g:i A', strtotime($activity['created_at'])) : 'Recently' ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="mt-4 pt-4 border-t">
                    <a href="activity_log.php" class="text-sm text-primary hover:underline">
                        <i class="fas fa-history mr-1"></i> View Full Activity Log
                    </a>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card animate-fadeIn" style="animation-delay: 0.9s;">
            <div class="card-header">
                <h2>Quick Actions</h2>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-2 gap-4">
                    <a href="enter_marks.php" class="quick-action-btn-large">
                        <div class="quick-action-icon bg-blue-100 text-blue-600">
                            <i class="fas fa-edit"></i>
                        </div>
                        <span class="font-medium">Enter Marks</span>
                        <span class="text-xs text-gray-600">Grade students</span>
                    </a>
                    
                    <a href="my_classes.php" class="quick-action-btn-large">
                        <div class="quick-action-icon bg-green-100 text-green-600">
                            <i class="fas fa-users"></i>
                        </div>
                        <span class="font-medium">My Classes</span>
                        <span class="text-xs text-gray-600">Manage classes</span>
                    </a>
                    
                    <a href="student_performance.php" class="quick-action-btn-large">
                        <div class="quick-action-icon bg-purple-100 text-purple-600">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <span class="font-medium">Performance</span>
                        <span class="text-xs text-gray-600">View analytics</span>
                    </a>
                    
                    <a href="teaching_materials.php" class="quick-action-btn-large">
                        <div class="quick-action-icon bg-orange-100 text-orange-600">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <span class="font-medium">Materials</span>
                        <span class="text-xs text-gray-600">Resources</span>
                    </a>
                    
                    <a href="attendance.php" class="quick-action-btn-large">
                        <div class="quick-action-icon bg-red-100 text-red-600">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <span class="font-medium">Attendance</span>
                        <span class="text-xs text-gray-600">Track presence</span>
                    </a>
                    
                    <a href="reports.php" class="quick-action-btn-large">
                        <div class="quick-action-icon bg-indigo-100 text-indigo-600">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <span class="font-medium">Reports</span>
                        <span class="text-xs text-gray-600">Generate reports</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.quick-action-btn-large {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    text-align: center;
    border: 2px dashed #e5e7eb;
    border-radius: 12px;
    text-decoration: none;
    color: #374151;
    transition: all 0.3s ease;
}

.quick-action-btn-large:hover {
    border-color: #6366f1;
    background-color: #6366f1;
    color: white;
    transform: translateY(-2px);
}

.quick-action-btn-large:hover .quick-action-icon {
    background-color: white !important;
    color: #6366f1 !important;
}

.quick-action-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.75rem;
    font-size: 1.25rem;
    transition: all 0.3s ease;
}

.btn-outline {
    border: 1px solid #6366f1;
    color: #6366f1;
    background: transparent;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-outline:hover {
    background-color: #6366f1;
    color: white;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add any dashboard-specific JavaScript here
    console.log('Teacher dashboard loaded successfully');
    
    // Auto-refresh data every 5 minutes
    setInterval(() => {
        console.log('Refreshing dashboard data...');
        // You can add AJAX calls here to refresh data
    }, 300000);
});
</script>

<?php include_once '../../src/views/teacher/footer.php'; ?>