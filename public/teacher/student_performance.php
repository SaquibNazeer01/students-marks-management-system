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
$classId = $_GET['class_id'] ?? null;
$studentId = $_GET['student_id'] ?? null;
$subjectId = $_GET['subject_id'] ?? null;
$period = $_GET['period'] ?? 'current';
$view = $_GET['view'] ?? 'overview';

// Get teacher's classes and subjects
$teacherClasses = $teacherService->getTeacherClasses($teacherId);
$teacherSubjects = $teacherService->getTeacherSubjects($teacherId);

$performanceData = [];
$studentDetails = null;
$classDetails = null;
$subjectDetails = null;
$comparisonData = [];
$predictiveData = [];

if ($studentId) {
    // Individual student performance
    $performanceData = $performanceService->getStudentPerformance($studentId, $subjectId);
    $studentDetails = $performanceService->getStudentDetails($studentId);
    $comparisonData = $performanceService->getPerformanceComparison($studentId, 'class');
    $predictiveData = $performanceService->getPredictiveAnalytics($studentId);
} elseif ($classId) {
    // Class performance
    $performanceData = $performanceService->getClassPerformance($classId, $subjectId);
    $classDetails = $classService->getClassWithDetails($classId);
} else {
    // Overall performance summary
    $performanceData = $performanceService->getTeacherPerformanceSummary($teacherId);
}

$title = "Student Performance Analytics";
include '../../src/views/teacher/header.php';
?>

<main class="p-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header Section -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    <?= $studentId ? 'Student Performance Analytics' : ($classId ? 'Class Performance Dashboard' : 'Teaching Performance Analytics') ?>
                </h1>
                <p class="text-gray-600 mt-1">
                    <?= $studentId ? 'Comprehensive performance analysis and insights' : ($classId ? 'Class-wide performance metrics and analytics' : 'Overall teaching performance and trends') ?>
                </p>
            </div>
            <div class="flex space-x-2">
                <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                </a>
                <a href="my_classes.php" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-users mr-2"></i> My Classes
                </a>
            </div>
        </div>

        <!-- Advanced Filters -->
        <div class="card mb-6">
            <div class="card-body">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>
                        <select name="class_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" onchange="this.form.submit()">
                            <option value="">All Classes</option>
                            <?php foreach ($teacherClasses as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $classId == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['name']) ?> (<?= $class['student_count'] ?> students)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($classId): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Subject</label>
                        <select name="subject_id" class="w-full px-3 py-2 border border-gray-300 rounded-md" onchange="this.form.submit()">
                            <option value="">All Subjects</option>
                            <?php 
                            $classSubjects = array_filter($teacherSubjects, function($subject) use ($classId) {
                                return $subject['class_id'] == $classId;
                            });
                            foreach ($classSubjects as $subject): ?>
                                <option value="<?= $subject['id'] ?>" <?= $subjectId == $subject['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Time Period</label>
                        <select name="period" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="current" <?= $period == 'current' ? 'selected' : '' ?>>Current Term</option>
                            <option value="last" <?= $period == 'last' ? 'selected' : '' ?>>Last Term</option>
                            <option value="year" <?= $period == 'year' ? 'selected' : '' ?>>This Year</option>
                            <option value="all" <?= $period == 'all' ? 'selected' : '' ?>>All Time</option>
                        </select>
                    </div>

                    <?php if ($studentId): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">View Type</label>
                        <select name="view" class="w-full px-3 py-2 border border-gray-300 rounded-md" onchange="this.form.submit()">
                            <option value="overview" <?= $view == 'overview' ? 'selected' : '' ?>>Overview</option>
                            <option value="analytics" <?= $view == 'analytics' ? 'selected' : '' ?>>Advanced Analytics</option>
                            <option value="comparison" <?= $view == 'comparison' ? 'selected' : '' ?>>Comparison</option>
                            <option value="predictions" <?= $view == 'predictions' ? 'selected' : '' ?>>Predictions</option>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="flex items-end">
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fas fa-filter mr-2"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($studentId && $studentDetails): ?>
            
            <?php if ($view == 'overview'): ?>
                <!-- Individual Student Performance Overview -->
                <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Student Profile Card -->
                    <div class="card">
                        <div class="card-body text-center">
                            <div class="w-20 h-20 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4 text-white text-2xl font-bold">
                                <?= strtoupper(substr($studentDetails['full_name'], 0, 1)) ?>
                            </div>
                            <h3 class="font-semibold text-lg"><?= htmlspecialchars($studentDetails['full_name']) ?></h3>
                            <p class="text-gray-600">Roll No: <?= htmlspecialchars($studentDetails['roll_number']) ?></p>
                            <p class="text-gray-600">Class: <?= htmlspecialchars($studentDetails['class_name']) ?></p>
                            
                            <!-- Overall Performance Score -->
                            <div class="mt-4 p-4 bg-gradient-to-r from-green-500 to-emerald-600 rounded-lg text-white">
                                <p class="text-3xl font-bold"><?= $performanceData['overall_percentage'] ?? 0 ?>%</p>
                                <p class="text-sm">Overall Performance</p>
                                <div class="w-full bg-white bg-opacity-30 rounded-full h-2 mt-2">
                                    <div class="bg-white h-2 rounded-full" style="width: <?= $performanceData['overall_percentage'] ?? 0 ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Metrics -->
                    <div class="card lg:col-span-3">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Performance Metrics</h2>
                        </div>
                        <div class="card-body">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                                <div class="text-center p-4 bg-blue-50 rounded-lg border border-blue-200">
                                    <div class="text-2xl font-bold text-blue-600"><?= $performanceData['total_exams'] ?? 0 ?></div>
                                    <div class="text-sm text-blue-600">Exams Taken</div>
                                </div>
                                <div class="text-center p-4 bg-green-50 rounded-lg border border-green-200">
                                    <div class="text-2xl font-bold text-green-600"><?= $performanceData['average_marks'] ?? 0 ?></div>
                                    <div class="text-sm text-green-600">Avg Marks</div>
                                </div>
                                <div class="text-center p-4 bg-purple-50 rounded-lg border border-purple-200">
                                    <div class="text-2xl font-bold text-purple-600"><?= $performanceData['rank'] ?? 'N/A' ?></div>
                                    <div class="text-sm text-purple-600">Class Rank</div>
                                </div>
                                <div class="text-center p-4 bg-orange-50 rounded-lg border border-orange-200">
                                    <div class="text-2xl font-bold text-orange-600"><?= $performanceData['attendance'] ?? 0 ?>%</div>
                                    <div class="text-sm text-orange-600">Attendance</div>
                                </div>
                            </div>

                            <!-- Quick Insights -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <?php if (!empty($performanceData['strengths'])): ?>
                                <div class="p-3 bg-green-50 rounded-lg border border-green-200">
                                    <h4 class="font-semibold text-green-800 mb-2">
                                        <i class="fas fa-star mr-2"></i>Strengths
                                    </h4>
                                    <?php foreach (array_slice($performanceData['strengths'], 0, 2) as $strength): ?>
                                        <div class="text-sm text-green-700"><?= $strength['subject'] ?> (<?= $strength['grade'] ?>)</div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($performanceData['weak_areas'])): ?>
                                <div class="p-3 bg-red-50 rounded-lg border border-red-200">
                                    <h4 class="font-semibold text-red-800 mb-2">
                                        <i class="fas fa-exclamation-triangle mr-2"></i>Needs Improvement
                                    </h4>
                                    <?php foreach (array_slice($performanceData['weak_areas'], 0, 2) as $weak): ?>
                                        <div class="text-sm text-red-700"><?= $weak['subject'] ?> (<?= $weak['grade'] ?>)</div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Charts Section -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Subject Performance Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Subject-wise Performance</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="subjectPerformanceChart" height="250"></canvas>
                        </div>
                    </div>

                    <!-- Performance Trend Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Performance Trend</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="performanceTrendChart" height="250"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Detailed Subject Performance -->
                <div class="card mb-6">
                    <div class="card-header flex justify-between items-center">
                        <h2 class="text-lg font-semibold">Detailed Subject Analysis</h2>
                        <span class="text-sm text-gray-500"><?= count($performanceData['subjects'] ?? []) ?> subjects</span>
                    </div>
                    <div class="card-body">
                        <div class="overflow-x-auto">
                            <table class="table w-full">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Exams</th>
                                        <th>Average</th>
                                        <th>Best</th>
                                        <th>Grade</th>
                                        <th>Trend</th>
                                        <th>Consistency</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($performanceData['subjects'] ?? []) as $subject): ?>
                                    <tr>
                                        <td class="font-medium"><?= htmlspecialchars($subject['subject_name']) ?></td>
                                        <td><?= $subject['exam_count'] ?></td>
                                        <td>
                                            <div class="flex items-center">
                                                <span class="font-semibold mr-2"><?= round($subject['average_marks'], 1) ?></span>
                                                <span class="text-xs text-gray-500">/<?= round($subject['max_marks'], 1) ?></span>
                                            </div>
                                            <div class="w-16 bg-gray-200 rounded-full h-1.5">
                                                <div class="bg-blue-600 h-1.5 rounded-full" style="width: <?= $subject['percentage'] ?>%"></div>
                                            </div>
                                        </td>
                                        <td class="font-semibold text-green-600"><?= $subject['best_score'] ?></td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full <?= $subject['grade_color'] ?>">
                                                <?= $subject['grade'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-<?= $subject['trend_color'] ?>">
                                                <i class="fas fa-arrow-<?= $subject['trend_icon'] ?>"></i>
                                                <?= ucfirst($subject['trend']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $consistencyColor = [
                                                'high' => 'text-green-600 bg-green-100',
                                                'medium' => 'text-yellow-600 bg-yellow-100',
                                                'low' => 'text-red-600 bg-red-100',
                                                'unknown' => 'text-gray-600 bg-gray-100'
                                            ][$subject['consistency'] ?? 'unknown'];
                                            ?>
                                            <span class="px-2 py-1 text-xs rounded-full <?= $consistencyColor ?>">
                                                <?= ucfirst($subject['consistency'] ?? 'unknown') ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($view == 'analytics'): ?>
                <!-- Advanced Analytics View -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Performance Distribution -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Performance Distribution</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="performanceDistributionChart" height="300"></canvas>
                        </div>
                    </div>

                    <!-- Attendance vs Performance -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="text-lg font-semibold">Attendance vs Performance</h2>
                        </div>
                        <div class="card-body">
                            <canvas id="attendancePerformanceChart" height="300"></canvas>
                        </div>
                    </div>
                </div>

            <?php elseif ($view == 'comparison'): ?>
                <!-- Comparison View -->
                <div class="card mb-6">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Class Comparison</h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($comparisonData)): ?>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="text-center p-6 bg-blue-50 rounded-lg">
                                <div class="text-3xl font-bold text-blue-600"><?= $comparisonData['student_rank'] ?></div>
                                <div class="text-blue-600">Class Rank</div>
                                <div class="text-sm text-gray-600 mt-2">Out of <?= $comparisonData['total_students'] ?> students</div>
                            </div>
                            <div class="text-center p-6 bg-green-50 rounded-lg">
                                <div class="text-3xl font-bold text-green-600"><?= round($performanceData['overall_percentage'], 1) ?>%</div>
                                <div class="text-green-600">Your Score</div>
                                <div class="text-sm text-gray-600 mt-2">Class Avg: <?= round($comparisonData['class_average'], 1) ?>%</div>
                            </div>
                            <div class="text-center p-6 bg-purple-50 rounded-lg">
                                <div class="text-3xl font-bold text-purple-600">
                                    <?= round($performanceData['overall_percentage'] - $comparisonData['class_average'], 1) ?>%
                                </div>
                                <div class="text-purple-600">Vs Class Average</div>
                                <div class="text-sm text-gray-600 mt-2">
                                    <?= $performanceData['overall_percentage'] > $comparisonData['class_average'] ? 'Above Average' : 'Below Average' ?>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-chart-bar text-4xl mb-4"></i>
                            <p>Insufficient data for comparison</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($view == 'predictions'): ?>
                <!-- Predictive Analytics View -->
                <div class="card mb-6">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Performance Predictions</h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($predictiveData['subject_predictions'])): ?>
                        <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                            <h3 class="font-semibold text-blue-800 mb-2">Overall Prediction</h3>
                            <div class="text-2xl font-bold text-blue-600"><?= round($predictiveData['overall_prediction'], 1) ?>%</div>
                            <div class="text-sm text-blue-600">
                                Confidence: <?= ucfirst($predictiveData['confidence_level']) ?>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="table w-full">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Current</th>
                                        <th>Predicted</th>
                                        <th>Volatility</th>
                                        <th>Confidence</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($predictiveData['subject_predictions'] as $prediction): ?>
                                    <tr>
                                        <td class="font-medium"><?= htmlspecialchars($prediction['subject_name']) ?></td>
                                        <td><?= round($prediction['current_percentage'], 1) ?>%</td>
                                        <td class="font-semibold text-green-600"><?= round($prediction['predicted_score'], 1) ?>%</td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full <?= $prediction['volatility'] < 15 ? 'bg-green-100 text-green-800' : ($prediction['volatility'] < 25 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>">
                                                <?= round($prediction['volatility'], 1) ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $confidence = $prediction['volatility'] < 15 ? 'High' : ($prediction['volatility'] < 25 ? 'Medium' : 'Low');
                                            $color = $prediction['volatility'] < 15 ? 'text-green-600' : ($prediction['volatility'] < 25 ? 'text-yellow-600' : 'text-red-600');
                                            ?>
                                            <span class="<?= $color ?>">
                                                <i class="fas fa-<?= $confidence == 'High' ? 'check-circle' : ($confidence == 'Medium' ? 'exclamation-circle' : 'times-circle') ?> mr-1"></i>
                                                <?= $confidence ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-chart-line text-4xl mb-4"></i>
                            <p>Insufficient data for predictions</p>
                            <p class="text-sm">Need at least 2 exams per subject</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($classId && $classDetails): ?>
            <!-- Class Performance View -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Class Summary -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Class Summary</h2>
                    </div>
                    <div class="card-body">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600">Class Name</label>
                                <p class="font-semibold text-lg"><?= htmlspecialchars($classDetails['name']) ?></p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="text-center p-3 bg-blue-50 rounded-lg">
                                    <p class="text-xl font-bold text-blue-600"><?= $classDetails['student_count'] ?? 0 ?></p>
                                    <p class="text-sm text-blue-600">Students</p>
                                </div>
                                <div class="text-center p-3 bg-green-50 rounded-lg">
                                    <p class="text-xl font-bold text-green-600"><?= $performanceData['pass_percentage'] ?? 0 ?>%</p>
                                    <p class="text-sm text-green-600">Pass Rate</p>
                                </div>
                            </div>
                            <div class="text-center p-3 bg-gradient-to-r from-purple-500 to-pink-600 rounded-lg text-white">
                                <p class="text-2xl font-bold"><?= $performanceData['average_percentage'] ?? 0 ?>%</p>
                                <p class="text-sm">Class Average</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Metrics -->
                <div class="card lg:col-span-2">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Performance Metrics</h2>
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                            <div class="text-center p-4 bg-green-50 rounded-lg">
                                <div class="text-2xl font-bold text-green-600"><?= $performanceData['passed_count'] ?? 0 ?></div>
                                <div class="text-sm text-green-600">Passed</div>
                            </div>
                            <div class="text-center p-4 bg-red-50 rounded-lg">
                                <div class="text-2xl font-bold text-red-600"><?= $performanceData['failed_count'] ?? 0 ?></div>
                                <div class="text-sm text-red-600">Failed</div>
                            </div>
                            <div class="text-center p-4 bg-yellow-50 rounded-lg">
                                <div class="text-2xl font-bold text-yellow-600"><?= $performanceData['highest_marks'] ?? 0 ?></div>
                                <div class="text-sm text-yellow-600">Highest</div>
                            </div>
                            <div class="text-center p-4 bg-blue-50 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600"><?= $performanceData['lowest_marks'] ?? 0 ?></div>
                                <div class="text-sm text-blue-600">Lowest</div>
                            </div>
                        </div>
                        
                        <!-- Grade Distribution Chart -->
                        <canvas id="classGradeDistributionChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Subject Performance and Top Performers -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Subject Performance -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Subject Performance</h2>
                    </div>
                    <div class="card-body">
                        <canvas id="classSubjectPerformanceChart" height="300"></canvas>
                    </div>
                </div>

                <!-- Top Performers -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Top Performers</h2>
                    </div>
                    <div class="card-body">
                        <div class="space-y-3">
                            <?php foreach (($performanceData['top_performers'] ?? []) as $index => $student): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-gradient-to-r from-yellow-400 to-yellow-600 rounded-full flex items-center justify-center text-white text-xs font-bold mr-3">
                                        <?= $index + 1 ?>
                                    </div>
                                    <div>
                                        <h3 class="font-medium"><?= htmlspecialchars($student['full_name']) ?></h3>
                                        <p class="text-sm text-gray-600">Roll: <?= htmlspecialchars($student['roll_number']) ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-lg font-bold text-green-600"><?= round($student['percentage'], 1) ?>%</p>
                                    <p class="text-xs text-gray-600">Best: <?= htmlspecialchars($student['best_subject']) ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Teacher Performance Summary -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Teaching Overview -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Teaching Overview</h2>
                    </div>
                    <div class="card-body">
                        <div class="space-y-4">
                            <div class="stat-item-large">
                                <div class="stat-icon-large bg-blue-100 text-blue-600">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <p class="stat-number-large"><?= $performanceData['total_students'] ?? 0 ?></p>
                                    <p class="stat-label-large">Total Students</p>
                                </div>
                            </div>
                            <div class="stat-item-large">
                                <div class="stat-icon-large bg-green-100 text-green-600">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div>
                                    <p class="stat-number-large"><?= $performanceData['total_subjects'] ?? 0 ?></p>
                                    <p class="stat-label-large">Subjects</p>
                                </div>
                            </div>
                            <div class="stat-item-large">
                                <div class="stat-icon-large bg-purple-100 text-purple-600">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div>
                                    <p class="stat-number-large"><?= $performanceData['average_performance'] ?? 0 ?>%</p>
                                    <p class="stat-label-large">Avg Performance</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Trends -->
                <div class="card lg:col-span-2">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Performance Trends</h2>
                    </div>
                    <div class="card-body">
                        <canvas id="teacherMonthlyTrendChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Class-wise Performance -->
            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Class-wise Performance</h2>
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach (($performanceData['class_performance'] ?? []) as $class): ?>
                        <div class="p-4 bg-gray-50 rounded-lg border">
                            <div class="flex justify-between items-start mb-3">
                                <h3 class="font-semibold"><?= htmlspecialchars($class['name']) ?></h3>
                                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">
                                    <?= $class['student_count'] ?> students
                                </span>
                            </div>
                            <div class="space-y-2">
                                <div class="flex justify-between text-sm">
                                    <span>Average:</span>
                                    <span class="font-semibold text-green-600"><?= round($class['average_percentage'], 1) ?>%</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span>Pass Rate:</span>
                                    <span class="font-semibold text-blue-600"><?= round($class['pass_rate'], 1) ?>%</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span>Exams:</span>
                                    <span class="font-semibold text-gray-600"><?= $class['exams_conducted'] ?></span>
                                </div>
                            </div>
                            <a href="student_performance.php?class_id=<?= $class['id'] ?>" class="mt-3 btn btn-primary btn-sm w-full text-center">
                                View Details
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Professional Reporting Section -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Professional Reports</h2>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <button class="report-option" onclick="generateReport('comprehensive')">
                        <i class="fas fa-file-alt text-blue-500"></i>
                        <span>Comprehensive Report</span>
                        <small>Detailed analysis with charts</small>
                    </button>
                    <button class="report-option" onclick="generateReport('performance')">
                        <i class="fas fa-chart-line text-green-500"></i>
                        <span>Performance Analysis</span>
                        <small>Trends and predictions</small>
                    </button>
                    <button class="report-option" onclick="generateReport('comparative')">
                        <i class="fas fa-balance-scale text-purple-500"></i>
                        <span>Comparative Report</span>
                        <small>Benchmarking analysis</small>
                    </button>
                    <button class="report-option" onclick="generateReport('executive')">
                        <i class="fas fa-briefcase text-orange-500"></i>
                        <span>Executive Summary</span>
                        <small>Key insights overview</small>
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
.stat-item-large {
    display: flex;
    align-items: center;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 8px;
}

.stat-icon-large {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-size: 1.5rem;
}

.stat-number-large {
    font-size: 1.5rem;
    font-weight: 700;
    color: #374151;
}

.stat-label-large {
    font-size: 0.875rem;
    color: #6b7280;
}

.report-option {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    border: 2px dashed #e5e7eb;
    border-radius: 8px;
    background: white;
    transition: all 0.3s ease;
    cursor: pointer;
    text-align: center;
}

.report-option:hover {
    border-color: #6366f1;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.report-option i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.report-option span {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.report-option small {
    color: #6b7280;
    font-size: 0.75rem;
}

.grade-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
    font-weight: 600;
}
</style>

<script>
// Initialize all charts
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($studentId && $view == 'overview'): ?>
    initializeStudentCharts();
    <?php elseif ($classId): ?>
    initializeClassCharts();
    <?php elseif (!$studentId && !$classId): ?>
    initializeTeacherCharts();
    <?php endif; ?>
});

function initializeStudentCharts() {
    // Subject Performance Chart
    const subjectCtx = document.getElementById('subjectPerformanceChart').getContext('2d');
    const subjectChart = new Chart(subjectCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($performanceData['subjects'] ?? [], 'subject_name')) ?>,
            datasets: [{
                label: 'Average Percentage',
                data: <?= json_encode(array_column($performanceData['subjects'] ?? [], 'percentage')) ?>,
                backgroundColor: '#6366f1',
                borderColor: '#4f46e5',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Average: ${context.raw.toFixed(1)}%`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Percentage (%)'
                    }
                }
            }
        }
    });

    // Performance Trend Chart
    const trendData = <?= json_encode($performanceData['performance_trend'] ?? []) ?>;
    if (trendData.length > 0) {
        const trendCtx = document.getElementById('performanceTrendChart').getContext('2d');
        const trendChart = new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: trendData.map(item => item.exam_date),
                datasets: [{
                    label: 'Performance Trend',
                    data: trendData.map(item => item.percentage),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Percentage (%)'
                        }
                    }
                }
            }
        });
    }
}

function initializeClassCharts() {
    // Grade Distribution Chart
    const gradeCtx = document.getElementById('classGradeDistributionChart').getContext('2d');
    const gradeChart = new Chart(gradeCtx, {
        type: 'doughnut',
        data: {
            labels: ['A+', 'A', 'B+', 'B', 'C+', 'C', 'D', 'F'],
            datasets: [{
                data: [
                    <?= $performanceData['grade_a_plus'] ?? 0 ?>,
                    <?= $performanceData['grade_a'] ?? 0 ?>,
                    <?= $performanceData['grade_b_plus'] ?? 0 ?>,
                    <?= $performanceData['grade_b'] ?? 0 ?>,
                    <?= $performanceData['grade_c_plus'] ?? 0 ?>,
                    <?= $performanceData['grade_c'] ?? 0 ?>,
                    <?= $performanceData['grade_d'] ?? 0 ?>,
                    <?= $performanceData['grade_f'] ?? 0 ?>
                ],
                backgroundColor: [
                    '#059669', '#10b981', '#34d399', '#6ee7b7',
                    '#fbbf24', '#f59e0b', '#ef4444', '#dc2626'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Subject Performance Chart
    const subjectData = <?= json_encode($performanceData['subject_performance'] ?? []) ?>;
    if (subjectData.length > 0) {
        const subjectCtx = document.getElementById('classSubjectPerformanceChart').getContext('2d');
        const subjectChart = new Chart(subjectCtx, {
            type: 'bar',
            data: {
                labels: subjectData.map(item => item.subject_name),
                datasets: [{
                    label: 'Average Percentage',
                    data: subjectData.map(item => item.average_percentage),
                    backgroundColor: '#3b82f6'
                }, {
                    label: 'Pass Rate',
                    data: subjectData.map(item => item.pass_rate),
                    backgroundColor: '#10b981'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }
}

function initializeTeacherCharts() {
    // Monthly Trend Chart
    const monthlyData = <?= json_encode($performanceData['monthly_trend'] ?? []) ?>;
    if (monthlyData.length > 0) {
        const trendCtx = document.getElementById('teacherMonthlyTrendChart').getContext('2d');
        const trendChart = new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: monthlyData.map(item => item.month),
                datasets: [{
                    label: 'Monthly Average Performance',
                    data: monthlyData.map(item => item.monthly_average),
                    borderColor: '#8b5cf6',
                    backgroundColor: 'rgba(139, 92, 246, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    }
}

function generateReport(type) {
    const classId = '<?= $classId ?>';
    const studentId = '<?= $studentId ?>';
    const subjectId = '<?= $subjectId ?>';
    
    let url = `../../api/teacher/performance/export.php?format=pdf&report_type=${type}`;
    
    if (classId) url += `&class_id=${classId}`;
    if (studentId) url += `&student_id=${studentId}`;
    if (subjectId) url += `&subject_id=${subjectId}`;
    
    window.open(url, '_blank');
}

// Print functionality
function printReport() {
    window.print();
}
</script>

<?php include '../../src/views/teacher/footer.php'; ?>