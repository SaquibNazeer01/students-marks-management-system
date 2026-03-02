<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/StudentService.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/MaterialService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('student');

$db = (new Database())->getConnection();
$studentService = new StudentService($db);
$examService = new ExamService($db);
$materialService = new MaterialService($db);

// Get student-specific data
$studentId = $_SESSION['user_id'];
$student = $studentService->getStudentByUserId($studentId);

// If student record doesn't exist, create it automatically
if (!$student) {
    $student = $studentService->createStudentRecord($studentId);
    if (!$student) {
        die("Unable to create student record. Please contact administrator.");
    }
}

$studentStats = $studentService->getStudentStatistics($student['id']);
$upcomingExams = $studentService->getUpcomingExams($student['id']);
$recentResults = $studentService->getRecentResults($student['id']);
$performanceTrend = $studentService->getPerformanceTrend($student['id']);
$studentMaterials = $materialService->getStudentMaterials($student['id']);

$title = "Student Dashboard";
include '../../src/views/student/header.php';
?>

<main class="p-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Student Portal</h1>
        <p class="text-gray-600">View your results, performance, and academic information</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="stat-card animate-fadeIn" style="animation-delay: 0.1s;">
            <div class="stat-icon primary">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-content">
                <h3><?= $studentStats['overall_percentage'] ?>%</h3>
                <p>Overall Percentage</p>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.2s;">
            <div class="stat-icon success">
                <i class="fas fa-medal"></i>
            </div>
            <div class="stat-content">
                <h3><?= $studentStats['class_rank'] ?></h3>
                <p>Class Rank</p>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.3s;">
            <div class="stat-icon warning">
                <i class="fas fa-book"></i>
            </div>
            <div class="stat-content">
                <h3><?= $studentStats['total_subjects'] ?></h3>
                <p>Subjects</p>
            </div>
        </div>

        <div class="stat-card animate-fadeIn" style="animation-delay: 0.4s;">
            <div class="stat-icon danger">
                <i class="fas fa-file"></i>
            </div>
            <div class="stat-content">
                <h3><?= count($studentMaterials) ?></h3>
                <p>Study Materials</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Recent Results -->
        <div class="card animate-fadeIn" style="animation-delay: 0.5s;">
            <div class="card-header">
                <h2>Recent Results</h2>
                <a href="my_results.php" class="text-sm text-primary hover:underline">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentResults)): ?>
                    <p class="text-gray-500 text-center py-4">No results available yet</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Exam</th>
                                <th>Score</th>
                                <th>Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentResults as $result): ?>
                                <tr>
                                    <td class="font-medium"><?= htmlspecialchars($result['subject_name']) ?></td>
                                    <td class="text-sm text-gray-600"><?= htmlspecialchars($result['exam_name']) ?></td>
                                    <td>
                                        <span class="font-semibold"><?= $result['marks_obtained'] ?>/<?= $result['max_marks'] ?></span>
                                        <div class="text-xs text-gray-500"><?= $result['percentage'] ?>%</div>
                                    </td>
                                    <td>
                                        <span class="px-2 py-1 rounded-full text-xs <?= $result['grade_color'] ?>">
                                            <?= $result['grade'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Study Materials -->
        <div class="card animate-fadeIn" style="animation-delay: 0.6s;">
            <div class="card-header">
                <h2>Recent Study Materials</h2>
                <a href="student_materials.php" class="text-sm text-primary hover:underline">View All</a>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <?php if (empty($studentMaterials)): ?>
                        <p class="text-gray-500 text-center py-4">No study materials available</p>
                    <?php else: ?>
                        <?php foreach (array_slice($studentMaterials, 0, 3) as $material): ?>
                            <div class="flex items-start p-3 bg-gray-50 rounded-lg">
                                <div class="flex-shrink-0 bg-indigo-100 p-2 rounded-full text-indigo-600 mr-3">
                                    <i class="fas fa-<?= $material['file_type_icon'] ?>"></i>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-medium"><?= htmlspecialchars($material['title']) ?></h3>
                                    <p class="text-sm text-gray-600"><?= htmlspecialchars($material['subject_name']) ?> • <?= htmlspecialchars($material['class_name']) ?></p>
                                    <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars(substr($material['description'], 0, 80)) ?>...</p>
                                    <div class="flex items-center mt-2 text-xs text-gray-500">
                                        <span class="mr-3"><?= $materialService->formatFileSize($material['file_size']) ?></span>
                                        <span><?= date('M j, Y', strtotime($material['created_at'])) ?></span>
                                        <?php if ($material['uploaded_by'] === 'student'): ?>
                                            <span class="ml-3 px-2 py-1 bg-green-100 text-green-800 rounded-full">Student Upload</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div>
                                    <a href="<?= $material['file_path'] ?>" class="btn btn-primary btn-sm" target="_blank" download>
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php if (count($studentMaterials) > 3): ?>
                <div class="mt-4 text-center">
                    <a href="student_materials.php" class="btn btn-outline">
                        <i class="fas fa-folder-open mr-2"></i> View All Materials
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upcoming Exams -->
    <div class="card animate-fadeIn mb-8" style="animation-delay: 0.7s;">
        <div class="card-header">
            <h2>Upcoming Exams</h2>
            <a href="exam_schedule.php" class="text-sm text-primary hover:underline">View Schedule</a>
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
                                <h3 class="font-medium"><?= htmlspecialchars($exam['exam_name']) ?> - <?= htmlspecialchars($exam['subject_name']) ?></h3>
                                <p class="text-sm text-gray-600">Date: <?= date('M j, Y', strtotime($exam['exam_date'])) ?></p>
                                <p class="text-sm text-gray-600">Time: <?= $exam['start_time'] ?> - <?= $exam['end_time'] ?></p>
                                <?php if ($exam['room_number']): ?>
                                    <p class="text-sm text-gray-600">Room: <?= htmlspecialchars($exam['room_number']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Performance Overview -->
    <div class="card animate-fadeIn mb-8" style="animation-delay: 0.8s;">
        <div class="card-header">
            <h2>Performance Overview</h2>
        </div>
        <div class="card-body">
            <?php if (empty($performanceTrend)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-chart-line text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No performance data available</p>
                    <p class="text-sm text-gray-400 mt-2">Take some exams to see your performance trends</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="text-center p-4 bg-blue-50 rounded-lg">
                        <div class="text-2xl font-bold text-blue-600">
                            <?= number_format(array_sum(array_column($performanceTrend, 'percentage')) / count($performanceTrend), 1) ?>%
                        </div>
                        <div class="text-blue-600">Average Performance</div>
                    </div>
                    <div class="text-center p-4 bg-green-50 rounded-lg">
                        <div class="text-2xl font-bold text-green-600"><?= count($performanceTrend) ?></div>
                        <div class="text-green-600">Exams Taken</div>
                    </div>
                    <div class="text-center p-4 bg-purple-50 rounded-lg">
                        <div class="text-2xl font-bold text-purple-600"><?= $studentStats['passed_exams'] ?></div>
                        <div class="text-purple-600">Exams Passed</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card animate-fadeIn" style="animation-delay: 0.9s;">
        <div class="card-header">
            <h2>Quick Actions</h2>
        </div>
        <div class="card-body grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
            <a href="my_results.php" class="quick-action-btn">
                <i class="fas fa-clipboard-list text-2xl mb-2"></i>
                <span class="font-medium">My Results</span>
            </a>
            <a href="student_materials.php" class="quick-action-btn">
                <i class="fas fa-book text-2xl mb-2"></i>
                <span class="font-medium">Study Materials</span>
            </a>
            <a href="exam_schedule.php" class="quick-action-btn">
                <i class="fas fa-calendar-alt text-2xl mb-2"></i>
                <span class="font-medium">Exam Schedule</span>
            </a>
            <a href="profile.php" class="quick-action-btn">
                <i class="fas fa-user text-2xl mb-2"></i>
                <span class="font-medium">My Profile</span>
            </a>
        </div>
    </div>
</main>
<script> 

// Real-time notification updates
function checkForNewNotifications() {
    fetch('get_notification_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.unreadCount > 0) {
                updateNotificationBadge(data.unreadCount);
                if (data.unreadCount > currentUnreadCount) {
                    showNewNotificationAlert();
                }
                currentUnreadCount = data.unreadCount;
            }
        })
        .catch(error => console.error('Error checking notifications:', error));
}

function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

function showNewNotificationAlert() {
    // Show a subtle alert for new notifications
    const alert = document.createElement('div');
    alert.className = 'fixed top-4 right-4 bg-blue-500 text-white px-4 py-2 rounded-lg shadow-lg z-50';
    alert.innerHTML = 'You have new notifications';
    document.body.appendChild(alert);
    
    setTimeout(() => {
        alert.remove();
    }, 3000);
}

// Check for new notifications every 30 seconds
let currentUnreadCount = <?= $unreadCount ?>;
setInterval(checkForNewNotifications, 30000);

</script>


<?php include '../../src/views/student/footer.php'; ?>

<?php 
include '../../src/components/ChatbotWidget.php';

include '../../src/views/student/footer.php';
?>