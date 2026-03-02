<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/ClassService.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/PerformanceService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$classService = new ClassService($db);
$examService = new ExamService($db);
$performanceService = new PerformanceService($db);

$teacherId = $_SESSION['user_id'];
$examId = $_GET['exam_id'] ?? null;
$classId = $_GET['class_id'] ?? null;
$subjectId = $_GET['subject_id'] ?? null;

// Get teacher's classes and exams
$teacherClasses = $teacherService->getTeacherClasses($teacherId);
$completedExams = $teacherService->getCompletedExams($teacherId);

$performanceData = [];
$studentMarks = [];
$examDetails = null;
$classDetails = null;
$availableSubjects = [];

if ($examId && $classId) {
    $examDetails = $examService->getExamById($examId);
    $classDetails = $classService->getClassWithDetails($classId);
    
    // Get available subjects for this exam and class
    $availableSubjects = $teacherService->getTeacherSubjectsForExam($teacherId, $examId, $classId);
    
    if ($subjectId) {
        $performanceData = $performanceService->getExamPerformance($examId, $classId, $subjectId);
        $studentMarks = $performanceService->getExamStudentMarks($examId, $classId, $subjectId);
    } else {
        // If no subject selected, show performance for all subjects
        $performanceData = $performanceService->getExamPerformance($examId, $classId);
        $studentMarks = $performanceService->getExamStudentMarks($examId, $classId);
    }
}

$title = "Exam Performance Analysis";
include_once '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Exam Performance Analysis</h1>
            <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <!-- Selection Form -->
        <div class="card mb-6">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Select Exam, Class and Subject</h2>
            </div>
            <div class="card-body">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>
                        <select name="class_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Choose a class</option>
                            <?php foreach ($teacherClasses as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $classId == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Exam</label>
                        <select name="exam_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Choose an exam</option>
                            <?php foreach ($completedExams as $exam): ?>
                                <option value="<?= $exam['id'] ?>" <?= $examId == $exam['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($exam['name']) ?> - <?= date('M j, Y', strtotime($exam['exam_date'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Subject</label>
                        <select name="subject_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">All Subjects</option>
                            <?php foreach ($availableSubjects as $subject): ?>
                                <option value="<?= $subject['id'] ?>" <?= $subjectId == $subject['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fas fa-chart-bar mr-2"></i> Analyze Performance
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($examId && $classId && $examDetails && $classDetails): ?>
            <!-- Exam Information -->
            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">
                        Exam Overview - <?= htmlspecialchars($examDetails['name']) ?>
                        <?php if ($subjectId && !empty($availableSubjects)): 
                            $selectedSubject = array_filter($availableSubjects, function($subj) use ($subjectId) {
                                return $subj['id'] == $subjectId;
                            });
                            $selectedSubject = reset($selectedSubject);
                        ?>
                            - <?= htmlspecialchars($selectedSubject['name'] ?? 'Selected Subject') ?>
                        <?php endif; ?>
                    </h2>
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="text-center p-4 bg-blue-50 rounded-lg">
                            <div class="text-2xl font-bold text-blue-600"><?= $performanceData['total_students'] ?? 0 ?></div>
                            <div class="text-sm text-blue-600">Total Students</div>
                        </div>
                        <div class="text-center p-4 bg-green-50 rounded-lg">
                            <div class="text-2xl font-bold text-green-600"><?= $performanceData['students_marked'] ?? 0 ?></div>
                            <div class="text-sm text-green-600">Students Marked</div>
                        </div>
                        <div class="text-center p-4 bg-purple-50 rounded-lg">
                            <div class="text-2xl font-bold text-purple-600">
                                <?= number_format($performanceData['average_marks'] ?? 0, 1) ?>
                            </div>
                            <div class="text-sm text-purple-600">Average Marks</div>
                        </div>
                        <div class="text-center p-4 bg-orange-50 rounded-lg">
                            <div class="text-2xl font-bold text-orange-600">
                                <?= number_format($performanceData['pass_percentage'] ?? 0, 1) ?>%
                            </div>
                            <div class="text-sm text-orange-600">Pass Percentage</div>
                        </div>
                    </div>

                    <!-- Additional Stats -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="text-center p-4 bg-red-50 rounded-lg">
                            <div class="text-2xl font-bold text-red-600"><?= $performanceData['highest_marks'] ?? 0 ?></div>
                            <div class="text-sm text-red-600">Highest Marks</div>
                        </div>
                        <div class="text-center p-4 bg-yellow-50 rounded-lg">
                            <div class="text-2xl font-bold text-yellow-600"><?= $performanceData['lowest_marks'] ?? 0 ?></div>
                            <div class="text-sm text-yellow-600">Lowest Marks</div>
                        </div>
                        <div class="text-center p-4 bg-green-50 rounded-lg">
                            <div class="text-2xl font-bold text-green-600"><?= $performanceData['passed_count'] ?? 0 ?></div>
                            <div class="text-sm text-green-600">Passed Students</div>
                        </div>
                        <div class="text-center p-4 bg-red-50 rounded-lg">
                            <div class="text-2xl font-bold text-red-600"><?= $performanceData['failed_count'] ?? 0 ?></div>
                            <div class="text-sm text-red-600">Failed Students</div>
                        </div>
                    </div>

                    <!-- Performance Summary -->
                    <div class="bg-gray-50 rounded-lg p-6">
                        <h3 class="font-semibold text-gray-900 mb-4">Performance Summary</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Completion Rate:</span>
                                <div class="w-48 bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-blue-600 h-2.5 rounded-full" 
                                         style="width: <?= $performanceData['total_students'] > 0 ? ($performanceData['students_marked'] / $performanceData['total_students']) * 100 : 0 ?>%"></div>
                                </div>
                                <span class="text-sm font-medium text-gray-900">
                                    <?= $performanceData['students_marked'] ?? 0 ?>/<?= $performanceData['total_students'] ?? 0 ?>
                                </span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Pass Rate:</span>
                                <div class="w-48 bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-green-600 h-2.5 rounded-full" 
                                         style="width: <?= $performanceData['pass_percentage'] ?? 0 ?>%"></div>
                                </div>
                                <span class="text-sm font-medium text-gray-900">
                                    <?= number_format($performanceData['pass_percentage'] ?? 0, 1) ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Marks Table -->
            <?php if (!empty($studentMarks)): ?>
                <div class="card">
                    <div class="card-header flex justify-between items-center">
                        <h2 class="text-lg font-semibold">Student Results</h2>
                        <div class="flex space-x-2">
                            <button onclick="printResults()" class="btn bg-blue-100 text-blue-800 hover:bg-blue-200 text-sm">
                                <i class="fas fa-print mr-1"></i> Print Results
                            </button>
                            <button onclick="exportToExcel()" class="btn bg-green-100 text-green-800 hover:bg-green-200 text-sm">
                                <i class="fas fa-file-excel mr-1"></i> Export Excel
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="overflow-x-auto">
                            <table class="table w-full" id="resultsTable">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Student Name</th>
                                        <th>Roll No</th>
                                        <th>Marks Obtained</th>
                                        <th>Total Marks</th>
                                        <th>Percentage</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($studentMarks as $index => $student): ?>
                                    <tr>
                                        <td class="font-medium"><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($student['student_name']) ?></td>
                                        <td class="font-mono"><?= htmlspecialchars($student['roll_number']) ?></td>
                                        <td>
                                            <span class="font-semibold">
                                                <?= $student['marks_obtained'] !== null ? number_format($student['marks_obtained'], 1) : 'N/A' ?>
                                            </span>
                                        </td>
                                        <td><?= $student['max_marks'] ?? 100 ?></td>
                                        <td>
                                            <span class="font-semibold <?= ($student['percentage'] ?? 0) >= 50 ? 'text-green-600' : 'text-red-600' ?>">
                                                <?= $student['percentage'] !== null ? number_format($student['percentage'], 1) : 'N/A' ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full 
                                                <?= in_array($student['grade'] ?? '', ['A+', 'A', 'B+']) ? 'bg-green-100 text-green-800' : 
                                                   (in_array($student['grade'] ?? '', ['B', 'C+', 'C']) ? 'bg-yellow-100 text-yellow-800' : 
                                                   'bg-red-100 text-red-800') ?>">
                                                <?= $student['grade'] ?? 'N/A' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full 
                                                <?= ($student['result_status'] ?? '') === 'Pass' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                                <?= $student['result_status'] ?? 'Not Marked' ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-8">
                        <i class="fas fa-exclamation-circle text-4xl text-yellow-300 mb-4"></i>
                        <p class="text-gray-500">No marks data available for the selected criteria.</p>
                        <p class="text-sm text-gray-400 mt-2">Marks may not have been entered yet for this exam and class.</p>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($examId || $classId): ?>
            <div class="card">
                <div class="card-body text-center py-8">
                    <i class="fas fa-chart-bar text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No performance data found for the selected exam and class.</p>
                    <p class="text-sm text-gray-400 mt-2">Make sure marks are entered and results are approved.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-12">
                    <i class="fas fa-chart-line text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Exam Performance Analysis</h3>
                    <p class="text-gray-600">Select an exam and class to view performance analytics.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function printResults() {
    const printContent = document.querySelector('.card');
    const originalContents = document.body.innerHTML;
    
    document.body.innerHTML = printContent.innerHTML;
    window.print();
    document.body.innerHTML = originalContents;
    window.location.reload();
}

function exportToExcel() {
    const table = document.getElementById('resultsTable');
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    for (let i = 0; i < rows.length; i++) {
        let row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length; j++) {
            // Clean the text content
            let text = cols[j].innerText.replace(/,/g, '');
            row.push(text);
        }
        
        csv.push(row.join(','));
    }
    
    // Download CSV file
    const csvString = csv.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', `exam_results_<?= $examDetails['name'] ?? 'exam' ?>.csv`);
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php include_once '../../src/views/teacher/footer.php'; ?>