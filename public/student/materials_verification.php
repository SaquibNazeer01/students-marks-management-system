<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/MaterialService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$materialService = new MaterialService($db);

$teacherId = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$materialId = $_GET['id'] ?? null;

// Handle material actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'approve_material':
            if ($materialService->updateMaterialStatus($_POST['material_id'], 'approved', $teacherId)) {
                $success = "Material approved successfully!";
            } else {
                $error = "Failed to approve material.";
            }
            break;
            
        case 'reject_material':
            if ($materialService->updateMaterialStatus($_POST['material_id'], 'rejected', $teacherId)) {
                $success = "Material rejected successfully!";
            } else {
                $error = "Failed to reject material.";
            }
            break;
            
        case 'bulk_approve':
            if (isset($_POST['material_ids'])) {
                $approvedCount = 0;
                foreach ($_POST['material_ids'] as $materialId) {
                    if ($materialService->updateMaterialStatus($materialId, 'approved', $teacherId)) {
                        $approvedCount++;
                    }
                }
                $success = "Approved $approvedCount materials successfully!";
            }
            break;
    }
}

// Get pending materials for verification
$pendingMaterials = $materialService->getPendingMaterials($teacherId);

$title = "Material Verification";
include '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Material Verification</h1>
            <div class="flex space-x-2">
                <a href="teaching_materials.php" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Materials
                </a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Verification Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($pendingMaterials) ?></h3>
                    <p>Pending Verification</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count(array_filter($pendingMaterials, function($m) { return $m['status'] === 'approved'; })) ?></h3>
                    <p>Approved</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count(array_filter($pendingMaterials, function($m) { return $m['status'] === 'rejected'; })) ?></h3>
                    <p>Rejected</p>
                </div>
            </div>
        </div>

        <!-- Pending Materials -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Pending Student Uploads</h2>
                <?php if (!empty($pendingMaterials)): ?>
                    <form method="POST" class="inline">
                        <input type="hidden" name="action" value="bulk_approve">
                        <?php foreach ($pendingMaterials as $material): ?>
                            <input type="hidden" name="material_ids[]" value="<?= $material['id'] ?>">
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-success" onclick="return confirm('Approve all pending materials?')">
                            <i class="fas fa-check-double mr-2"></i> Approve All
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($pendingMaterials)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-check-circle text-4xl mb-4 text-gray-300"></i>
                        <p>No pending materials for verification</p>
                        <p class="text-sm mt-2">All student uploads have been reviewed</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-6">
                        <?php foreach ($pendingMaterials as $material): ?>
                        <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex items-start space-x-4">
                                    <div class="flex-shrink-0 bg-yellow-100 p-3 rounded-full text-yellow-600">
                                        <i class="fas fa-<?= $material['file_type_icon'] ?> text-xl"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($material['title']) ?></h3>
                                        <p class="text-gray-600"><?= htmlspecialchars($material['description']) ?></p>
                                        <div class="flex items-center space-x-4 mt-2 text-sm text-gray-500">
                                            <span><i class="fas fa-user-graduate mr-1"></i> <?= htmlspecialchars($material['student_name']) ?></span>
                                            <span><i class="fas fa-book mr-1"></i> <?= htmlspecialchars($material['subject_name']) ?></span>
                                            <span><i class="fas fa-users mr-1"></i> <?= htmlspecialchars($material['class_name']) ?></span>
                                            <span><i class="fas fa-file mr-1"></i> <?= $materialService->formatFileSize($material['file_size']) ?></span>
                                            <span><i class="fas fa-calendar mr-1"></i> <?= date('M j, Y', strtotime($material['created_at'])) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex space-x-2">
                                    <a href="<?= $material['file_path'] ?>" class="btn btn-primary" target="_blank" download>
                                        <i class="fas fa-download mr-2"></i> Download
                                    </a>
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-center pt-4 border-t border-gray-200">
                                <div class="flex space-x-2">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="approve_material">
                                        <input type="hidden" name="material_id" value="<?= $material['id'] ?>">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-check mr-2"></i> Approve
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="reject_material">
                                        <input type="hidden" name="material_id" value="<?= $material['id'] ?>">
                                        <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to reject this material?')">
                                            <i class="fas fa-times mr-2"></i> Reject
                                        </button>
                                    </form>
                                </div>
                                <div class="text-sm text-yellow-600 font-medium">
                                    <i class="fas fa-clock mr-1"></i> Awaiting Verification
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include '../../src/views/teacher/footer.php'; ?>