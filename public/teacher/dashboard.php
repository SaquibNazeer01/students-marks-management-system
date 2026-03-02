<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/TimetableService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$examService = new ExamService($db);

// Get teacher-specific data
$teacherId = $_SESSION['user_id'];
$teacherStats = $teacherService->getTeacherStatistics($teacherId);
$upcomingExams = $teacherService->getUpcomingExams($teacherId);
$pendingMarks = $teacherService->getPendingMarksEntries($teacherId);
$recentActivity = $teacherService->getRecentActivity($teacherId);

$title = "Teacher Dashboard";
include_once '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Teacher Portal</h1>
        <p class="text-gray-600">Manage your classes, marks, and student performance</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="stat-card animate-fadeIn" style="animation-delay: 0.1s;">
            <div class="stat-icon primary">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['total_students'] ?></h3>
                <p>Total Students</p>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.2s;">
            <div class="stat-icon success">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['total_subjects'] ?></h3>
                <p>Subjects</p>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.3s;">
            <div class="stat-icon warning">
                <i class="fas fa-tasks"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['pending_marks'] ?></h3>
                <p>Pending Marks</p>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.4s;">
            <div class="stat-icon danger">
                <i class="fas fa-chalkboard"></i>
            </div>
            <div class="stat-content">
                <h3><?= $teacherStats['total_classes'] ?></h3>
                <p>Classes</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Pending Tasks -->
        <div class="card animate-fadeIn" style="animation-delay: 0.5s;">
            <div class="card-header">
                <h2>Pending Tasks</h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <?php if (empty($pendingMarks)): ?>
                        <p class="text-gray-500 text-center py-4">No pending tasks</p>
                    <?php else: ?>
                        <?php foreach ($pendingMarks as $task): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <h3 class="font-medium"><?= htmlspecialchars($task['exam_name']) ?></h3>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($task['class_name']) ?> - <?= htmlspecialchars($task['subject_name']) ?></p>
                                    <p class="text-sm text-gray-500">Due: <?= date('M j, Y', strtotime($task['due_date'])) ?></p>
                                </div>
                                <a href="../teacher/enter_marks.php?exam_id=<?= $task['exam_id'] ?>&class_id=<?= $task['class_id'] ?>" 
                                   class="btn btn-primary px-3 py-1 text-sm">
                                    Enter Marks
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Upcoming Exams -->
        <div class="card animate-fadeIn" style="animation-delay: 0.6s;">
            <div class="card-header">
                <h2>Upcoming Exams</h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <?php if (empty($upcomingExams)): ?>
                        <p class="text-gray-500 text-center py-4">No upcoming exams</p>
                    <?php else: ?>
                        <?php foreach ($upcomingExams as $exam): ?>
                            <div class="flex items-start p-3 bg-gray-50 rounded-lg">
                                <div class="flex-shrink-0 bg-indigo-100 p-2 rounded-full text-indigo-600 mr-3">
                                    <i class="fas fa-calendar-day"></i>
                                </div>
                                <div>
                                    <h3 class="font-medium"><?= htmlspecialchars($exam['name']) ?></h3>
                                    <p class="text-sm text-gray-600">Date: <?= date('M j, Y', strtotime($exam['exam_date'])) ?></p>
                                    <p class="text-sm text-gray-600">Class: <?= htmlspecialchars($exam['class_name']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="card animate-fadeIn" style="animation-delay: 0.7s;">
        <div class="card-header">
            <h2>Recent Activity</h2>
        </div>
        <div class="card-body">
            <div class="space-y-4">
                <?php if (empty($recentActivity)): ?>
                    <p class="text-gray-500 text-center py-4">No recent activity</p>
                <?php else: ?>
                    <?php foreach ($recentActivity as $activity): ?>
                        <div class="flex items-start">
                            <div class="flex-shrink-0 bg-green-100 p-2 rounded-full text-green-600 mr-3">
                                <i class="fas fa-check"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($activity['description']) ?></p>
                                <p class="text-sm text-gray-500"><?= date('M j, Y g:i A', strtotime($activity['created_at'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card animate-fadeIn" style="animation-delay: 0.8s;">
        <div class="card-header">
            <h2>Quick Actions</h2>
        </div>
        <div class="card-body grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            <a href="enter_marks.php" class="quick-action-btn">
        <i class="fas fa-edit text-2xl mb-2"></i>
        <span class="font-medium">Enter Marks</span>
            </a>
            <a href="exam_performance.php" class="quick-action-btn">
        <i class="fas fa-chart-bar text-2xl mb-2"></i>
        <span class="font-medium">View Performance</span>
            </a>
            <a href="../teacher/my_classes.php" class="quick-action-btn">
                <i class="fas fa-users text-2xl mb-2"></i>
                <span class="font-medium">My Classes</span>
            </a>
            <a href="../teacher/student_performance.php" class="quick-action-btn">
                <i class="fas fa-chart-bar text-2xl mb-2"></i>
                <span class="font-medium">Performance</span>
            </a>
            <a href="../teacher/teaching_materials.php" class="quick-action-btn">
                <i class="fas fa-book-open text-2xl mb-2"></i>
                <span class="font-medium">Materials</span>
            </a>
        </div>
    </div>
</main>

<?php include_once '../../src/views/teacher/footer.php'; ?>