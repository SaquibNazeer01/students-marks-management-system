<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/StudentService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('student');

$db = (new Database())->getConnection();
$studentService = new StudentService($db);

// Get student data
$userId = $_SESSION['user_id'];
$student = $studentService->getStudentByUserId($userId);

if (!$student) {
    header('Location: login.php');
    exit();
}

$studentId = $student['id'];
$allResults = $studentService->getAllResults($studentId);
$statistics = $studentService->getStudentStatistics($studentId);

$title = "Performance Analytics";
include '../../src/views/student/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Performance Analytics</h1>
                <p class="text-gray-600">Detailed analysis of your academic performance</p>
            </div>
            <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <!-- Overall Performance -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Overall Performance</h2>
                </div>
                <div class="card-body text-center">
                    <div class="text-4xl font-bold text-blue-600 mb-2"><?= $statistics['overall_percentage'] ?>%</div>
                    <div class="text-gray-600">Average Score</div>
                    <div class="mt-4 text-sm text-gray-500">
                        Class Rank: <span class="font-semibold"><?= $statistics['class_rank'] ?></span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Exam Statistics</h2>
                </div>
                <div class="card-body">
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total Exams:</span>
                            <span class="font-semibold"><?= $statistics['total_exams'] ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Exams Passed:</span>
                            <span class="font-semibold text-green-600"><?= $statistics['passed_exams'] ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Pass Rate:</span>
                            <span class="font-semibold">
                                <?= $statistics['total_exams'] > 0 ? 
                                    number_format(($statistics['passed_exams'] / $statistics['total_exams']) * 100, 1) : 0 ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Subject Breakdown</h2>
                </div>
                <div class="card-body">
                    <div class="space-y-2">
                        <?php
                        $subjectAverages = [];
                        foreach ($allResults as $result) {
                            $subject = $result['subject_name'];
                            if (!isset($subjectAverages[$subject])) {
                                $subjectAverages[$subject] = [];
                            }
                            $subjectAverages[$subject][] = $result['percentage'];
                        }
                        
                        foreach ($subjectAverages as $subject => $scores):
                            $average = array_sum($scores) / count($scores);
                        ?>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600"><?= $subject ?></span>
                            <span class="text-sm font-semibold <?= $average >= 70 ? 'text-green-600' : ($average >= 50 ? 'text-yellow-600' : 'text-red-600') ?>">
                                <?= number_format($average, 1) ?>%
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Chart -->
        <div class="card mb-6">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Performance Trend</h2>
            </div>
            <div class="card-body">
                <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                    <div class="text-center">
                        <i class="fas fa-chart-line text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Performance charts coming soon</p>
                        <p class="text-sm text-gray-400 mt-2">Visual analytics of your progress over time</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Subject Performance -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Subject-wise Performance</h2>
            </div>
            <div class="card-body">
                <?php if (!empty($allResults)): ?>
                    <div class="overflow-x-auto">
                        <table class="table w-full">
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Latest Exam</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th>Grade</th>
                                    <th>Trend</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $latestResults = [];
                                foreach ($allResults as $result) {
                                    $subject = $result['subject_name'];
                                    if (!isset($latestResults[$subject]) || 
                                        strtotime($result['exam_date']) > strtotime($latestResults[$subject]['exam_date'])) {
                                        $latestResults[$subject] = $result;
                                    }
                                }
                                
                                foreach ($latestResults as $result):
                                ?>
                                <tr>
                                    <td class="font-medium"><?= htmlspecialchars($result['subject_name']) ?></td>
                                    <td class="text-sm text-gray-600"><?= htmlspecialchars($result['exam_name']) ?></td>
                                    <td>
                                        <span class="font-semibold"><?= $result['marks_obtained'] ?>/<?= $result['max_marks'] ?></span>
                                    </td>
                                    <td>
                                        <span class="font-semibold <?= $result['percentage'] >= 70 ? 'text-green-600' : ($result['percentage'] >= 50 ? 'text-yellow-600' : 'text-red-600') ?>">
                                            <?= $result['percentage'] ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <span class="px-2 py-1 text-xs rounded-full <?= $result['grade_color'] ?>">
                                            <?= $result['grade'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">
                                            <i class="fas fa-minus mr-1"></i> Stable
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-chart-bar text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No performance data available</p>
                        <p class="text-sm text-gray-400 mt-2">Complete some exams to see detailed analytics</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include '../../src/views/student/footer.php'; ?>