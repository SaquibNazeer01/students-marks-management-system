<?php

// Disable all caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
header("X-Accel-Expires: 0");

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Start output buffering
ob_start();
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/ClassService.php';
require_once '../../src/services/ExamService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$classService = new ClassService($db);
$examService = new ExamService($db);

$teacherId = $_SESSION['user_id'];
$examId = $_GET['exam_id'] ?? null;
$classId = $_GET['class_id'] ?? null;
$subjectId = $_GET['subject_id'] ?? null;

// Get teacher's classes, subjects and exams
$teacherClasses = $teacherService->getTeacherClasses($teacherId);
$classId = $_GET['class_id'] ?? null;
$teacherSubjects = $teacherService->getTeacherSubjects($teacherId, $classId);
$teacherExams = $examService->getExamsForTeacher($teacherId);
$teacherService->testDatabase();
// Add this right after teacher service initialization
$teacherService->testConnection();

$students = [];
$examDetails = null;
$classDetails = null;
$subjectDetails = null;
$resultsApproved = false;
$performanceStats = [];
$gradeDistribution = [];

// Exam status and window logic
$examStatus = '';
$windowMsg = '';
$windowOpen = false;

if ($examId && $classId && $subjectId) {
    // Get exam, class and subject details
    $examDetails = $examService->getExamById($examId);
    $classDetails = $classService->getClassWithDetails($classId);
    $subjectDetails = $teacherService->getSubjectDetails($subjectId);
    $students = $classService->getClassStudents($classId);
    
    // Check if results are already approved
    $resultsApproved = $teacherService->areResultsApproved($examId, $classId, $subjectId, $teacherId);
    
    // Get performance statistics
    $performanceStats = $teacherService->getExamPerformance($examId, $classId, $subjectId, $teacherId);
    $gradeDistribution = $teacherService->getGradeDistribution($examId, $classId, $subjectId, $teacherId);
    
    // Determine exam status and window availability
    $examStatus = isset($examDetails['status']) ? strtolower($examDetails['status']) : '';
    if ($examStatus === 'scheduled') {
        $windowMsg = 'Marks window will open on <strong>' . date('M d, Y', strtotime($examDetails['exam_date'])) . '</strong>. You can view marks but cannot enter or update.';
        $windowOpen = false;
    } elseif ($examStatus === 'active') {
        $windowMsg = 'Marks window is <strong>OPEN</strong>! You can enter and update marks until the exam is marked as completed.';
        $windowOpen = true;
    } elseif ($examStatus === 'completed') {
        $windowMsg = 'Marks window is <strong>CLOSED</strong>. You cannot enter or update marks for this exam.';
        $windowOpen = false;
    } else {
        $windowMsg = 'Exam status unknown.';
        $windowOpen = false;
    }
}

// Handle marks submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<!-- ===== POST REQUEST START ===== -->\n";
    echo "<!-- POST DATA: " . print_r($_POST, true) . " -->\n";
    
    $marksData = $_POST['marks'] ?? [];
    $examId = $_POST['exam_id'] ?? null;
    $classId = $_POST['class_id'] ?? null;
    $subjectId = $_POST['subject_id'] ?? null;
    $action = $_POST['action'] ?? 'save';
    
    echo "<!-- Parsed: exam_id=$examId, class_id=$classId, subject_id=$subjectId, action=$action -->\n";
    echo "<!-- Teacher ID: $teacherId -->\n";
    echo "<!-- Marks data count: " . count($marksData) . " -->\n";
    
    // Initialize variables
    $successCount = 0;
    $errorMessages = [];
    $success = null;
    $error = null;
    
    if ($examId && $classId && $subjectId && !empty($marksData)) {
        echo "<!-- All required data is present -->\n";
        
        // Check if marks window is open
        if (!$windowOpen) {
            $error = "Marks window is not open for this exam. Current status: " . ucfirst($examStatus);
            echo "<!-- Marks window closed, status: $examStatus -->\n";
        } else {
            foreach ($marksData as $studentId => $mark) {
                echo "<!-- Processing student $studentId with mark: '$mark' -->\n";
                $errorMessage = "";
                if ($mark === '' || $mark === null) {
                    $errorMessage = "No mark entered for student ID: $studentId.";
                    $errorMessages[] = $errorMessage;
                    echo "<!-- SKIPPED: Empty mark for student $studentId -->\n";
                    continue;
                }
                $mark = floatval($mark);
                if ($mark < 0) {
                    $errorMessage = "Negative mark entered for student ID: $studentId.";
                    $errorMessages[] = $errorMessage;
                    echo "<!-- SKIPPED: Negative mark for student $studentId -->\n";
                    continue;
                }
                // Call the method and capture the result
                $result = $teacherService->saveStudentMark($examId, $classId, $subjectId, $studentId, $mark, $teacherId);
                echo "<!-- saveStudentMark returned: " . ($result ? 'TRUE' : 'FALSE') . " -->\n";
                if ($result) {
                    $successCount++;
                    echo "<!-- SUCCESS: Mark saved for student $studentId -->\n";
                } else {
                    $errorMessage = "Failed to save marks for student ID: $studentId. Possible reasons: already approved, database error, or invalid exam/subject/class.";
                    $errorMessages[] = $errorMessage;
                    echo "<!-- FAILED: Mark not saved for student $studentId -->\n";
                }
            }
            echo "<!-- Final count - Success: $successCount, Failed: " . count($errorMessages) . " -->\n";
            if ($successCount > 0) {
                if ($action === 'approve') {
                    echo "<!-- Attempting to approve results -->\n";
                    if ($teacherService->approveResults($examId, $classId, $subjectId, $teacherId)) {
                        $success = "Marks saved and results approved successfully for {$successCount} students!";
                        $resultsApproved = true;
                        echo "<!-- Approval SUCCESS -->\n";
                    } else {
                        $error = "Marks saved but failed to approve results. Please ensure all students have marks.";
                        echo "<!-- Approval FAILED -->\n";
                    }
                } else {
                    $success = "Successfully saved marks for {$successCount} students!";
                    echo "<!-- Draft saved successfully -->\n";
                }
            }
            if (!empty($errorMessages)) {
                $error = "Some marks could not be saved:<br>" . implode('<br>', $errorMessages);
                echo "<!-- Some marks failed -->\n";
            }
            if ($successCount === 0) {
                $error = "Failed to save any marks. Please check your input and try again.<br>" . (!empty($errorMessages) ? implode('<br>', $errorMessages) : "No valid marks submitted.");
                echo "<!-- All marks failed -->\n";
            }
        }
    } else {
        $error = "Please fill in all required fields and enter marks for at least one student.";
        echo "<!-- Missing required data -->\n";
        echo "<!-- Exam: $examId, Class: $classId, Subject: $subjectId, Marks empty: " . (empty($marksData) ? 'YES' : 'NO') . " -->\n";
    }
    
    echo "<!-- ===== POST REQUEST END ===== -->\n";
} else {
    // Initialize variables when not in POST request
    $successCount = 0;
    $errorMessages = [];
    $success = null;
    $error = null;
}

$title = "Enter Marks";
include_once '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        
        

        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Enter Student Marks</h1>
            <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i><?= $success ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i><?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Selection Form -->
        <div class="card mb-6">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Select Exam, Class and Subject</h2>
            </div>
            <div class="card-body">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>
                        <select name="class_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md class-selector">
                            <option value="">Choose a class</option>
                            <?php foreach ($teacherClasses as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $classId == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['name']) ?> 
                                    (<?= $class['student_count'] ?? 0 ?> students)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Subject</label>
                        <select name="subject_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md subject-selector">
                            <option value="">Choose a subject</option>
                            <?php foreach ($teacherSubjects as $subject): ?>
                                <option value="<?= $subject['id'] ?>" 
                                        data-class="<?= $subject['class_id'] ?>"
                                        <?= $subjectId == $subject['id'] ? 'selected' : '' ?>
                                        <?= ($classId && $subject['class_id'] != $classId) ? 'style="display: none;"' : '' ?>>
                                    <?= htmlspecialchars($subject['name']) ?> 
                                    - <?= htmlspecialchars($subject['class_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Exam</label>
                        <select name="exam_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md exam-selector">
                            <option value="">Choose an exam</option>
                            <?php foreach ($teacherExams as $exam): ?>
                                <option value="<?= $exam['id'] ?>" <?= $examId == $exam['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($exam['name']) ?> 
                                    (<?= date('M d, Y', strtotime($exam['exam_date'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fas fa-search mr-2"></i> Load Students
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($examId && $classId && $subjectId && $examDetails && $classDetails && $subjectDetails): ?>
            <!-- Performance Overview -->
            <?php if (!empty($performanceStats) && $performanceStats['students_marked'] > 0): ?>
                <div class="card mb-6">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Performance Overview</h2>
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
                            <div class="text-center p-4 bg-blue-50 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600"><?= $performanceStats['students_marked'] ?>/<?= $performanceStats['total_students'] ?></div>
                                <div class="text-sm text-blue-800">Marked</div>
                            </div>
                            <div class="text-center p-4 bg-green-50 rounded-lg">
                                <div class="text-2xl font-bold text-green-600"><?= $performanceStats['passed_count'] ?? 0 ?></div>
                                <div class="text-sm text-green-800">Passed</div>
                            </div>
                            <div class="text-center p-4 bg-red-50 rounded-lg">
                                <div class="text-2xl font-bold text-red-600"><?= $performanceStats['failed_count'] ?? 0 ?></div>
                                <div class="text-sm text-red-800">Failed</div>
                            </div>
                            <div class="text-center p-4 bg-purple-50 rounded-lg">
                                <div class="text-2xl font-bold text-purple-600"><?= number_format($performanceStats['average_marks'] ?? 0, 1) ?></div>
                                <div class="text-sm text-purple-800">Average</div>
                            </div>
                            <div class="text-center p-4 bg-yellow-50 rounded-lg">
                                <div class="text-2xl font-bold text-yellow-600"><?= $performanceStats['highest_marks'] ?? 0 ?></div>
                                <div class="text-sm text-yellow-800">Highest</div>
                            </div>
                            <div class="text-center p-4 bg-indigo-50 rounded-lg">
                                <div class="text-2xl font-bold text-indigo-600"><?= $performanceStats['pass_percentage'] ?? 0 ?>%</div>
                                <div class="text-sm text-indigo-800">Pass Rate</div>
                            </div>
                        </div>
                        <!-- Student Marks Table -->
                        <div class="mt-8">
                            <h3 class="text-md font-semibold mb-2">Student Marks Details</h3>
                            <form method="POST">
                                <input type="hidden" name="exam_id" value="<?= $examId ?>">
                                <input type="hidden" name="class_id" value="<?= $classId ?>">
                                <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Student Name</th>
                                            <th>Roll Number</th>
                                            <th>Marks Obtained</th>
                                            <th>Grade</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($students as $index => $student): 
                                            $existingMarkData = $teacherService->getStudentMark($examId, $classId, $subjectId, $student['id']);
                                            $existingMark = $existingMarkData ? $existingMarkData['marks_obtained'] : null;
                                            $markStatus = $existingMarkData ? $existingMarkData['status'] : 'draft';
                                        ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($student['full_name']) ?></td>
                                            <td><?= htmlspecialchars($student['roll_number']) ?></td>
                                            <td>
                                                <input type="number" name="marks[<?= $student['id'] ?>]" value="<?= $existingMark ?? '' ?>" min="0" max="<?= $examDetails['total_marks'] ?>" step="0.01" class="w-20 px-2 py-1 border rounded" <?= ($markStatus === 'approved' || !$windowOpen) ? 'readonly' : '' ?>>
                                            </td>
                                            <td><?= $existingMark !== null ? $teacherService->calculateGrade(null, $existingMark, $examDetails['total_marks']) : '-' ?></td>
                                            <td><?= $markStatus === 'approved' ? 'Approved' : 'Draft' ?></td>
                                            <td>
                                                <?php if ($windowOpen && $markStatus !== 'approved'): ?>
                                                    <button type="submit" name="action" value="save" class="btn btn-xs btn-primary">Update</button>
                                                <?php else: ?>
                                                    <!-- No update button when window is closed or marks are approved -->
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Exam Information -->
            <div class="card mb-6">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Exam Information</h2>
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Exam Name</label>
                            <p class="font-semibold"><?= htmlspecialchars($examDetails['name']) ?></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Class & Subject</label>
                            <p class="font-semibold"><?= htmlspecialchars($classDetails['name']) ?> - <?= htmlspecialchars($subjectDetails['name']) ?></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Exam Date</label>
                            <p class="font-semibold"><?= date('M d, Y', strtotime($examDetails['exam_date'])) ?></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600">Total Marks</label>
                            <p class="font-semibold"><?= $examDetails['total_marks'] ?></p>
                        </div>
                    </div>
                    
                    <!-- Results Status -->
                    <div class="mt-4 p-3 rounded-lg <?= $resultsApproved ? 'bg-green-50 border border-green-200' : 'bg-blue-50 border border-blue-200' ?>">
                        <div class="flex items-center">
                            <i class="fas <?= $resultsApproved ? 'fa-check-circle text-green-500' : 'fa-info-circle text-blue-500' ?> mr-2"></i>
                            <span class="font-medium <?= $resultsApproved ? 'text-green-800' : 'text-blue-800' ?>">
                                <?= $resultsApproved ? 'Results Approved ✓' : 'Marking in Progress - Draft Status' ?>
                            </span>
                        </div>
                        <?php if (!$resultsApproved): ?>
                            <p class="text-sm text-blue-600 mt-1">
                                Save marks first, then click "Save & Approve" to submit for student viewing.
                            </p>
                        <?php else: ?>
                            <p class="text-sm text-green-600 mt-1">
                                Results have been approved and are visible to students.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Marks Entry Form -->
            <?php if (!empty($students)): ?>
                <form method="POST" id="marksForm">
                    <input type="hidden" name="exam_id" value="<?= $examId ?>">
                    <input type="hidden" name="class_id" value="<?= $classId ?>">
                    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
                    
                    <!-- Marks Window Status Message -->
                    <div class="mb-4">
                        <div class="px-4 py-3 rounded border bg-blue-50 border-blue-200 text-blue-800">
                            <i class="fas fa-calendar-alt mr-2"></i>
                            <?= $windowMsg ?>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header flex justify-between items-center">
                            <h2 class="text-lg font-semibold">
                                Enter Marks for <?= htmlspecialchars($examDetails['name']) ?> 
                                - <?= htmlspecialchars($classDetails['name']) ?> - <?= htmlspecialchars($subjectDetails['name']) ?>
                            </h2>
                            <div class="flex items-center space-x-2">
                                <?php if ($windowOpen): ?>
                                    <button type="button" id="autoFillBtn" class="btn bg-yellow-100 text-yellow-800 hover:bg-yellow-200 text-sm">
                                        <i class="fas fa-magic mr-1"></i> Auto-fill
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($resultsApproved): ?>
                                    <span class="px-3 py-1 bg-green-100 text-green-800 text-sm rounded-full">
                                        <i class="fas fa-check-circle mr-1"></i> Approved
                                    </span>
                                <?php elseif ($windowOpen): ?>
                                    <button type="submit" name="action" value="save" class="btn btn-primary text-sm">
                                        <i class="fas fa-save mr-1"></i> Save Draft
                                    </button>
                                    <button type="submit" name="action" value="approve" class="btn btn-success text-sm"
                                            onclick="return confirm('Are you sure you want to approve these results? This will make them visible to students and cannot be undone?')">
                                        <i class="fas fa-check-circle mr-1"></i> Save & Approve
                                    </button>
                                <?php else: ?>
                                    <span class="px-3 py-1 bg-gray-100 text-gray-600 text-sm rounded-full">
                                        <i class="fas fa-lock mr-1"></i> Marks window is not open for entry
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <div class="overflow-x-auto">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th class="w-12">#</th>
                                            <th>Student Name</th>
                                            <th>Roll Number</th>
                                            <th class="w-40">Marks Obtained</th>
                                            <th class="w-20">Percentage</th>
                                            <th class="w-20">Grade</th>
                                            <th class="w-32">Status</th>
                                            <th class="w-20">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $maxMarks = $examDetails['total_marks'];
                                        $passMarks = $examDetails['passing_marks'];
                                        foreach ($students as $index => $student): 
                                            // Get existing marks for this student if any
                                            $existingMarkData = $teacherService->getStudentMark($examId, $classId, $subjectId, $student['id']);
                                            $existingMark = $existingMarkData ? $existingMarkData['marks_obtained'] : null;
                                            $markStatus = $existingMarkData ? $existingMarkData['status'] : 'draft';
                                            
                                            // Determine if input should be readonly
                                            $isReadonly = ($markStatus === 'approved' || !$windowOpen);
                                        ?>
                                            <tr>
                                                <td class="font-medium"><?= $index + 1 ?></td>
                                                <td>
                                                    <div class="flex items-center">
                                                        <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center mr-3">
                                                            <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                                                        </div>
                                                        <?= htmlspecialchars($student['full_name']) ?>
                                                        <?php if ($markStatus === 'approved'): ?>
                                                            <i class="fas fa-check-circle text-green-500 ml-2" title="Approved"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="font-mono text-sm"><?= htmlspecialchars($student['roll_number']) ?></td>
                                                <td>
                            <input type="number" 
                                name="marks[<?= $student['id'] ?>]" 
                                class="marks-input w-full px-3 py-2 border border-gray-300 rounded-md"
                                min="0" 
                                max="<?= $maxMarks ?>"
                                step="0.01"
                                placeholder="0-<?= $maxMarks ?>"
                                value="<?= $existingMark ?? '' ?>"
                                onchange="calculateGrade(this, <?= $maxMarks ?>, <?= $passMarks ?>)"
                                <?= $isReadonly ? 'readonly' : '' ?>>
                                                </td>
                                                <td>
                                                    <span id="percentage_<?= $student['id'] ?>" class="percentage-display px-2 py-1 text-xs rounded-full bg-gray-100">
                                                        <?php if ($existingMark !== null): 
                                                            $percentage = ($existingMark / $maxMarks) * 100;
                                                            echo number_format($percentage, 1) . '%';
                                                        else: ?>
                                                            -
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span id="grade_<?= $student['id'] ?>" class="grade-display px-2 py-1 text-xs rounded-full bg-gray-100">
                                                        <?php if ($existingMark !== null): 
                                                            echo $teacherService->calculateGrade(null, $existingMark, $maxMarks);
                                                        else: ?>
                                                            -
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span id="status_<?= $student['id'] ?>" class="status-display px-2 py-1 text-xs rounded-full 
                                                        <?php if ($existingMark !== null): 
                                                            echo $existingMark >= $passMarks ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                                                        else: ?>
                                                            bg-gray-100 text-gray-800
                                                        <?php endif; ?>">
                                                        <?php if ($existingMark !== null): 
                                                            echo $existingMark >= $passMarks ? 'Pass' : 'Fail';
                                                        else: ?>
                                                            Pending
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($windowOpen && !$isReadonly): ?>
                                                        <button type="button" class="clear-marks-btn text-red-600 hover:text-red-800 text-sm" data-student-id="<?= $student['id'] ?>">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="p-4 bg-blue-50 rounded-lg">
                                    <h3 class="font-semibold text-blue-900 mb-2">Grading System</h3>
                                    <div class="grid grid-cols-2 gap-2 text-sm">
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-green-500 rounded-full mr-2"></span>
                                            A+: 90-100%
                                        </div>
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-green-400 rounded-full mr-2"></span>
                                            A: 80-89%
                                        </div>
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-blue-500 rounded-full mr-2"></span>
                                            B+: 75-79%
                                        </div>
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-blue-400 rounded-full mr-2"></span>
                                            B: 70-74%
                                        </div>
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></span>
                                            C+: 65-69%
                                        </div>
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-yellow-400 rounded-full mr-2"></span>
                                            C: 60-64%
                                        </div>
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-orange-500 rounded-full mr-2"></span>
                                            D: 50-59%
                                        </div>
                                        <div class="flex items-center">
                                            <span class="w-3 h-3 bg-red-500 rounded-full mr-2"></span>
                                            F: Below 50%
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="p-4 bg-green-50 rounded-lg">
                                    <h3 class="font-semibold text-green-900 mb-2">Summary</h3>
                                    <div class="text-sm space-y-1">
                                        <div class="flex justify-between">
                                            <span>Total Students:</span>
                                            <span class="font-semibold"><?= count($students) ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Marked Students:</span>
                                            <span class="font-semibold" id="marked-count">0</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Passing Marks:</span>
                                            <span class="font-semibold"><?= $passMarks ?></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span>Total Marks:</span>
                                            <span class="font-semibold"><?= $maxMarks ?></span>
                                        </div>
                                        <?php if (!empty($gradeDistribution)): ?>
                                        <div class="border-t pt-1 mt-1">
                                            <div class="flex justify-between text-xs">
                                                <span>A+: <?= $gradeDistribution['a_plus'] ?? 0 ?></span>
                                                <span>A: <?= $gradeDistribution['a'] ?? 0 ?></span>
                                                <span>B+: <?= $gradeDistribution['b_plus'] ?? 0 ?></span>
                                                <span>B: <?= $gradeDistribution['b'] ?? 0 ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-8">
                        <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No students found in this class.</p>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($examId || $classId || $subjectId): ?>
            <div class="card">
                <div class="card-body text-center py-8">
                    <i class="fas fa-exclamation-triangle text-4xl text-yellow-300 mb-4"></i>
                    <p class="text-gray-500">Please select exam, class and subject.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-12">
                    <i class="fas fa-edit text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Enter Student Marks</h3>
                    <p class="text-gray-600">Select an exam, class and subject to start entering marks.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const maxMarks = <?= $maxMarks ?? 100 ?>;
    const passMarks = <?= $passMarks ?? 30 ?>;
    const windowOpen = <?= $windowOpen ? 'true' : 'false' ?>;

    // Filter subjects based on selected class
    const classSelector = document.querySelector('select[name="class_id"]');
    const subjectSelector = document.querySelector('select[name="subject_id"]');
    
    if (classSelector && subjectSelector) {
        classSelector.addEventListener('change', function() {
            const selectedClassId = this.value;
            const subjectOptions = subjectSelector.querySelectorAll('option');
            
            subjectOptions.forEach(option => {
                if (option.value === '') return; // Keep the "Choose a subject" option
                
                const optionClassId = option.getAttribute('data-class');
                if (optionClassId === selectedClassId) {
                    option.style.display = '';
                } else {
                    option.style.display = 'none';
                }
            });
            
            // Reset subject selection
            subjectSelector.value = '';
        });
        
        // Trigger change on page load if class is already selected
        if (classSelector.value) {
            classSelector.dispatchEvent(new Event('change'));
        }
    }

    // Grade calculation function
    window.calculateGrade = function(input, maxMarks, passMarks) {
        const studentId = input.name.match(/\[(\d+)\]/)[1];
        const marks = parseFloat(input.value);
        
        if (!isNaN(marks) && marks >= 0) {
            const percentage = (marks / maxMarks) * 100;
            const percentageSpan = document.getElementById('percentage_' + studentId);
            const gradeSpan = document.getElementById('grade_' + studentId);
            const statusSpan = document.getElementById('status_' + studentId);
            
            // Update percentage
            percentageSpan.textContent = percentage.toFixed(1) + '%';
            percentageSpan.className = `percentage-display px-2 py-1 text-xs rounded-full bg-gray-100`;
            
            // Calculate grade
            let grade = 'F';
            let gradeColor = 'bg-red-100 text-red-800';
            
            if (percentage >= 90) {
                grade = 'A+';
                gradeColor = 'bg-green-100 text-green-800';
            } else if (percentage >= 80) {
                grade = 'A';
                gradeColor = 'bg-green-100 text-green-800';
            } else if (percentage >= 75) {
                grade = 'B+';
                gradeColor = 'bg-blue-100 text-blue-800';
            } else if (percentage >= 70) {
                grade = 'B';
                gradeColor = 'bg-blue-100 text-blue-800';
            } else if (percentage >= 65) {
                grade = 'C+';
                gradeColor = 'bg-yellow-100 text-yellow-800';
            } else if (percentage >= 60) {
                grade = 'C';
                gradeColor = 'bg-yellow-100 text-yellow-800';
            } else if (percentage >= 50) {
                grade = 'D';
                gradeColor = 'bg-orange-100 text-orange-800';
            }
            
            gradeSpan.textContent = grade;
            gradeSpan.className = `grade-display px-2 py-1 text-xs rounded-full ${gradeColor}`;
            
            // Update status
            if (marks >= passMarks) {
                statusSpan.textContent = 'Pass';
                statusSpan.className = 'status-display px-2 py-1 text-xs rounded-full bg-green-100 text-green-800';
            } else {
                statusSpan.textContent = 'Fail';
                statusSpan.className = 'status-display px-2 py-1 text-xs rounded-full bg-red-100 text-red-800';
            }
        } else {
            // Reset if no marks
            const percentageSpan = document.getElementById('percentage_' + studentId);
            const gradeSpan = document.getElementById('grade_' + studentId);
            const statusSpan = document.getElementById('status_' + studentId);
            
            percentageSpan.textContent = '-';
            gradeSpan.textContent = '-';
            gradeSpan.className = 'grade-display px-2 py-1 text-xs rounded-full bg-gray-100';
            statusSpan.textContent = 'Pending';
            statusSpan.className = 'status-display px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800';
        }
        
        updateMarkedCount();
    };
    
    // Update marked students count
    function updateMarkedCount() {
        const inputs = document.querySelectorAll('.marks-input');
        let markedCount = 0;
        
        inputs.forEach(input => {
            if (input.value && input.value !== '') {
                markedCount++;
            }
        });
        
        document.getElementById('marked-count').textContent = markedCount;
    }
    
    // Auto-fill button functionality
    document.getElementById('autoFillBtn')?.addEventListener('click', function() {
        if (!windowOpen) {
            alert('Marks window is not open for this exam.');
            return;
        }
        
        const inputs = document.querySelectorAll('.marks-input');
        
        if (confirm('This will fill random marks for all empty fields. Continue?')) {
            inputs.forEach(input => {
                if (!input.readonly && (!input.value || input.value === '')) {
                    // Generate random marks with 80% chance of passing
                    const shouldPass = Math.random() > 0.2;
                    let randomMarks;
                    
                    if (shouldPass) {
                        // Passing marks: between passing marks and total marks
                        randomMarks = Math.floor(Math.random() * (maxMarks - passMarks)) + passMarks;
                    } else {
                        // Failing marks: between 0 and passing marks
                        randomMarks = Math.floor(Math.random() * passMarks);
                    }
                    
                    input.value = Math.min(Math.round(randomMarks), maxMarks);
                    calculateGrade(input, maxMarks, passMarks);
                }
            });
        }
    });
    
    // Clear marks button functionality
    document.querySelectorAll('.clear-marks-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!windowOpen) {
                alert('Marks window is not open for this exam.');
                return;
            }
            
            const studentId = this.getAttribute('data-student-id');
            const input = document.querySelector(`input[name="marks[${studentId}]"]`);
            
            if (!input.readonly) {
                input.value = '';
                calculateGrade(input, maxMarks, passMarks);
            }
        });
    });
    
    // Form validation
    document.getElementById('marksForm')?.addEventListener('submit', function(e) {
        console.log('Form submitted - checking validation');
        
        if (!windowOpen) {
            e.preventDefault();
            alert('Marks window is not open for this exam. You cannot save or update marks.');
            return;
        }
        
        const inputs = document.querySelectorAll('.marks-input');
        let hasMarks = false;
        let invalidMarks = false;
        
        inputs.forEach(input => {
            const marks = parseFloat(input.value);
            if (!isNaN(marks) && marks >= 0) {
                hasMarks = true;
                console.log('Found valid mark: ' + marks);
            }
            if (marks > maxMarks) {
                invalidMarks = true;
                input.classList.add('border-red-500', 'bg-red-50');
            } else {
                input.classList.remove('border-red-500', 'bg-red-50');
            }
        });
        
        if (!hasMarks) {
            e.preventDefault();
            alert('Please enter marks for at least one student before saving.');
            return;
        }
        
        if (invalidMarks) {
            e.preventDefault();
            alert('Some marks exceed the maximum allowed (' + maxMarks + '). Please correct them before saving.');
            return;
        }
        
        // Show loading indicator for approval
        const action = document.querySelector('button[type="submit"][name="action"]:focus')?.value || 
                      document.activeElement?.value;
        if (action === 'approve') {
            const submitBtn = document.querySelector('button[type="submit"][name="action"][value="approve"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Approving...';
                submitBtn.disabled = true;
            }
        }
    });
    
    // Pre-calculate grades for existing marks on page load
    document.querySelectorAll('.marks-input').forEach(input => {
        if (input.value) {
            calculateGrade(input, maxMarks, passMarks);
        }
    });
    
    // Initialize marked count
    updateMarkedCount();
});
</script>

<style>
.marks-input:invalid {
    border-color: #ef4444;
}
.marks-input:focus {
    border-color: #3b82f6;
    ring: 2px;
}
.grade-display, .status-display, .percentage-display {
    transition: all 0.3s ease;
}
.clear-marks-btn {
    transition: all 0.2s ease;
}
</style>

<?php include_once '../../src/views/teacher/footer.php'; ?>