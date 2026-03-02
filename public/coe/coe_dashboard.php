<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/ResultService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$examService = new ExamService($db);
$resultService = new ResultService($db);

// Get dashboard data
$upcomingExams = $examService->getUpcomingExams();
$recentExams = $examService->getRecentExams(5);
$pendingApprovals = $resultService->getPendingApprovals();
$stats = [
    'upcomingExams' => count($upcomingExams),
    'completedExams' => $examService->getCompletedExamCount(),
    'pendingApprovals' => count($pendingApprovals),
    'teachers' => $examService->getTeacherCount()
];

// Include header
include '../../src/views/coe/header.php';

?>

<!-- src/views/coe/header.php -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'COE Dashboard') ?> | SMSS</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="../public/assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="font-sans bg-gray-50">
    <div class="main-container">
        <!-- Rest of your header content -->
<main class="p-8">
  <!-- Header -->
  <div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900">Examination Control Panel</h1>
    <p class="text-gray-600">Manage all examination activities and results</p>
  </div>

  <!-- Stats Cards -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <?php foreach ([
      ['count' => $stats['upcomingExams'], 'label' => 'Upcoming Exams', 'icon' => 'calendar-alt', 'color' => 'primary'],
      ['count' => $stats['completedExams'], 'label' => 'Completed Exams', 'icon' => 'check-circle', 'color' => 'success'],
      ['count' => $stats['pendingApprovals'], 'label' => 'Pending Approvals', 'icon' => 'exclamation-circle', 'color' => 'warning'],
      ['count' => $stats['teachers'], 'label' => 'Teachers', 'icon' => 'users', 'color' => 'danger']
    ] as $index => $stat): ?>
    <div class="stat-card animate-fadeIn" style="animation-delay: <?= ($index + 1) * 0.1 ?>s">
      <div class="stat-icon <?= $stat['color'] ?>">
        <i class="fas fa-<?= $stat['icon'] ?>"></i>
      </div>
      <div class="stat-content">
        <h3><?= $stat['count'] ?></h3>
        <p><?= $stat['label'] ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Recent Exams -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="card animate-fadeIn" style="animation-delay: 0.5s;">
      <div class="card-header">
        <h2>Recent Exams</h2>
        <a href="manage_exams.php" class="text-sm text-primary hover:underline">View All</a>
      </div>
      <div class="card-body">
        <table class="table">
          <thead>
            <tr>
              <th>Exam</th>
              <th>Date</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentExams as $exam): ?>
            <tr>
              <td><?= htmlspecialchars($exam['name']) ?></td>
              <td><?= date('d M Y', strtotime($exam['exam_date'])) ?></td>
              <td>
                <span class="px-2 py-1 text-xs rounded-full 
                  <?= $exam['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                     ($exam['status'] === 'scheduled' ? 'bg-blue-100 text-blue-800' : 
                     'bg-gray-100 text-gray-800') ?>">
                  <?= ucfirst($exam['status']) ?>
                </span>
              </td>
              <td>
                <a href="edit_exam.php?id=<?= $exam['id'] ?>" class="text-primary hover:underline mr-2">
                  <i class="fas fa-edit"></i>
                </a>
                <a href="#" class="text-danger hover:underline delete-exam" data-id="<?= $exam['id'] ?>">
                  <i class="fas fa-trash"></i>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pending Approvals -->
    <div class="card animate-fadeIn" style="animation-delay: 0.6s;">
      <div class="card-header">
        <h2>Pending Approvals</h2>
      </div>
      <div class="card-body">
        <div class="space-y-4">
          <?php if (empty($pendingApprovals)): ?>
            <p class="text-gray-500 text-center py-4">No pending approvals</p>
          <?php else: ?>
            <?php foreach ($pendingApprovals as $approval): ?>
            <div class="flex items-start">
              <div class="flex-shrink-0 bg-yellow-100 p-2 rounded-full text-yellow-600 mr-3">
                <i class="fas fa-exclamation"></i>
              </div>
              <div class="flex-1">
                <h3 class="font-medium"><?= htmlspecialchars($approval['exam_name']) ?> Results</h3>
                <p class="text-sm text-gray-600">Submitted by <?= htmlspecialchars($approval['teacher_name']) ?></p>
                <p class="text-sm text-gray-600">Class: <?= htmlspecialchars($approval['class_name']) ?></p>
                <div class="mt-2 flex space-x-2">
                  <button class="btn btn-primary px-3 py-1 text-sm approve-result" data-id="<?= $approval['id'] ?>">
                    Approve
                  </button>
                  <button class="btn bg-gray-200 px-3 py-1 text-sm hover:bg-gray-300 review-result" data-id="<?= $approval['id'] ?>">
                    Review
                  </button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="card animate-fadeIn" style="animation-delay: 0.7s;">
    <div class="card-header">
      <h2>Quick Actions</h2>
    </div>
    <div class="card-body grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
      <a href="create_exam.php" class="quick-action-btn">
        <i class="fas fa-calendar-plus text-2xl mb-2"></i>
        <span class="font-medium">Create Exam</span>
      </a>
      <a href="generate_reports.php" class="quick-action-btn">
        <i class="fas fa-file-pdf text-2xl mb-2"></i>
        <span class="font-medium">Generate Report</span>
      </a>
      <a href="user_management.php" class="quick-action-btn">
        <i class="fas fa-users-cog text-2xl mb-2"></i>
        <span class="font-medium">Manage Users</span>
      </a>
      <a href="system_settings.php" class="quick-action-btn">
        <i class="fas fa-cog text-2xl mb-2"></i>
        <span class="font-medium">System Settings</span>
      </a>
    </div>
  </div>
</main>

<script>
// JavaScript for interactive elements
document.addEventListener('DOMContentLoaded', function() {
    // Delete exam
    document.querySelectorAll('.delete-exam').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const examId = this.getAttribute('data-id');
            if (confirm('Are you sure you want to delete this exam?')) {
                fetch(`../../api/coe/exams/delete.php?id=${examId}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.closest('tr').remove();
                        showToast('Exam deleted successfully', 'success');
                    } else {
                        showToast(data.message || 'Error deleting exam', 'error');
                    }
                });
            }
        });
    });

    // Approve result
    document.querySelectorAll('.approve-result').forEach(btn => {
        btn.addEventListener('click', function() {
            const resultId = this.getAttribute('data-id');
            fetch(`../../api/coe/results/approve.php?id=${resultId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': '<?= $_SESSION['csrf_token'] ?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.closest('.flex.items-start').remove();
                    showToast('Result approved successfully', 'success');
                } else {
                    showToast(data.message || 'Error approving result', 'error');
                }
            });
        });
    });

    // Review result
    document.querySelectorAll('.review-result').forEach(btn => {
        btn.addEventListener('click', function() {
            const resultId = this.getAttribute('data-id');
            window.location.href = `review_result.php?id=${resultId}`;
        });
    });
});
</script>

<?php
// Include footer
include '../../src/views/coe/footer.php';
?>