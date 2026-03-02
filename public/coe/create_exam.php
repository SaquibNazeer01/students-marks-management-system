<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/ExamService.php';
require_once '../../src/services/AcademicTermService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$examService = new ExamService($db);
$termService = new AcademicTermService($db);

$academicTerms = $termService->getAllTerms();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Create exam directly without any assignments
        $examData = [
            'name' => $_POST['name'],
            'academic_term_id' => $_POST['academic_term_id'],
            'exam_date' => $_POST['exam_date'],
            'total_marks' => $_POST['total_marks'],
            'passing_marks' => $_POST['passing_marks'],
            'description' => $_POST['description'],
            'status' => $_POST['status'],
            'exam_type' => $_POST['exam_type'],
            'created_by' => $_SESSION['user_id']
        ];

        $examId = $examService->createExam($examData);
        
        if ($examId) {
            $success = "Exam created successfully! Teachers can now enter marks for this exam.";
            $_POST = [];
        } else {
            $error = "Failed to create exam. Please try again.";
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$title = "Create New Exam";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="max-w-4xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Create New Exam</h1>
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
                <form method="POST" id="examForm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="form-group">
                            <label for="name" class="block text-gray-700 font-medium mb-2">Exam Name *</label>
                            <input type="text" id="name" name="name" required 
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                   placeholder="Enter exam name (e.g., Mid-Term Examination 2024)">
                        </div>

                        <div class="form-group">
                            <label for="academic_term_id" class="block text-gray-700 font-medium mb-2">Academic Term *</label>
                            <select id="academic_term_id" name="academic_term_id" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">Select Academic Term</option>
                                <?php foreach ($academicTerms as $term): ?>
                                    <option value="<?= $term['id'] ?>" <?= isset($_POST['academic_term_id']) && $_POST['academic_term_id'] == $term['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($term['name']) ?> (<?= date('M Y', strtotime($term['start_date'])) ?> - <?= date('M Y', strtotime($term['end_date'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="exam_date" class="block text-gray-700 font-medium mb-2">Exam Date *</label>
                            <input type="date" id="exam_date" name="exam_date" required 
                                   value="<?= $_POST['exam_date'] ?? '' ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                   min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="form-group">
                            <label for="exam_type" class="block text-gray-700 font-medium mb-2">Exam Type *</label>
                            <select id="exam_type" name="exam_type" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="regular" <?= isset($_POST['exam_type']) && $_POST['exam_type'] == 'regular' ? 'selected' : '' ?>>Regular Exam</option>
                                <option value="final" <?= isset($_POST['exam_type']) && $_POST['exam_type'] == 'final' ? 'selected' : '' ?>>Final Exam</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="total_marks" class="block text-gray-700 font-medium mb-2">Total Marks *</label>
                            <input type="number" id="total_marks" name="total_marks" required 
                                   value="<?= $_POST['total_marks'] ?? 100 ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                   min="1" max="1000" step="0.01">
                        </div>

                        <div class="form-group">
                            <label for="passing_marks" class="block text-gray-700 font-medium mb-2">Passing Marks *</label>
                            <input type="number" id="passing_marks" name="passing_marks" required 
                                   value="<?= $_POST['passing_marks'] ?? 40 ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                   min="0" max="1000" step="0.01">
                        </div>

                        <div class="form-group">
                            <label for="status" class="block text-gray-700 font-medium mb-2">Status *</label>
                            <select id="status" name="status" required
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="draft" <?= isset($_POST['status']) && $_POST['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
                                <option value="scheduled" <?= isset($_POST['status']) && $_POST['status'] == 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                <option value="active" <?= isset($_POST['status']) && $_POST['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                            </select>
                        </div>
                        <div class="form-group">
    <label for="is_published" class="block text-gray-700 font-medium mb-2">Publish Status</label>
    <select id="is_published" name="is_published" required
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
        <option value="0">Draft (Students cannot see)</option>
        <option value="1" selected>Published (Students can see)</option>
    </select>
</div>
                    </div>

                    <div class="form-group mt-6">
                        <label for="description" class="block text-gray-700 font-medium mb-2">Description</label>
                        <textarea id="description" name="description" rows="4"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                                  placeholder="Enter exam description, instructions, or important notes"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mt-8 flex space-x-4">
                        <button type="submit" class="btn btn-primary px-6 py-2">
                            <i class="fas fa-save mr-2"></i> Create Exam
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
    const totalMarksInput = document.getElementById('total_marks');
    const passingMarksInput = document.getElementById('passing_marks');
    
    // Validate passing marks don't exceed total marks
    totalMarksInput.addEventListener('change', validateMarks);
    passingMarksInput.addEventListener('change', validateMarks);
    
    function validateMarks() {
        const totalMarks = parseFloat(totalMarksInput.value);
        const passingMarks = parseFloat(passingMarksInput.value);
        
        if (passingMarks > totalMarks) {
            alert('Passing marks cannot exceed total marks');
            passingMarksInput.value = totalMarks;
        }
    }
    
    // Form validation
    document.getElementById('examForm').addEventListener('submit', function(e) {
        const totalMarks = parseFloat(totalMarksInput.value);
        const passingMarks = parseFloat(passingMarksInput.value);
        
        if (passingMarks > totalMarks) {
            e.preventDefault();
            alert('Passing marks cannot exceed total marks');
            passingMarksInput.focus();
        }
    });
});
</script>

<?php include '../../src/views/coe/footer.php'; ?>