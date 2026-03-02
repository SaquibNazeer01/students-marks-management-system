<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/StudentService.php';
require_once '../../src/services/AttendanceService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('student');

$db = (new Database())->getConnection();
$studentService = new StudentService($db);
$attendanceService = new AttendanceService($db);

// Get student data
$userId = $_SESSION['user_id'];
$student = $studentService->getStudentByUserId($userId);

if (!$student) {
    header('Location: login.php');
    exit();
}

// Get month filter (default to current month)
$selectedMonth = $_GET['month'] ?? date('Y-m');
$attendanceSummary = $studentService->getStudentAttendanceSummary($student['id'], $selectedMonth);
$monthlyAttendance = $studentService->getStudentMonthlyAttendance($student['id'], $selectedMonth);

// Generate available months for dropdown
$availableMonths = [];
$currentDate = new DateTime();
for ($i = 0; $i < 6; $i++) {
    $availableMonths[] = $currentDate->format('Y-m');
    $currentDate->modify('-1 month');
}

$title = "My Attendance";
include '../../src/views/student/header.php';
?>

<main class="p-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Attendance</h1>
                <p class="text-gray-600">Track your class attendance and records</p>
            </div>
            <div class="flex space-x-3">
                <form method="GET" class="flex items-center">
                    <select name="month" onchange="this.form.submit()" class="text-sm border border-gray-300 rounded px-3 py-2">
                        <?php foreach ($availableMonths as $month): ?>
                            <option value="<?= $month ?>" <?= $selectedMonth === $month ? 'selected' : '' ?>>
                                <?= date('F Y', strtotime($month . '-01')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>

        <!-- Attendance Overview -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="stat-card">
                <div class="stat-icon <?= $attendanceSummary['overall_percentage'] >= 75 ? 'primary' : ($attendanceSummary['overall_percentage'] >= 60 ? 'warning' : 'danger') ?>">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $attendanceSummary['overall_percentage'] ?>%</h3>
                    <p>Overall Attendance</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $attendanceSummary['total_present'] ?></h3>
                    <p>Present</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $attendanceSummary['total_absent'] ?></h3>
                    <p>Absent</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $attendanceSummary['total_late'] ?></h3>
                    <p>Late</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Subject-wise Attendance -->
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <h2 class="text-lg font-semibold"><?= date('F Y', strtotime($selectedMonth . '-01')) ?> Attendance by Subject</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($attendanceSummary['subject_attendance'])): ?>
                        <div class="text-center py-8">
                            <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500">No attendance records found for this month</p>
                            <p class="text-sm text-gray-400 mt-2">Attendance will appear here once your teacher marks it</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="table w-full">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Total Classes</th>
                                        <th>Present</th>
                                        <th>Absent</th>
                                        <th>Late</th>
                                        <th>Percentage</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendanceSummary['subject_attendance'] as $subject): ?>
                                        <tr>
                                            <td class="font-medium"><?= htmlspecialchars($subject['subject_name']) ?></td>
                                            <td><?= $subject['total_classes'] ?></td>
                                            <td class="text-green-600 font-semibold"><?= $subject['present_count'] ?></td>
                                            <td class="text-red-600"><?= $subject['absent_count'] ?></td>
                                            <td class="text-yellow-600"><?= $subject['late_count'] ?></td>
                                            <td>
                                                <span class="font-semibold"><?= $subject['percentage'] ?>%</span>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = 'bg-gray-100 text-gray-800';
                                                $statusText = 'No Data';
                                                
                                                if ($subject['percentage'] >= 90) {
                                                    $statusClass = 'bg-green-100 text-green-800';
                                                    $statusText = 'Excellent';
                                                } elseif ($subject['percentage'] >= 75) {
                                                    $statusClass = 'bg-blue-100 text-blue-800';
                                                    $statusText = 'Good';
                                                } elseif ($subject['percentage'] >= 60) {
                                                    $statusClass = 'bg-yellow-100 text-yellow-800';
                                                    $statusText = 'Average';
                                                } elseif ($subject['percentage'] > 0) {
                                                    $statusClass = 'bg-red-100 text-red-800';
                                                    $statusText = 'Poor';
                                                }
                                                ?>
                                                <span class="px-2 py-1 text-xs rounded-full <?= $statusClass ?>">
                                                    <?= $statusText ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attendance Summary -->
            <div class="space-y-6">
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Attendance Summary</h2>
                    </div>
                    <div class="card-body">
                        <div class="space-y-4">
                            <?php
                            $totalClasses = $attendanceSummary['total_present'] + $attendanceSummary['total_absent'] + $attendanceSummary['total_late'];
                            if ($totalClasses > 0):
                            ?>
                                <div>
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-gray-600">Present</span>
                                        <span class="font-semibold"><?= $attendanceSummary['total_present'] ?> days (<?= round(($attendanceSummary['total_present'] / $totalClasses) * 100) ?>%)</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-green-600 h-2 rounded-full" style="width: <?= ($attendanceSummary['total_present'] / $totalClasses) * 100 ?>%"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-gray-600">Absent</span>
                                        <span class="font-semibold"><?= $attendanceSummary['total_absent'] ?> days (<?= round(($attendanceSummary['total_absent'] / $totalClasses) * 100) ?>%)</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-red-600 h-2 rounded-full" style="width: <?= ($attendanceSummary['total_absent'] / $totalClasses) * 100 ?>%"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-gray-600">Late</span>
                                        <span class="font-semibold"><?= $attendanceSummary['total_late'] ?> days (<?= round(($attendanceSummary['total_late'] / $totalClasses) * 100) ?>%)</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-yellow-500 h-2 rounded-full" style="width: <?= ($attendanceSummary['total_late'] / $totalClasses) * 100 ?>%"></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-gray-500 text-center py-4">No attendance data available</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Attendance -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Recent Attendance</h2>
                    </div>
                    <div class="card-body">
                        <div class="space-y-3">
                            <?php if (empty($attendanceSummary['recent_records'])): ?>
                                <p class="text-gray-500 text-center py-4">No recent attendance</p>
                            <?php else: ?>
                                <?php foreach (array_slice($attendanceSummary['recent_records'], 0, 5) as $record): ?>
                                    <div class="flex justify-between items-center p-2 <?= $record['status'] === 'present' ? 'bg-green-50' : ($record['status'] === 'late' ? 'bg-yellow-50' : 'bg-red-50') ?> rounded">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= date('M j, Y', strtotime($record['attendance_date'])) ?>
                                            </div>
                                            <div class="text-xs text-gray-500"><?= htmlspecialchars($record['subject_name']) ?></div>
                                        </div>
                                        <span class="px-2 py-1 text-xs rounded-full <?= $record['status'] === 'present' ? 'bg-green-100 text-green-800' : ($record['status'] === 'late' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>">
                                            <?= ucfirst($record['status']) ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Attendance Record -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Daily Attendance Record - <?= date('F Y', strtotime($selectedMonth . '-01')) ?></h2>
            </div>
            <div class="card-body">
                <?php if (empty($monthlyAttendance)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-calendar-day text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No daily attendance records found for this month</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="table w-full">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Subject</th>
                                    
                                    <th>Status</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthlyAttendance as $record): ?>
                                <tr>
                                    <td class="font-medium"><?= date('M j, Y', strtotime($record['attendance_date'])) ?></td>
                                    <td class="font-medium"><?= htmlspecialchars($record['subject_name']) ?></td>
                                    
                                    <td>
                                        <span class="px-2 py-1 text-xs rounded-full <?= $record['status'] === 'present' ? 'bg-green-100 text-green-800' : ($record['status'] === 'late' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>">
                                            <?= ucfirst($record['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-sm text-gray-500"><?= htmlspecialchars($record['remarks'] ?? '') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include '../../src/views/student/footer.php'; ?>