<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/ClassService.php';
require_once '../../src/services/SubjectService.php';
require_once '../../src/services/UserService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$examService = new ExamService($db);
$classService = new ClassService($db);
$subjectService = new SubjectService($db);
$userService = new UserService($db);

// Get all classes, subjects, and teachers
$classes = $classService->getAllClasses();
$subjects = $subjectService->getAllSubjects();


$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Create entry in exam_subjects table
        $query = "INSERT INTO exam_subjects (exam_id, subject_id, class_id, teacher_id, max_marks, pass_marks, exam_date, start_time, end_time, status, approved_at, approved_by) 
                 VALUES (:exam_id, :subject_id, :class_id, :teacher_id, :max_marks, :pass_marks, :exam_date, :start_time, :end_time, 'approved', NOW(), :approved_by)";
        
        $stmt = $this->conn->prepare($query);
        $result = $stmt->execute([
            ':exam_id' => $_POST['exam_id'],
            ':subject_id' => $_POST['subject_id'],
            ':class_id' => $_POST['class_id'],
            ':teacher_id' => $_POST['teacher_id'],
            ':max_marks' => $_POST['max_marks'],
            ':pass_marks' => $_POST['pass_marks'],
            ':exam_date' => $_POST['exam_date'],
            ':start_time' => $_POST['start_time'],
            ':end_time' => $_POST['end_time'],
            ':approved_by' => $_SESSION['user_id']
        ]);
        
        if ($result) {
            $success = "Exam scheduled successfully! Students can now see this exam in their schedule.";
        } else {
            $error = "Failed to schedule exam.";
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all exams for dropdown
$exams = $examService->getAllExams();

$title = "Schedule Exam";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="max-w-4xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Schedule Exam for Classes</h1>
            <a href="manage_exams.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Exams
            </a>
        </div>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i><?= $success ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i><?= $error ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST" id="scheduleForm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="exam_id" class="block text-gray-700 font-medium mb-2">Select Exam *</label>
                            <select id="exam_id" name="exam_id" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">Select Exam</option>
                                <?php foreach ($exams as $exam): ?>
                                    <option value="<?= $exam['id'] ?>">
                                        <?= htmlspecialchars($exam['name']) ?> (<?= date('M j, Y', strtotime($exam['exam_date'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="class_id" class="block text-gray-700 font-medium mb-2">Class *</label>
                            <select id="class_id" name="class_id" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class['id'] ?>">
                                        <?= htmlspecialchars($class['name']) ?> - <?= htmlspecialchars($class['code']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="subject_id" class="block text-gray-700 font-medium mb-2">Subject *</label>
                            <select id="subject_id" name="subject_id" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">Select Subject</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= $subject['id'] ?>">
                                        <?= htmlspecialchars($subject['name']) ?> - <?= htmlspecialchars($subject['code']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="teacher_id" class="block text-gray-700 font-medium mb-2">Teacher *</label>
                            <select id="teacher_id" name="teacher_id" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">Select Teacher</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?= $teacher['id'] ?>">
                                        <?= htmlspecialchars($teacher['full_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="exam_date" class="block text-gray-700 font-medium mb-2">Exam Date *</label>
                            <input type="date" id="exam_date" name="exam_date" required 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                   min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-group">
                            <label for="start_time" class="block text-gray-700 font-medium mb-2">Start Time *</label>
                            <input type="time" id="start_time" name="start_time" required 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>

                        <div class="form-group">
                            <label for="end_time" class="block text-gray-700 font-medium mb-2">End Time *</label>
                            <input type="time" id="end_time" name="end_time" required 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>

                        <div class="form-group">
                            <label for="max_marks" class="block text-gray-700 font-medium mb-2">Maximum Marks *</label>
                            <input type="number" id="max_marks" name="max_marks" required 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                   min="1" max="1000" step="0.01" value="100">
                        </div>

                        <div class="form-group">
                            <label for="pass_marks" class="block text-gray-700 font-medium mb-2">Passing Marks *</label>
                            <input type="number" id="pass_marks" name="pass_marks" required 
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                   min="0" max="1000" step="0.01" value="40">
                        </div>
                    </div>

                    <div class="mt-8 flex space-x-4">
                        <button type="submit" class="btn btn-primary px-6 py-2">
                            <i class="fas fa-calendar-plus mr-2"></i> Schedule Exam
                        </button>
                        <button type="reset" class="btn bg-gray-200 hover:bg-gray-300 px-6 py-2">
                            <i class="fas fa-times mr-2"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const maxMarksInput = document.getElementById('max_marks');
    const passMarksInput = document.getElementById('pass_marks');
    
    // Validate passing marks don't exceed total marks
    maxMarksInput.addEventListener('change', validateMarks);
    passMarksInput.addEventListener('change', validateMarks);
    
    function validateMarks() {
        const maxMarks = parseFloat(maxMarksInput.value);
        const passMarks = parseFloat(passMarksInput.value);
        
        if (passMarks > maxMarks) {
            alert('Passing marks cannot exceed maximum marks');
            passMarksInput.value = maxMarks;
        }
    }
});
</script>

<?php include '../../src/views/coe/footer.php'; ?>