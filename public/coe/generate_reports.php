<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/ReportService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$examService = new ExamService($db);
$reportService = new ReportService($db);

$exams = $examService->getAllExams();
$selectedExamId = $_GET['exam_id'] ?? null;
$reportData = [];

if ($selectedExamId) {
    $reportData = $reportService->getExamReport($selectedExamId);
}

$title = "Generate Reports";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Generate Reports</h1>
        <p class="text-gray-600">Generate detailed reports for exams and student performance</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Report Selection Card -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Select Exam</h2>
            </div>
            <div class="card-body">
                <form method="GET" id="reportForm">
                    <div class="form-group">
                        <label for="exam_id" class="block text-gray-700 font-medium mb-2">Select Exam</label>
                        <select id="exam_id" name="exam_id" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select an exam</option>
                            <?php foreach ($exams as $exam): ?>
                                <option value="<?= $exam['id'] ?>" <?= $selectedExamId == $exam['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($exam['name']) ?> - <?= date('M j, Y', strtotime($exam['exam_date'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group mt-4">
                        <label for="report_type" class="block text-gray-700 font-medium mb-2">Report Type</label>
                        <select id="report_type" name="report_type" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="summary">Summary Report</option>
                            <option value="detailed">Detailed Report</option>
                            <option value="student_wise">Student-wise Report</option>
                            <option value="subject_wise">Subject-wise Report</option>
                        </select>
                    </div>
                    
                    <div class="form-group mt-4">
                        <label for="format" class="block text-gray-700 font-medium mb-2">Format</label>
                        <select id="format" name="format" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="html">HTML (Web View)</option>
                            <option value="pdf">PDF Download</option>
                            <option value="excel">Excel Download</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full mt-4">
                        <i class="fas fa-file-export mr-2"></i> Generate Report
                    </button>
                </form>
            </div>
        </div>

        <!-- Report Preview -->
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Report Preview</h2>
            </div>
            <div class="card-body">
                <?php if ($selectedExamId && !empty($reportData)): ?>
                    <div class="bg-gray-50 p-4 rounded-lg mb-4">
                        <h3 class="text-xl font-semibold mb-2"><?= htmlspecialchars($reportData['exam_name']) ?></h3>
                        <p class="text-gray-600">Date: <?= date('F j, Y', strtotime($reportData['exam_date'])) ?></p>
                        <p class="text-gray-600">Academic Term: <?= htmlspecialchars($reportData['term_name']) ?></p>
                    </div>

                    <!-- Summary Statistics -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="text-center p-4 bg-blue-50 rounded-lg">
                            <div class="text-2xl font-bold text-blue-600"><?= $reportData['total_students'] ?></div>
                            <div class="text-sm text-gray-600">Total Students</div>
                        </div>
                        <div class="text-center p-4 bg-green-50 rounded-lg">
                            <div class="text-2xl font-bold text-green-600"><?= $reportData['pass_count'] ?></div>
                            <div class="text-sm text-gray-600">Passed</div>
                        </div>
                        <div class="text-center p-4 bg-red-50 rounded-lg">
                            <div class="text-2xl font-bold text-red-600"><?= $reportData['fail_count'] ?></div>
                            <div class="text-sm text-gray-600">Failed</div>
                        </div>
                        <div class="text-center p-4 bg-purple-50 rounded-lg">
                            <div class="text-2xl font-bold text-purple-600"><?= $reportData['pass_percentage'] ?>%</div>
                            <div class="text-sm text-gray-600">Pass Percentage</div>
                        </div>
                    </div>

                    <!-- Top Performers -->
                    <h4 class="font-semibold mb-3">Top Performers</h4>
                    <div class="overflow-x-auto">
                        <table class="table w-full">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Student</th>
                                    <th>Total Marks</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData['top_performers'] as $index => $student): ?>
                                    <tr>
                                        <td class="font-medium"><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($student['student_name']) ?></td>
                                        <td><?= $student['total_marks'] ?></td>
                                        <td><?= $student['percentage'] ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Export Buttons -->
                    <div class="mt-6 flex space-x-4">
                        <button class="btn btn-primary" onclick="exportReport('pdf')">
                            <i class="fas fa-file-pdf mr-2"></i> Export as PDF
                        </button>
                        <button class="btn bg-green-600 text-white" onclick="exportReport('excel')">
                            <i class="fas fa-file-excel mr-2"></i> Export as Excel
                        </button>
                    </div>

                <?php else: ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-file-alt text-4xl mb-4 text-gray-300"></i>
                        <p>Select an exam to generate a report</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
function exportReport(format) {
    const examId = document.getElementById('exam_id').value;
    const reportType = document.getElementById('report_type').value;
    
    if (!examId) {
        alert('Please select an exam first');
        return;
    }
    
    let url = `../../api/coe/reports/export.php?exam_id=${examId}&type=${reportType}&format=${format}`;
    window.open(url, '_blank');
}
</script>

<?php include '../../src/views/coe/footer.php'; ?>