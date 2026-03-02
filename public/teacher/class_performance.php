<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/PerformanceService.php';
require_once '../../src/services/AttendanceService.php';
require_once '../../src/services/ClassService.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$performanceService = new PerformanceService($db);
$attendanceService = new AttendanceService($db);
$classService = new ClassService($db);
$examService = new ExamService($db);

$teacherId = $_SESSION['user_id'];
$classId = $_GET['class_id'] ?? null;

// Get teacher's classes
$teacherClasses = $classService->getTeacherClasses($teacherId);
$classDetails = $classId ? $classService->getClassWithDetails($classId) : null;

// Get performance data
$performance = $classId ? $performanceService->getClassPerformance($classId) : null;
$trends = $classId ? $performanceService->getClassPerformanceTrends($classId) : null;
$attendanceStats = $classId ? $attendanceService->getAttendanceStats($classId, date('Y-m-d')) : null;
$topAttendees = $classId ? $attendanceService->getTopAttendees($classId, date('Y-m')) : [];

$title = "Class Performance";
include '../../src/views/teacher/header.php';
?>
<main class="p-8">
    <div class="max-w-6xl mx-auto">
        <h1 class="text-2xl font-bold mb-6">Class Performance</h1>
        <form method="GET" class="mb-6">
            <label class="block mb-2 font-medium">Select Class</label>
            <select name="class_id" class="w-64 px-3 py-2 border rounded" onchange="this.form.submit()">
                <option value="">Choose a class</option>
                <?php foreach ($teacherClasses as $class): ?>
                    <option value="<?= $class['id'] ?>" <?= $classId == $class['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($class['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    <?php if ($classDetails && $performance): ?>
        <div class="mb-8">
            <h2 class="text-xl font-semibold mb-2">Summary for <?= htmlspecialchars($classDetails['name']) ?></h2>
            <div class="grid grid-cols-2 md:grid-cols-5 gap-6 mb-6">
                <div class="bg-blue-50 p-4 rounded-lg text-center">
                    <div class="text-2xl font-bold text-blue-700"><?= $performance['average_marks'] ?></div>
                    <div class="text-sm text-blue-800">Average Marks</div>
                </div>
                <div class="bg-green-50 p-4 rounded-lg text-center">
                    <div class="text-2xl font-bold text-green-700"><?= $performance['pass_rate'] ?>%</div>
                    <div class="text-sm text-green-800">Pass Rate</div>
                </div>
                <div class="bg-yellow-50 p-4 rounded-lg text-center">
                    <div class="text-2xl font-bold text-yellow-700"><?= $performance['top_performer'] ?></div>
                    <div class="text-sm text-yellow-800">Top Performer</div>
                </div>
                <div class="bg-red-50 p-4 rounded-lg text-center">
                    <div class="text-2xl font-bold text-red-700"><?= $performance['bottom_performer'] ?></div>
                    <div class="text-sm text-red-800">Lowest Performer</div>
                </div>
                <div class="bg-indigo-50 p-4 rounded-lg text-center">
                    <div class="text-2xl font-bold text-indigo-700"><?= $attendanceStats['attendance_rate'] ?? 0 ?>%</div>
                    <div class="text-sm text-indigo-800">Attendance Rate (Today)</div>
                </div>
            <div class="mb-8">
                <h3 class="font-semibold mb-2">Top Attendees (This Month)</h3>
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Roll No</th>
                            <th>Attendance Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topAttendees as $attendee): ?>
                        <tr>
                            <td><?= htmlspecialchars($attendee['full_name']) ?></td>
                            <td><?= htmlspecialchars($attendee['roll_number']) ?></td>
                            <td><?= $attendee['attendance_rate'] ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            </div>
            <div class="mb-8">
                <h3 class="font-semibold mb-2">Grade Distribution</h3>
                <canvas id="gradeChart" height="120"></canvas>
            </div>
            <div class="mb-8">
                <h3 class="font-semibold mb-2">Performance Trends</h3>
                <canvas id="trendChart" height="120"></canvas>
            </div>
        </div>
        <?php elseif ($classId): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4">
                No performance data found for this class.
            </div>
        <?php endif; ?>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if ($performance && isset($performance['grade_distribution'])): ?>
const gradeData = <?= json_encode($performance['grade_distribution']) ?>;
const gradeChart = new Chart(document.getElementById('gradeChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: Object.keys(gradeData),
        datasets: [{
            label: 'Students',
            data: Object.values(gradeData),
            backgroundColor: [
                '#38bdf8','#22c55e','#fde047','#f87171','#a78bfa','#fbbf24','#34d399','#f472b6'
            ]
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
<?php endif; ?>
<?php if ($trends): ?>
const trendData = <?= json_encode($trends['marks_over_time']) ?>;
const trendChart = new Chart(document.getElementById('trendChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: trendData.labels,
        datasets: [{
            label: 'Average Marks',
            data: trendData.data,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37,99,235,0.1)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        plugins: { legend: { display: true } },
        scales: { y: { beginAtZero: true } }
    }
});
<?php endif; ?>
</script>
<?php include '../../src/views/teacher/footer.php'; ?>
