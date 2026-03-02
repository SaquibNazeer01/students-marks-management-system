<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/COEService.php';
require_once '../../src/services/ExamService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$coeService = new COEService($db);
$examService = new ExamService($db);

$error = '';
$success = '';

// Handle result publishing
if (isset($_POST['publish_results'])) {
    $examId = $_POST['exam_id'];
    $classId = $_POST['class_id'];
    $coeId = $_SESSION['user_id'];
    
    if ($coeService->publishExamResults($examId, $classId, $coeId)) {
        $success = "Results published successfully! Students can now view their results.";
    } else {
        $error = "Failed to publish results. Please try again.";
    }
}

// Get exams ready for publishing
$examsReady = $coeService->getExamsReadyForPublishing();

$title = "Publish Results";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Publish Exam Results</h1>
            <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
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

        <!-- Exams Ready for Publishing -->
        <div class="card mb-6">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Exams Ready for Publishing</h2>
                <p class="text-sm text-gray-600">These exams have approved marks and can be published to students</p>
            </div>
            <div class="card-body">
                <?php if (empty($examsReady)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-clipboard-check text-4xl text-gray-300 mb-4"></i>
                        <h3 class="text-lg font-semibold text-gray-900 mb-2">No Exams Ready</h3>
                        <p class="text-gray-600">There are no exams with approved marks ready for publishing.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="table w-full">
                            <thead>
                                <tr>
                                    <th>Exam Name</th>
                                    <th>Class</th>
                                    <th>Exam Date</th>
                                    <th>Approved Marks</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($examsReady as $exam): ?>
                                    <tr>
                                        <td class="font-medium"><?= htmlspecialchars($exam['exam_name']) ?></td>
                                        <td><?= htmlspecialchars($exam['class_name']) ?></td>
                                        <td><?= date('M j, Y', strtotime($exam['exam_date'])) ?></td>
                                        <td>
                                            <span class="font-semibold"><?= $exam['students_with_approved_marks'] ?></span>
                                            <span class="text-gray-600">/<?= $exam['total_students'] ?> students</span>
                                        </td>
                                        <td>
                                            <?php if ($exam['is_published']): ?>
                                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                                    <i class="fas fa-check mr-1"></i> Published
                                                </span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                                    <i class="fas fa-clock mr-1"></i> Ready to Publish
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!$exam['is_published']): ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="exam_id" value="<?= $exam['exam_id'] ?>">
                                                    <input type="hidden" name="class_id" value="<?= $exam['class_id'] ?>">
                                                    <button type="submit" name="publish_results" 
                                                            class="btn btn-success btn-sm"
                                                            onclick="return confirm('Are you sure you want to publish results for <?= htmlspecialchars($exam['exam_name']) ?> - <?= htmlspecialchars($exam['class_name']) ?>? This will make results visible to students.')">
                                                        <i class="fas fa-eye mr-1"></i> Publish to Students
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-green-600 text-sm">
                                                    <i class="fas fa-check mr-1"></i> Published
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Instructions -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Publishing Workflow</h2>
            </div>
            <div class="card-body">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="text-center p-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-edit text-blue-600"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900 mb-1">1. Teacher Enters Marks</h3>
                        <p class="text-sm text-gray-600">Teachers enter marks for their subjects</p>
                    </div>
                    <div class="text-center p-4">
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-check text-green-600"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900 mb-1">2. Teacher Approves</h3>
                        <p class="text-sm text-gray-600">Teachers approve marks for COE review</p>
                    </div>
                    <div class="text-center p-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-eye text-purple-600"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900 mb-1">3. COE Publishes</h3>
                        <p class="text-sm text-gray-600">COE publishes results to students</p>
                    </div>
                    <div class="text-center p-4">
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-user-graduate text-green-600"></i>
                        </div>
                        <h3 class="font-semibold text-gray-900 mb-1">4. Students View</h3>
                        <p class="text-sm text-gray-600">Students can view their published results</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../../src/views/coe/footer.php'; ?>