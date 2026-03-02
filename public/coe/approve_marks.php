<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/ExamService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$examService = new ExamService($db);

$success = null;
$error = null;

// Handle mark approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $markIds = $_POST['mark_ids'] ?? [];
    
    if (!empty($markIds)) {
        if ($action === 'approve') {
            if ($examService->approveMarks($markIds)) {
                $success = "Successfully approved " . count($markIds) . " marks!";
            } else {
                $error = "Failed to approve marks. Please try again.";
            }
        } elseif ($action === 'reject') {
            $remarks = $_POST['remarks'] ?? '';
            if ($examService->rejectMarks($markIds, $remarks)) {
                $success = "Successfully rejected " . count($markIds) . " marks!";
            } else {
                $error = "Failed to reject marks. Please try again.";
            }
        }
    } else {
        $error = "No marks selected.";
    }
}

// Get pending approval marks
$pendingMarks = $examService->getPendingApprovalMarks();
$stats = $examService->getMarksStatistics();

$title = "Approve Marks";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Approve Student Marks</h1>
        <a href="manage_exams.php" class="btn bg-gray-200 hover:bg-gray-300">
            <i class="fas fa-arrow-left mr-2"></i> Back to Exams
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

    <!-- Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-2xl font-bold text-blue-600"><?= $stats['total_marks'] ?? 0 ?></div>
                <div class="text-sm text-gray-600">Total Marks</div>
            </div>
        </div>
        <div class="card text-center">
            <div class="card-body">
                <div class="text-2xl font-bold text-green-600"><?= $stats['approved_marks'] ?? 0 ?></div>
                <div class="text-sm text-gray-600">Approved</div>
            </div>
        </div>
        <div class="card text-center">
            <div class="card-body">
                <div class="text-2xl font-bold text-yellow-600"><?= $stats['pending_marks'] ?? 0 ?></div>
                <div class="text-sm text-gray-600">Pending Approval</div>
            </div>
        </div>
        <div class="card text-center">
            <div class="card-body">
                <div class="text-2xl font-bold text-gray-600"><?= $stats['draft_marks'] ?? 0 ?></div>
                <div class="text-sm text-gray-600">Draft</div>
            </div>
        </div>
    </div>

    <!-- Pending Approval Marks -->
    <div class="card">
        <div class="card-header flex justify-between items-center">
            <h2 class="text-lg font-semibold">Marks Pending Approval</h2>
            <span class="px-3 py-1 bg-yellow-100 text-yellow-800 text-sm rounded-full">
                <?= count($pendingMarks) ?> records
            </span>
        </div>
        
        <?php if (empty($pendingMarks)): ?>
            <div class="card-body text-center py-8">
                <i class="fas fa-check-circle text-4xl text-green-300 mb-4"></i>
                <p class="text-gray-500">No marks pending approval. All marks are approved!</p>
            </div>
        <?php else: ?>
            <form method="POST" id="approvalForm">
                <div class="card-body">
                    <div class="flex space-x-4 mb-4">
                        <button type="submit" name="action" value="approve" class="btn btn-success">
                            <i class="fas fa-check-circle mr-2"></i> Approve Selected
                        </button>
                        <button type="button" id="rejectBtn" class="btn btn-danger">
                            <i class="fas fa-times-circle mr-2"></i> Reject Selected
                        </button>
                    </div>

                    <!-- Rejection Remarks (hidden by default) -->
                    <div id="rejectionSection" class="hidden mb-4 p-4 bg-red-50 rounded-lg">
                        <label class="block text-sm font-medium text-red-700 mb-2">Rejection Remarks</label>
                        <textarea name="remarks" rows="3" class="w-full px-3 py-2 border border-red-300 rounded-md" 
                                  placeholder="Please provide reason for rejection..."></textarea>
                        <div class="mt-2 flex space-x-2">
                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">
                                Confirm Rejection
                            </button>
                            <button type="button" id="cancelReject" class="btn bg-gray-200 btn-sm">
                                Cancel
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table w-full">
                            <thead>
                                <tr>
                                    <th class="w-12">
                                        <input type="checkbox" id="selectAll">
                                    </th>
                                    <th>Exam</th>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th>Student</th>
                                    <th>Teacher</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingMarks as $mark): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="mark_ids[]" value="<?= $mark['id'] ?>" class="mark-checkbox">
                                        </td>
                                        <td class="font-medium"><?= htmlspecialchars($mark['exam_name']) ?></td>
                                        <td><?= htmlspecialchars($mark['class_name']) ?></td>
                                        <td><?= htmlspecialchars($mark['subject_name']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($mark['student_name']) ?>
                                            <div class="text-xs text-gray-500">Roll: <?= $mark['roll_number'] ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($mark['teacher_name']) ?></td>
                                        <td class="font-semibold"><?= $mark['marks_obtained'] ?></td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                                <?= $mark['grade'] ?>
                                            </span>
                                        </td>
                                        <td class="text-sm"><?= date('M j, Y', strtotime($mark['exam_date'])) ?></td>
                                        <td>
                                            <div class="flex space-x-2">
                                                <button type="submit" name="action" value="approve" 
                                                        class="text-green-600 hover:text-green-800 text-sm"
                                                        onclick="setSingleMark(<?= $mark['id'] ?>)">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button type="button" 
                                                        class="text-red-600 hover:text-red-800 text-sm reject-single"
                                                        data-mark-id="<?= $mark['id'] ?>">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select all functionality
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.mark-checkbox');
    
    selectAll.addEventListener('change', function() {
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });

    // Rejection section toggle
    const rejectBtn = document.getElementById('rejectBtn');
    const rejectionSection = document.getElementById('rejectionSection');
    const cancelReject = document.getElementById('cancelReject');
    
    rejectBtn.addEventListener('click', function() {
        const selectedCount = document.querySelectorAll('.mark-checkbox:checked').length;
        if (selectedCount > 0) {
            rejectionSection.classList.remove('hidden');
        } else {
            alert('Please select at least one mark to reject.');
        }
    });
    
    cancelReject.addEventListener('click', function() {
        rejectionSection.classList.add('hidden');
    });

    // Single mark approval/rejection
    window.setSingleMark = function(markId) {
        document.querySelectorAll('.mark-checkbox').forEach(cb => cb.checked = false);
        document.querySelector(`input[value="${markId}"]`).checked = true;
    };

    // Single mark rejection
    document.querySelectorAll('.reject-single').forEach(btn => {
        btn.addEventListener('click', function() {
            const markId = this.getAttribute('data-mark-id');
            setSingleMark(markId);
            rejectionSection.classList.remove('hidden');
        });
    });

    // Form validation
    document.getElementById('approvalForm').addEventListener('submit', function(e) {
        const selectedCount = document.querySelectorAll('.mark-checkbox:checked').length;
        if (selectedCount === 0) {
            e.preventDefault();
            alert('Please select at least one mark to process.');
        }
    });
});
</script>

<?php include '../../src/views/coe/footer.php'; ?>