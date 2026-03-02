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

// Group results by exam type and then by exam name
$groupedResults = [];
$examTypes = [];

foreach ($allResults as $result) {
    $examType = $result['exam_type'] ?? 'General';
    $examName = $result['exam_name'];
    
    if (!isset($groupedResults[$examType])) {
        $groupedResults[$examType] = [];
        $examTypes[] = $examType;
    }
    
    if (!isset($groupedResults[$examType][$examName])) {
        $groupedResults[$examType][$examName] = [];
    }
    
    $groupedResults[$examType][$examName][] = $result;
}

// Calculate statistics for each exam type
$examTypeStats = [];
foreach ($groupedResults as $examType => $exams) {
    $totalMarks = 0;
    $totalMaxMarks = 0;
    $passedCount = 0;
    $totalResults = 0;
    $subjectScores = [];
    
    foreach ($exams as $examResults) {
        foreach ($examResults as $result) {
            $totalMarks += $result['marks_obtained'];
            $totalMaxMarks += $result['max_marks'];
            $totalResults++;
            
            if ($result['status'] === 'Pass') {
                $passedCount++;
            }
            
            // Track subject scores for this exam type
            $subject = $result['subject_name'];
            if (!isset($subjectScores[$subject])) {
                $subjectScores[$subject] = [
                    'total_marks' => 0,
                    'total_max_marks' => 0,
                    'count' => 0
                ];
            }
            $subjectScores[$subject]['total_marks'] += $result['marks_obtained'];
            $subjectScores[$subject]['total_max_marks'] += $result['max_marks'];
            $subjectScores[$subject]['count']++;
        }
    }
    
    // Find best subject
    $bestSubject = null;
    $bestPercentage = 0;
    foreach ($subjectScores as $subject => $scores) {
        $percentage = ($scores['total_marks'] / $scores['total_max_marks']) * 100;
        if ($percentage > $bestPercentage) {
            $bestPercentage = $percentage;
            $bestSubject = $subject;
        }
    }
    
    $examTypeStats[$examType] = [
        'total_subjects' => count($subjectScores),
        'total_exams' => count($exams),
        'average_percentage' => $totalMaxMarks > 0 ? round(($totalMarks / $totalMaxMarks) * 100, 1) : 0,
        'pass_rate' => $totalResults > 0 ? round(($passedCount / $totalResults) * 100, 1) : 0,
        'best_subject' => $bestSubject,
        'best_subject_percentage' => round($bestPercentage, 1),
        'total_results' => $totalResults
    ];
}

$title = "My Results";
include '../../src/views/student/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Results</h1>
                <p class="text-gray-600">View all your examination results organized by exam type</p>
            </div>
            <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <!-- Overall Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <div class="text-2xl font-bold text-blue-600"><?= $statistics['total_exams'] ?></div>
                <div class="text-sm text-gray-600">Total Exams</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <div class="text-2xl font-bold text-green-600"><?= $statistics['passed_exams'] ?></div>
                <div class="text-sm text-gray-600">Passed Exams</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <div class="text-2xl font-bold text-purple-600"><?= $statistics['overall_percentage'] ?>%</div>
                <div class="text-sm text-gray-600">Overall Percentage</div>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <div class="text-2xl font-bold text-orange-600"><?= $statistics['class_rank'] ?></div>
                <div class="text-sm text-gray-600">Class Rank</div>
            </div>
        </div>

        <?php if (!empty($allResults)): ?>
            <!-- Exam Type Navigation -->
            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Exam Types</h2>
                </div>
                <div class="card-body">
                    <div class="flex flex-wrap gap-2" id="examTypeTabs">
                        <button class="exam-type-tab btn bg-blue-100 text-blue-800 hover:bg-blue-200 active" data-exam-type="all">
                            <i class="fas fa-list mr-2"></i> All Results
                        </button>
                        <?php foreach ($examTypes as $examType): ?>
                            <button class="exam-type-tab btn bg-gray-100 text-gray-800 hover:bg-gray-200" data-exam-type="<?= htmlspecialchars($examType) ?>">
                                <i class="fas fa-file-alt mr-2"></i> <?= htmlspecialchars($examType) ?>
                                <span class="ml-2 px-2 py-1 text-xs bg-white rounded-full"><?= $examTypeStats[$examType]['total_exams'] ?? 0 ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- All Results Section -->
            <div class="exam-type-section" id="section-all">
                <!-- Consolidated All Results Table -->
                <div class="card mb-6">
                    <div class="card-header flex justify-between items-center">
                        <h2 class="text-lg font-semibold">All Examination Results</h2>
                        <div class="flex space-x-2">
                            <button onclick="printResults()" class="btn bg-blue-100 text-blue-800 hover:bg-blue-200 text-sm">
                                <i class="fas fa-print mr-1"></i> Print All
                            </button>
                            <button onclick="exportToCSV()" class="btn bg-green-100 text-green-800 hover:bg-green-200 text-sm">
                                <i class="fas fa-file-excel mr-1"></i> Export All CSV
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="overflow-x-auto">
                            <table class="table w-full" id="resultsTable">
                                <thead>
                                    <tr>
                                        <th>Exam Type</th>
                                        <th>Exam Date</th>
                                        <th>Exam Name</th>
                                        <th>Subject</th>
                                        <th>Marks Obtained</th>
                                        <th>Total Marks</th>
                                        <th>Percentage</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allResults as $result): ?>
                                    <tr>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-800">
                                                <?= htmlspecialchars($result['exam_type'] ?? 'General') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= date('M j, Y', strtotime($result['exam_date'])) ?>
                                            </div>
                                        </td>
                                        <td class="font-medium"><?= htmlspecialchars($result['exam_name']) ?></td>
                                        <td><?= htmlspecialchars($result['subject_name']) ?></td>
                                        <td>
                                            <span class="font-semibold"><?= $result['marks_obtained'] ?></span>
                                        </td>
                                        <td><?= $result['max_marks'] ?></td>
                                        <td>
                                            <span class="font-semibold <?= $result['percentage'] >= 50 ? 'text-green-600' : 'text-red-600' ?>">
                                                <?= $result['percentage'] ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full <?= $result['grade_color'] ?>">
                                                <?= $result['grade'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full <?= $result['status_color'] ?>">
                                                <?= $result['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Individual Exam Type Tables (All in one section) -->
                <?php foreach ($examTypes as $examType): 
                    $exams = $groupedResults[$examType];
                    $stats = $examTypeStats[$examType];
                ?>
                    <div class="card mb-6">
                        <div class="card-header flex justify-between items-center bg-gray-50">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-900">
                                    <i class="fas fa-folder mr-2"></i><?= htmlspecialchars($examType) ?> Results
                                </h2>
                                <p class="text-sm text-gray-600 mt-1">
                                    <?= $stats['total_exams'] ?> exams • <?= $stats['total_results'] ?> results • Average: <?= $stats['average_percentage'] ?>%
                                </p>
                            </div>
                            <div class="flex space-x-2">
                                <button onclick="printExamType('<?= htmlspecialchars($examType) ?>')" class="btn bg-blue-100 text-blue-800 hover:bg-blue-200 text-sm">
                                    <i class="fas fa-print mr-1"></i> Print
                                </button>
                                <button onclick="exportExamTypeToCSV('<?= htmlspecialchars($examType) ?>')" class="btn bg-green-100 text-green-800 hover:bg-green-200 text-sm">
                                    <i class="fas fa-file-excel mr-1"></i> Export CSV
                                </button>
                            </div>
                        </div>
                        
                        <?php foreach ($exams as $examName => $results): 
                            $examDate = $results[0]['exam_date'] ?? '';
                            $totalSubjects = count($results);
                            $passedSubjects = count(array_filter($results, fn($r) => $r['status'] === 'Pass'));
                            $examPercentage = array_sum(array_column($results, 'percentage')) / $totalSubjects;
                        ?>
                            <div class="border-b border-gray-200 last:border-b-0">
                                <div class="p-4 bg-blue-50">
                                    <h3 class="font-semibold text-gray-900">
                                        <?= htmlspecialchars($examName) ?>
                                        <span class="text-sm font-normal text-gray-600 ml-2">
                                            (<?= date('M j, Y', strtotime($examDate)) ?>)
                                        </span>
                                    </h3>
                                    <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-600">
                                        <span><i class="fas fa-book mr-1"></i> <?= $totalSubjects ?> Subjects</span>
                                        <span><i class="fas fa-check-circle mr-1 text-green-600"></i> <?= $passedSubjects ?> Passed</span>
                                        <span><i class="fas fa-chart-line mr-1 text-blue-600"></i> Average: <?= number_format($examPercentage, 1) ?>%</span>
                                    </div>
                                </div>
                                
                                <div class="p-4">
                                    <div class="overflow-x-auto">
                                        <table class="table w-full min-w-full">
                                            <thead>
                                                <tr>
                                                    <th class="w-8">#</th>
                                                    <th>Subject</th>
                                                    <th class="text-center">Marks Obtained</th>
                                                    <th class="text-center">Total Marks</th>
                                                    <th class="text-center">Percentage</th>
                                                    <th class="text-center">Grade</th>
                                                    <th class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($results as $index => $result): ?>
                                                <tr>
                                                    <td class="text-sm text-gray-500"><?= $index + 1 ?></td>
                                                    <td class="font-medium"><?= htmlspecialchars($result['subject_name']) ?></td>
                                                    <td class="text-center">
                                                        <span class="font-semibold"><?= $result['marks_obtained'] ?></span>
                                                    </td>
                                                    <td class="text-center"><?= $result['max_marks'] ?></td>
                                                    <td class="text-center">
                                                        <span class="font-semibold <?= $result['percentage'] >= 50 ? 'text-green-600' : 'text-red-600' ?>">
                                                            <?= $result['percentage'] ?>%
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="px-2 py-1 text-xs rounded-full <?= $result['grade_color'] ?>">
                                                            <?= $result['grade'] ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="px-2 py-1 text-xs rounded-full <?= $result['status_color'] ?>">
                                                            <?= $result['status'] ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Individual Exam Type Sections (Hidden by default) -->
            <?php foreach ($examTypes as $examType): 
                $exams = $groupedResults[$examType];
                $stats = $examTypeStats[$examType];
            ?>
                <div class="exam-type-section hidden" id="section-<?= htmlspecialchars($examType) ?>">
                    <!-- Exam Type Summary -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="bg-white rounded-lg shadow p-4 text-center">
                            <div class="text-2xl font-bold text-blue-600"><?= $stats['total_exams'] ?></div>
                            <div class="text-sm text-gray-600">Total Exams</div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-4 text-center">
                            <div class="text-2xl font-bold text-purple-600"><?= $stats['average_percentage'] ?>%</div>
                            <div class="text-sm text-gray-600">Average Percentage</div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-4 text-center">
                            <div class="text-2xl font-bold text-green-600"><?= $stats['pass_rate'] ?>%</div>
                            <div class="text-sm text-gray-600">Pass Rate</div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-4 text-center">
                            <div class="text-xl font-bold text-orange-600"><?= $stats['best_subject'] ?? 'N/A' ?></div>
                            <div class="text-sm text-gray-600">Best Subject</div>
                        </div>
                    </div>

                    <!-- Individual Exam Tables for this Exam Type -->
                    <?php foreach ($exams as $examName => $results): 
                        $examDate = $results[0]['exam_date'] ?? '';
                        $totalSubjects = count($results);
                        $passedSubjects = count(array_filter($results, fn($r) => $r['status'] === 'Pass'));
                        $examPercentage = array_sum(array_column($results, 'percentage')) / $totalSubjects;
                    ?>
                        <div class="card mb-6">
                            <div class="card-header flex justify-between items-center">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($examName) ?></h3>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Date: <?= date('M j, Y', strtotime($examDate)) ?> • 
                                        Subjects: <?= $totalSubjects ?> • 
                                        Passed: <?= $passedSubjects ?> • 
                                        Average: <?= number_format($examPercentage, 1) ?>%
                                    </p>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="printExam('<?= htmlspecialchars($examType) ?>', '<?= htmlspecialchars($examName) ?>')" class="btn bg-blue-100 text-blue-800 hover:bg-blue-200 text-sm">
                                        <i class="fas fa-print mr-1"></i> Print
                                    </button>
                                    <button onclick="exportExamToCSV('<?= htmlspecialchars($examType) ?>', '<?= htmlspecialchars($examName) ?>')" class="btn bg-green-100 text-green-800 hover:bg-green-200 text-sm">
                                        <i class="fas fa-file-excel mr-1"></i> Export CSV
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="overflow-x-auto">
                                    <table class="table w-full" id="table-<?= htmlspecialchars($examType) ?>-<?= htmlspecialchars($examName) ?>">
                                        <thead>
                                            <tr>
                                                <th class="w-8">#</th>
                                                <th>Subject</th>
                                                <th class="text-center">Marks Obtained</th>
                                                <th class="text-center">Total Marks</th>
                                                <th class="text-center">Percentage</th>
                                                <th class="text-center">Grade</th>
                                                <th class="text-center">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($results as $index => $result): ?>
                                            <tr>
                                                <td class="text-sm text-gray-500"><?= $index + 1 ?></td>
                                                <td class="font-medium"><?= htmlspecialchars($result['subject_name']) ?></td>
                                                <td class="text-center">
                                                    <span class="font-semibold"><?= $result['marks_obtained'] ?></span>
                                                </td>
                                                <td class="text-center"><?= $result['max_marks'] ?></td>
                                                <td class="text-center">
                                                    <span class="font-semibold <?= $result['percentage'] >= 50 ? 'text-green-600' : 'text-red-600' ?>">
                                                        <?= $result['percentage'] ?>%
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="px-2 py-1 text-xs rounded-full <?= $result['grade_color'] ?>">
                                                        <?= $result['grade'] ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="px-2 py-1 text-xs rounded-full <?= $result['status_color'] ?>">
                                                        <?= $result['status'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

        <?php else: ?>
            <!-- No Results Available -->
            <div class="card">
                <div class="card-body text-center py-12">
                    <i class="fas fa-clipboard-list text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">No Results Available</h3>
                    <p class="text-gray-600 mb-4">Your published results will appear here once they are available.</p>
                    <div class="text-sm text-gray-500 max-w-md mx-auto">
                        <p class="mb-2">Results become available after:</p>
                        <ul class="list-disc list-inside text-left inline-block">
                            <li>Teachers enter and approve marks</li>
                            <li>COE publishes the results</li>
                            <li>Exam completion and processing</li>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
// Tab functionality
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.exam-type-tab');
    const sections = document.querySelectorAll('.exam-type-section');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const examType = this.getAttribute('data-exam-type');
            
            // Update active tab
            tabs.forEach(t => t.classList.remove('active', 'bg-blue-100', 'text-blue-800'));
            tabs.forEach(t => t.classList.add('bg-gray-100', 'text-gray-800'));
            this.classList.add('active', 'bg-blue-100', 'text-blue-800');
            this.classList.remove('bg-gray-100', 'text-gray-800');
            
            // Show/hide sections
            sections.forEach(section => {
                if (section.id === 'section-' + examType) {
                    section.classList.remove('hidden');
                } else {
                    section.classList.add('hidden');
                }
            });
        });
    });
});

function printResults() {
    const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>All Results - Student Marks Management System</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f5f5f5; font-weight: bold; }
                .header { text-align: center; margin-bottom: 30px; }
                .exam-section { margin: 30px 0; padding: 15px; border: 1px solid #ddd; }
                .exam-header { background-color: #f0f0f0; padding: 10px; margin: -15px -15px 15px -15px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>All Examination Results</h1>
                <p>Generated on: ${new Date().toLocaleDateString()}</p>
                <p>Student: <?= htmlspecialchars($student['full_name']) ?> | Roll No: <?= htmlspecialchars($student['roll_number']) ?></p>
            </div>
            <?php foreach ($examTypes as $examType): ?>
                <?php foreach ($groupedResults[$examType] as $examName => $results): ?>
                    <div class="exam-section">
                        <div class="exam-header">
                            <h2><?= htmlspecialchars($examType) ?> - <?= htmlspecialchars($examName) ?></h2>
                            <p>Date: <?= date('M j, Y', strtotime($results[0]['exam_date'])) ?></p>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Subject</th>
                                    <th>Marks</th>
                                    <th>Total</th>
                                    <th>Percentage</th>
                                    <th>Grade</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $result): ?>
                                <tr>
                                    <td><?= htmlspecialchars($result['subject_name']) ?></td>
                                    <td><?= $result['marks_obtained'] ?></td>
                                    <td><?= $result['max_marks'] ?></td>
                                    <td><?= $result['percentage'] ?>%</td>
                                    <td><?= $result['grade'] ?></td>
                                    <td><?= $result['status'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.focus();
    
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

function printExamType(examType) {
    const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>${examType} Results - Student Marks Management System</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f5f5f5; font-weight: bold; }
                .header { text-align: center; margin-bottom: 30px; }
                .exam-section { margin: 30px 0; padding: 15px; border: 1px solid #ddd; }
                .exam-header { background-color: #f0f0f0; padding: 10px; margin: -15px -15px 15px -15px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>${examType} Results</h1>
                <p>Generated on: ${new Date().toLocaleDateString()}</p>
                <p>Student: <?= htmlspecialchars($student['full_name']) ?> | Roll No: <?= htmlspecialchars($student['roll_number']) ?></p>
            </div>
            <?php foreach ($groupedResults[$examType] as $examName => $results): ?>
                <div class="exam-section">
                    <div class="exam-header">
                        <h2><?= htmlspecialchars($examName) ?></h2>
                        <p>Date: <?= date('M j, Y', strtotime($results[0]['exam_date'])) ?></p>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Marks</th>
                                <th>Total</th>
                                <th>Percentage</th>
                                <th>Grade</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $result): ?>
                            <tr>
                                <td><?= htmlspecialchars($result['subject_name']) ?></td>
                                <td><?= $result['marks_obtained'] ?></td>
                                <td><?= $result['max_marks'] ?></td>
                                <td><?= $result['percentage'] ?>%</td>
                                <td><?= $result['grade'] ?></td>
                                <td><?= $result['status'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.focus();
    
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

function printExam(examType, examName) {
    const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>${examName} Results - Student Marks Management System</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f5f5f5; font-weight: bold; }
                .header { text-align: center; margin-bottom: 30px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>${examName} Results</h1>
                <p>Exam Type: ${examType}</p>
                <p>Generated on: ${new Date().toLocaleDateString()}</p>
                <p>Student: <?= htmlspecialchars($student['full_name']) ?> | Roll No: <?= htmlspecialchars($student['roll_number']) ?></p>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Marks Obtained</th>
                        <th>Total Marks</th>
                        <th>Percentage</th>
                        <th>Grade</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groupedResults[$examType][$examName] as $result): ?>
                    <tr>
                        <td><?= htmlspecialchars($result['subject_name']) ?></td>
                        <td><?= $result['marks_obtained'] ?></td>
                        <td><?= $result['max_marks'] ?></td>
                        <td><?= $result['percentage'] ?>%</td>
                        <td><?= $result['grade'] ?></td>
                        <td><?= $result['status'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.focus();
    
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 250);
}

// Export functions (similar structure to print functions)
function exportToCSV() {
    // Implementation for exporting all results to CSV
    alert('Exporting all results to CSV...');
}

function exportExamTypeToCSV(examType) {
    // Implementation for exporting specific exam type to CSV
    alert(`Exporting ${examType} results to CSV...`);
}

function exportExamToCSV(examType, examName) {
    // Implementation for exporting specific exam to CSV
    alert(`Exporting ${examName} (${examType}) results to CSV...`);
}

// Add hover effects
document.addEventListener('DOMContentLoaded', function() {
    const tables = document.querySelectorAll('table');
    tables.forEach(table => {
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.backgroundColor = '#f8f9fa';
            });
            row.addEventListener('mouseleave', function() {
                this.style.backgroundColor = '';
            });
        });
    });
});
</script>

<style>
.card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    margin-bottom: 1rem;
}

.card-header {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #e5e7eb;
}

.card-body {
    padding: 1.5rem;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th {
    background-color: #f9fafb;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.table td {
    padding: 0.75rem;
    border-bottom: 1px solid #e5e7eb;
}

.table tbody tr:hover {
    background-color: #f9fafb;
}

.btn {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s;
    border: none;
    cursor: pointer;
}

.btn:hover {
    transform: translateY(-1px);
}

.hidden {
    display: none;
}

.exam-type-tab.active {
    background-color: #3b82f6 !important;
    color: white !important;
}

/* Color classes */
.bg-green-100 { background-color: #dcfce7; }
.text-green-800 { color: #166534; }
.bg-red-100 { background-color: #fee2e2; }
.text-red-800 { color: #991b1b; }
.bg-blue-100 { background-color: #dbeafe; }
.text-blue-800 { color: #1e40af; }
.bg-purple-100 { background-color: #e9d5ff; }
.text-purple-800 { color: #6b21a8; }
.bg-gray-100 { background-color: #f3f4f6; }
.text-gray-800 { color: #374151; }

@media (max-width: 768px) {
    .table {
        font-size: 0.875rem;
    }
    
    .card-body {
        padding: 1rem;
    }
    
    .grid-cols-4 {
        grid-template-columns: repeat(2, 1fr);
    }
    
    #examTypeTabs {
        flex-direction: column;
    }
    
    .exam-type-tab {
        justify-content: center;
    }
}
</style>

<?php include '../../src/views/student/footer.php'; ?>