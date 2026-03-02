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

$error = '';
$success = '';

// Handle exam deletion
if (isset($_GET['delete'])) {
    $examId = $_GET['delete'];
    if ($examService->deleteExam($examId)) {
        $success = "Exam deleted successfully";
    } else {
        $error = "Failed to delete exam";
    }
}

// Handle exam publishing - FIXED THIS SECTION
if (isset($_GET['publish'])) {
    $examId = $_GET['publish'];
    $exam = $examService->getExamById($examId);
    if ($exam) {
        $newPublishStatus = $exam['is_published'] ? 0 : 1;
        
        // Use PDO directly instead of $this
        $publishQuery = "UPDATE exams SET is_published = :is_published WHERE id = :exam_id";
        $publishStmt = $db->prepare($publishQuery);
        if ($publishStmt->execute([':is_published' => $newPublishStatus, ':exam_id' => $examId])) {
            $success = "Exam " . ($newPublishStatus ? "published" : "unpublished") . " successfully!";
        } else {
            $error = "Failed to update exam publish status.";
        }
    }
}

// Get all exams
$exams = $examService->getAllExams();
$academicTerms = $termService->getAllTerms();

// Set title for header
$title = "Manage Exams";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Manage Exams</h1>
        <a href="create_exam.php" class="btn btn-primary">
            <i class="fas fa-plus mr-2"></i> Create New Exam
        </a>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= $success ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card mb-6">
        <div class="card-body">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Academic Term</label>
                    <select name="term" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Terms</option>
                        <?php foreach ($academicTerms as $term): ?>
                            <option value="<?= $term['id'] ?>" <?= isset($_GET['term']) && $_GET['term'] == $term['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($term['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All Statuses</option>
                        <option value="draft" <?= isset($_GET['status']) && $_GET['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="scheduled" <?= isset($_GET['status']) && $_GET['status'] == 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                        <option value="completed" <?= isset($_GET['status']) && $_GET['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= isset($_GET['status']) && $_GET['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Publish Status</label>
                    <select name="published" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">All</option>
                        <option value="1" <?= isset($_GET['published']) && $_GET['published'] == '1' ? 'selected' : '' ?>>Published</option>
                        <option value="0" <?= isset($_GET['published']) && $_GET['published'] == '0' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn btn-primary w-full">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Exams Table -->
    <div class="card">
        <div class="card-header">
            <h2 class="text-lg font-semibold">All Exams</h2>
        </div>
        <div class="card-body">
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th>Academic Term</th>
                            <th>Date</th>
                            <th>Total Marks</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($exams)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-gray-500">
                                    No exams found. <a href="create_exam.php" class="text-primary hover:underline">Create your first exam</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($exams as $exam): ?>
                                <tr>
                                    <td class="font-medium"><?= htmlspecialchars($exam['name']) ?></td>
                                    <td><?= htmlspecialchars($exam['academic_term_name'] ?? 'N/A') ?></td>
                                    <td><?= date('M j, Y', strtotime($exam['exam_date'])) ?></td>
                                    <td><?= $exam['total_marks'] ?></td>
                                    <td>
                                        <div class="flex flex-col space-y-1">
                                            <span class="px-2 py-1 text-xs rounded-full 
                                                <?= $exam['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                                   ($exam['status'] === 'scheduled' ? 'bg-blue-100 text-blue-800' : 
                                                   ($exam['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 
                                                   'bg-gray-100 text-gray-800')) ?>">
                                                <?= ucfirst($exam['status']) ?>
                                            </span>
                                            <?php if ($exam['is_published']): ?>
                                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                                    Published
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                                    Draft
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex space-x-2">
                                            <a href="edit_exam.php?id=<?= $exam['id'] ?>" class="text-primary hover:text-primary-dark" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?delete=<?= $exam['id'] ?>" class="text-danger hover:text-danger-dark" title="Delete" onclick="return confirm('Are you sure you want to delete this exam?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <a href="?publish=<?= $exam['id'] ?>" class="text-success hover:text-success-dark" title="<?= $exam['is_published'] ? 'Unpublish' : 'Publish' ?>" onclick="return confirm('Are you sure you want to <?= $exam['is_published'] ? 'unpublish' : 'publish' ?> this exam?')">
                                                <i class="fas <?= $exam['is_published'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                            </a>
                                            <a href="generate_reports.php?exam_id=<?= $exam['id'] ?>" class="text-info hover:text-info-dark" title="Generate Report">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include '../../src/views/coe/footer.php'; ?>