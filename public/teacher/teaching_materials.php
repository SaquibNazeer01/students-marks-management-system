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
$activeTab = $_GET['tab'] ?? 'materials';

// Handle material actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $materialType = $_POST['material_type'] ?? 'study_material';
    
    switch ($action) {
        case 'upload_material':
            $materialData = [
                'title' => $_POST['title'],
                'description' => $_POST['description'],
                'subject_id' => $_POST['subject_id'],
                'class_id' => $_POST['class_id'],
                'file_type' => $_POST['file_type'],
                'teacher_id' => $teacherId,
                'uploaded_by' => 'teacher',
                'status' => 'approved',
                'material_type' => $materialType
            ];
            
            // Handle file upload
            if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === 0) {
                $uploadResult = $materialService->handleFileUpload($_FILES['material_file']);
                if ($uploadResult['success']) {
                    $materialData['file_path'] = $uploadResult['file_path'];
                    $materialData['file_size'] = $_FILES['material_file']['size'];
                    
                    if ($materialService->createMaterial($materialData)) {
                        $success = ucfirst(str_replace('_', ' ', $materialType)) . " uploaded successfully!";
                        $activeTab = $materialType === 'syllabus' ? 'syllabus' : ($materialType === 'question_bank' ? 'question_bank' : 'materials');
                    } else {
                        $error = "Failed to upload " . str_replace('_', ' ', $materialType) . ".";
                    }
                } else {
                    $error = $uploadResult['error'];
                }
            }
            break;
            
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
            
        case 'delete_material':
            if ($materialService->deleteMaterial($materialId, $teacherId)) {
                $success = "Material deleted successfully!";
            } else {
                $error = "Failed to delete material.";
            }
            break;
    }
}

// Get all materials data
$teacherMaterials = $materialService->getTeacherMaterials($teacherId);
$pendingMaterials = $materialService->getPendingMaterials($teacherId);
$syllabusMaterials = $materialService->getMaterialsByType($teacherId, 'syllabus');
$questionBankMaterials = $materialService->getMaterialsByType($teacherId, 'question_bank');
$studyMaterials = $materialService->getMaterialsByType($teacherId, 'study_material');

$teacherClasses = $teacherService->getTeacherClasses($teacherId);
$teacherSubjects = $teacherService->getTeacherSubjects($teacherId);
$materialStats = $materialService->getMaterialStatistics($teacherId);

$title = "Teaching Materials";
include '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Teaching Materials</h1>
            <div class="flex space-x-2">
                <button onclick="openUploadModal()" class="btn btn-primary">
                    <i class="fas fa-upload mr-2"></i> Upload Material
                </button>
                <?php if (!empty($pendingMaterials)): ?>
                    <a href="materials_verification.php" class="btn bg-yellow-500 hover:bg-yellow-600 text-white">
                        <i class="fas fa-clock mr-2"></i> Pending Verification (<?= count($pendingMaterials) ?>)
                    </a>
                <?php endif; ?>
                <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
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

        <!-- Materials Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-5 gap-6 mb-8">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-file"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $materialStats['total_materials'] ?? 0 ?></h3>
                    <p>Total Materials</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($studyMaterials) ?></h3>
                    <p>Study Materials</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($syllabusMaterials) ?></h3>
                    <p>Syllabus</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-question-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($questionBankMaterials) ?></h3>
                    <p>Question Banks</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon info">
                    <i class="fas fa-database"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $materialService->formatFileSize($materialStats['total_storage_used'] ?? 0) ?></h3>
                    <p>Storage Used</p>
                </div>
            </div>
        </div>

        <!-- Pending Materials Alert -->
        <?php if (!empty($pendingMaterials)): ?>
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-yellow-500 text-xl mr-3"></i>
                    <div>
                        <h3 class="font-semibold text-yellow-800">You have <?= count($pendingMaterials) ?> materials waiting for verification</h3>
                        <p class="text-yellow-700 text-sm">Students have uploaded materials that need your approval.</p>
                    </div>
                    <div class="ml-auto">
                        <a href="materials_verification.php" class="btn bg-yellow-500 hover:bg-yellow-600 text-white">
                            <i class="fas fa-check-circle mr-2"></i> Review Now
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tabs Navigation -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
            <div class="border-b border-gray-200">
                <nav class="flex -mb-px">
                    <button onclick="switchTab('materials')" 
                            class="<?= $activeTab === 'materials' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?> flex-1 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-center">
                        <i class="fas fa-book mr-2"></i>Study Materials
                        <span class="ml-2 bg-gray-100 text-gray-900 py-0.5 px-2 rounded-full text-xs"><?= count($studyMaterials) ?></span>
                    </button>
                    <button onclick="switchTab('syllabus')" 
                            class="<?= $activeTab === 'syllabus' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?> flex-1 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-center">
                        <i class="fas fa-graduation-cap mr-2"></i>Syllabus
                        <span class="ml-2 bg-gray-100 text-gray-900 py-0.5 px-2 rounded-full text-xs"><?= count($syllabusMaterials) ?></span>
                    </button>
                    <button onclick="switchTab('question_bank')" 
                            class="<?= $activeTab === 'question_bank' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?> flex-1 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-center">
                        <i class="fas fa-question-circle mr-2"></i>Question Bank
                        <span class="ml-2 bg-gray-100 text-gray-900 py-0.5 px-2 rounded-full text-xs"><?= count($questionBankMaterials) ?></span>
                    </button>
                </nav>
            </div>

            <!-- Study Materials Tab -->
            <div id="materials-tab" class="tab-content <?= $activeTab === 'materials' ? 'block' : 'hidden' ?> p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Study Materials</h2>
                    <button onclick="openUploadModal('study_material')" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus mr-2"></i> Add Study Material
                    </button>
                </div>

                <?php if (empty($studyMaterials)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-book-open text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">No study materials yet</p>
                        <p class="text-sm mt-2">Upload study materials for your classes</p>
                        <button onclick="openUploadModal('study_material')" class="btn btn-primary mt-4">
                            <i class="fas fa-upload mr-2"></i> Upload First Material
                        </button>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($studyMaterials as $material): ?>
                        <div class="material-card">
                            <div class="material-card-header bg-gradient-to-r from-blue-500 to-purple-600">
                                <div class="material-card-icon">
                                    <i class="fas fa-<?= $material['file_type_icon'] ?>"></i>
                                </div>
                                <div class="material-card-info">
                                    <h3 class="material-card-title"><?= htmlspecialchars($material['title']) ?></h3>
                                    <p class="material-card-subtitle"><?= htmlspecialchars($material['class_name']) ?> • <?= htmlspecialchars($material['subject_name']) ?></p>
                                </div>
                            </div>
                            <div class="material-card-body">
                                <p class="material-card-description"><?= htmlspecialchars(substr($material['description'], 0, 100)) ?>...</p>
                                <div class="material-card-meta">
                                    <span class="material-card-size"><?= $materialService->formatFileSize($material['file_size']) ?></span>
                                    <span class="material-card-date"><?= date('M j, Y', strtotime($material['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="material-card-actions">
                                <a href="<?= $material['file_path'] ?>" class="material-card-btn primary" target="_blank">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <button class="material-card-btn secondary" onclick="previewMaterial(<?= $material['id'] ?>)">
                                    <i class="fas fa-eye"></i> Preview
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Syllabus Tab -->
            <div id="syllabus-tab" class="tab-content <?= $activeTab === 'syllabus' ? 'block' : 'hidden' ?> p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Syllabus</h2>
                    <button onclick="openUploadModal('syllabus')" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus mr-2"></i> Add Syllabus
                    </button>
                </div>

                <?php if (empty($syllabusMaterials)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-graduation-cap text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">No syllabus uploaded yet</p>
                        <p class="text-sm mt-2">Upload syllabus for your classes and subjects</p>
                        <button onclick="openUploadModal('syllabus')" class="btn btn-primary mt-4">
                            <i class="fas fa-upload mr-2"></i> Upload First Syllabus
                        </button>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($syllabusMaterials as $material): ?>
                        <div class="material-card">
                            <div class="material-card-header bg-gradient-to-r from-green-500 to-teal-600">
                                <div class="material-card-icon">
                                    <i class="fas fa-<?= $material['file_type_icon'] ?>"></i>
                                </div>
                                <div class="material-card-info">
                                    <h3 class="material-card-title"><?= htmlspecialchars($material['title']) ?></h3>
                                    <p class="material-card-subtitle"><?= htmlspecialchars($material['class_name']) ?> • <?= htmlspecialchars($material['subject_name']) ?></p>
                                </div>
                            </div>
                            <div class="material-card-body">
                                <p class="material-card-description"><?= htmlspecialchars(substr($material['description'], 0, 100)) ?>...</p>
                                <div class="material-card-meta">
                                    <span class="material-card-size"><?= $materialService->formatFileSize($material['file_size']) ?></span>
                                    <span class="material-card-date"><?= date('M j, Y', strtotime($material['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="material-card-actions">
                                <a href="<?= $material['file_path'] ?>" class="material-card-btn primary" target="_blank">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <button class="material-card-btn secondary" onclick="previewMaterial(<?= $material['id'] ?>)">
                                    <i class="fas fa-eye"></i> Preview
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Question Bank Tab -->
            <div id="question_bank-tab" class="tab-content <?= $activeTab === 'question_bank' ? 'block' : 'hidden' ?> p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Question Bank</h2>
                    <button onclick="openUploadModal('question_bank')" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus mr-2"></i> Add Questions
                    </button>
                </div>

                <?php if (empty($questionBankMaterials)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-question-circle text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">No question banks yet</p>
                        <p class="text-sm mt-2">Upload question papers and practice tests</p>
                        <button onclick="openUploadModal('question_bank')" class="btn btn-primary mt-4">
                            <i class="fas fa-upload mr-2"></i> Upload First Question Bank
                        </button>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($questionBankMaterials as $material): ?>
                        <div class="material-card">
                            <div class="material-card-header bg-gradient-to-r from-orange-500 to-red-600">
                                <div class="material-card-icon">
                                    <i class="fas fa-<?= $material['file_type_icon'] ?>"></i>
                                </div>
                                <div class="material-card-info">
                                    <h3 class="material-card-title"><?= htmlspecialchars($material['title']) ?></h3>
                                    <p class="material-card-subtitle"><?= htmlspecialchars($material['class_name']) ?> • <?= htmlspecialchars($material['subject_name']) ?></p>
                                </div>
                            </div>
                            <div class="material-card-body">
                                <p class="material-card-description"><?= htmlspecialchars(substr($material['description'], 0, 100)) ?>...</p>
                                <div class="material-card-meta">
                                    <span class="material-card-size"><?= $materialService->formatFileSize($material['file_size']) ?></span>
                                    <span class="material-card-date"><?= date('M j, Y', strtotime($material['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="material-card-actions">
                                <a href="<?= $material['file_path'] ?>" class="material-card-btn primary" target="_blank">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <button class="material-card-btn secondary" onclick="previewMaterial(<?= $material['id'] ?>)">
                                    <i class="fas fa-eye"></i> Preview
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Student Uploads -->
        <?php if (!empty(array_slice($teacherMaterials, 0, 3))): ?>
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Recent Activity</h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <?php foreach (array_slice($teacherMaterials, 0, 3) as $material): ?>
                        <?php if ($material['uploaded_by'] === 'student'): ?>
                        <div class="material-item">
                            <div class="material-icon">
                                <i class="fas fa-<?= $material['file_type_icon'] ?> text-<?= $material['file_type_color'] ?>"></i>
                            </div>
                            <div class="material-info">
                                <div class="flex items-center space-x-2 mb-1">
                                    <h3 class="material-title"><?= htmlspecialchars($material['title']) ?></h3>
                                    <span class="px-2 py-1 rounded-full text-xs <?= $material['status_color'] ?>">
                                        <?= ucfirst($material['status']) ?>
                                    </span>
                                </div>
                                <p class="material-description"><?= htmlspecialchars($material['description']) ?></p>
                                <div class="material-meta">
                                    <span class="material-class"><?= htmlspecialchars($material['class_name']) ?></span>
                                    <span class="material-subject"><?= htmlspecialchars($material['subject_name']) ?></span>
                                    <span class="material-uploader">By: <?= htmlspecialchars($material['student_name'] ?? 'Student') ?></span>
                                    <span class="material-date"><?= date('M j, Y', strtotime($material['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="material-actions">
                                <a href="<?= $material['file_path'] ?>" class="btn-action download" target="_blank" title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                                <button class="btn-action preview" onclick="previewMaterial(<?= $material['id'] ?>)" title="Preview">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($material['status'] === 'pending'): ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="approve_material">
                                        <input type="hidden" name="material_id" value="<?= $material['id'] ?>">
                                        <button type="submit" class="btn-action approve" title="Approve">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="reject_material">
                                        <input type="hidden" name="material_id" value="<?= $material['id'] ?>">
                                        <button type="submit" class="btn-action reject" title="Reject">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Upload Modal -->
<div id="uploadModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Upload Material</h3>
            <button onclick="closeUploadModal()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="upload_material">
                <input type="hidden" name="material_type" id="materialType" value="study_material">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2" id="titleLabel">Material Title</label>
                    <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Enter title">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Class</label>
                        <select name="class_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Class</option>
                            <?php foreach ($teacherClasses as $class): ?>
                                <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                        <select name="subject_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Subject</option>
                            <?php foreach ($teacherSubjects as $subject): ?>
                                <option value="<?= $subject['id'] ?>"><?= htmlspecialchars($subject['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">File Type</label>
                    <select name="file_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md" id="fileTypeSelect">
                        <option value="">Select File Type</option>
                        <option value="pdf">PDF Document</option>
                        <option value="video">Video</option>
                        <option value="presentation">Presentation</option>
                        <option value="document">Word Document</option>
                        <option value="image">Image</option>
                        <option value="audio">Audio</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2" id="descriptionLabel">Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Brief description"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2" id="fileLabel">Upload File</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-md p-4 text-center">
                        <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                        <p class="text-sm text-gray-600" id="fileHelpText">Drag and drop files here or click to browse</p>
                        <input type="file" name="material_file" required class="hidden" id="fileInput" onchange="updateFileName()">
                        <button type="button" onclick="document.getElementById('fileInput').click()" class="btn bg-gray-200 hover:bg-gray-300 mt-2">
                            <i class="fas fa-folder-open mr-2"></i> Choose File
                        </button>
                        <div id="fileName" class="text-xs text-gray-500 mt-2"></div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-full" id="submitButton">
                    <i class="fas fa-upload mr-2"></i> Upload
                </button>
            </form>
        </div>
    </div>
</div>

<style>
.material-item {
    display: flex;
    align-items: center;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}

.material-item:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

.material-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-size: 1.25rem;
}

.material-info {
    flex: 1;
}

.material-title {
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.25rem;
}

.material-description {
    font-size: 0.875rem;
    color: #6b7280;
    margin-bottom: 0.5rem;
}

.material-meta {
    display: flex;
    gap: 1rem;
    font-size: 0.75rem;
    color: #9ca3af;
}

.material-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-action {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-action.download {
    background: #dbeafe;
    color: #1d4ed8;
}

.btn-action.download:hover {
    background: #bfdbfe;
}

.btn-action.preview {
    background: #f0fdf4;
    color: #16a34a;
}

.btn-action.preview:hover {
    background: #dcfce7;
}

.btn-action.approve {
    background: #f0fdf4;
    color: #16a34a;
}

.btn-action.approve:hover {
    background: #dcfce7;
}

.btn-action.reject {
    background: #fef2f2;
    color: #dc2626;
}

.btn-action.reject:hover {
    background: #fecaca;
}

.material-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    transition: all 0.3s ease;
}

.material-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

.material-card-header {
    padding: 1.5rem;
    color: white;
    display: flex;
    align-items: center;
}

.material-card-icon {
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    font-size: 1.25rem;
}

.material-card-info {
    flex: 1;
}

.material-card-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.material-card-subtitle {
    font-size: 0.875rem;
    opacity: 0.9;
}

.material-card-body {
    padding: 1rem 1.5rem;
}

.material-card-description {
    color: #6b7280;
    font-size: 0.875rem;
    margin-bottom: 1rem;
}

.material-card-meta {
    display: flex;
    justify-content: space-between;
    font-size: 0.75rem;
    color: #9ca3af;
}

.material-card-actions {
    padding: 1rem 1.5rem;
    display: flex;
    gap: 0.5rem;
    border-top: 1px solid #e5e7eb;
}

.material-card-btn {
    flex: 1;
    padding: 0.5rem;
    text-align: center;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.875rem;
    transition: all 0.3s ease;
}

.material-card-btn.primary {
    background: #6366f1;
    color: white;
}

.material-card-btn.primary:hover {
    background: #4f46e5;
}

.material-card-btn.secondary {
    background: #f3f4f6;
    color: #374151;
    border: 1px solid #e5e7eb;
}

.material-card-btn.secondary:hover {
    background: #e5e7eb;
}

/* Modal Styles */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal.hidden {
    display: none;
}

.modal-content {
    background: white;
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 1.25rem;
    font-weight: 600;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.25rem;
    cursor: pointer;
    color: #6b7280;
}

.modal-close:hover {
    color: #374151;
}

.modal-body {
    padding: 1.5rem;
}

.tab-content {
    display: none;
}

.tab-content.block {
    display: block;
}
</style>

<script>
let currentMaterialType = 'study_material';

function switchTab(tabName) {
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
        tab.classList.remove('block');
    });
    
    // Show selected tab content
    document.getElementById(tabName + '-tab').classList.remove('hidden');
    document.getElementById(tabName + '-tab').classList.add('block');
    
    // Update URL without reloading page
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.pushState({}, '', url);
}

function openUploadModal(materialType = 'study_material') {
    currentMaterialType = materialType;
    
    // Update modal content based on material type
    const modalTitle = document.getElementById('modalTitle');
    const titleLabel = document.getElementById('titleLabel');
    const descriptionLabel = document.getElementById('descriptionLabel');
    const fileLabel = document.getElementById('fileLabel');
    const fileHelpText = document.getElementById('fileHelpText');
    const submitButton = document.getElementById('submitButton');
    const materialTypeInput = document.getElementById('materialType');
    
    materialTypeInput.value = materialType;
    
    switch(materialType) {
        case 'syllabus':
            modalTitle.textContent = 'Upload Syllabus';
            titleLabel.textContent = 'Syllabus Title';
            descriptionLabel.textContent = 'Syllabus Description';
            fileLabel.textContent = 'Upload Syllabus File';
            fileHelpText.textContent = 'Upload syllabus document (PDF/DOC)';
            submitButton.innerHTML = '<i class="fas fa-upload mr-2"></i> Upload Syllabus';
            break;
        case 'question_bank':
            modalTitle.textContent = 'Upload Question Bank';
            titleLabel.textContent = 'Question Bank Title';
            descriptionLabel.textContent = 'Question Bank Description';
            fileLabel.textContent = 'Upload Question Bank File';
            fileHelpText.textContent = 'Upload question papers or practice tests';
            submitButton.innerHTML = '<i class="fas fa-upload mr-2"></i> Upload Question Bank';
            break;
        default:
            modalTitle.textContent = 'Upload Study Material';
            titleLabel.textContent = 'Material Title';
            descriptionLabel.textContent = 'Description';
            fileLabel.textContent = 'Upload File';
            fileHelpText.textContent = 'Drag and drop files here or click to browse';
            submitButton.innerHTML = '<i class="fas fa-upload mr-2"></i> Upload Material';
    }
    
    document.getElementById('uploadModal').classList.remove('hidden');
}

function closeUploadModal() {
    document.getElementById('uploadModal').classList.add('hidden');
}

function updateFileName() {
    const fileInput = document.getElementById('fileInput');
    const fileName = document.getElementById('fileName');
    
    if (fileInput.files.length > 0) {
        fileName.textContent = 'Selected: ' + fileInput.files[0].name;
    } else {
        fileName.textContent = '';
    }
}

function previewMaterial(materialId) {
    window.open('material_preview.php?id=' + materialId, 'materialPreview', 'width=1000,height=700,scrollbars=yes');
}

function deleteMaterial(materialId) {
    if (confirm('Are you sure you want to delete this material?')) {
        window.location.href = 'teaching_materials.php?action=delete&id=' + materialId;
    }
}

// Handle quick upload form
document.getElementById('uploadModal').addEventListener('submit', function(e) {
    const fileInput = document.getElementById('fileInput');
    
    if (fileInput.files.length === 0) {
        e.preventDefault();
        alert('Please select a file to upload');
        return;
    }
});

// Close modal when clicking outside
document.getElementById('uploadModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeUploadModal();
    }
});

// Initialize tab on page load
document.addEventListener('DOMContentLoaded', function() {
    const activeTab = '<?= $activeTab ?>';
    if (activeTab) {
        switchTab(activeTab);
    }
});
</script>

<?php include '../../src/views/teacher/footer.php'; ?>