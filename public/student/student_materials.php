<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/StudentService.php';
require_once '../../src/services/MaterialService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('student');

$db = (new Database())->getConnection();
$studentService = new StudentService($db);
$materialService = new MaterialService($db);

$studentId = $_SESSION['user_id'];
$student = $studentService->getStudentByUserId($studentId);
$action = $_GET['action'] ?? '';
$materialId = $_GET['id'] ?? null;
$activeTab = $_GET['tab'] ?? 'materials';

// Handle material actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'upload_material':
            // Get teacher for the student's class
            $teacherQuery = "SELECT cs.teacher_id 
                           FROM class_subjects cs 
                           WHERE cs.class_id = :class_id 
                           AND cs.subject_id = :subject_id 
                           LIMIT 1";
            $teacherStmt = $db->prepare($teacherQuery);
            $teacherStmt->execute([
                ':class_id' => $_POST['class_id'],
                ':subject_id' => $_POST['subject_id']
            ]);
            $teacher = $teacherStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($teacher) {
                $materialData = [
                    'title' => $_POST['title'],
                    'description' => $_POST['description'],
                    'subject_id' => $_POST['subject_id'],
                    'class_id' => $_POST['class_id'],
                    'file_type' => $_POST['file_type'],
                    'teacher_id' => $teacher['teacher_id'],
                    'uploaded_by' => 'student',
                    'student_id' => $student['id'],
                    'status' => 'pending',
                    'material_type' => $_POST['material_type'] ?? 'study_material'
                ];
                
                // Handle file upload
                if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === 0) {
                    $uploadResult = $materialService->handleFileUpload($_FILES['material_file']);
                    if ($uploadResult['success']) {
                        $materialData['file_path'] = $uploadResult['file_path'];
                        $materialData['file_size'] = $_FILES['material_file']['size'];
                        
                        if ($materialService->createMaterial($materialData)) {
                            $success = "Material uploaded successfully! Waiting for teacher verification.";
                            $activeTab = 'my_uploads';
                        } else {
                            $error = "Failed to upload material.";
                        }
                    } else {
                        $error = $uploadResult['error'];
                    }
                }
            } else {
                $error = "No teacher found for the selected class and subject.";
            }
            break;
            
        case 'delete_material':
            // Students can only delete their own pending materials
            if ($materialService->deleteMaterial($materialId, $student['id'])) {
                $success = "Material deleted successfully!";
            } else {
                $error = "Failed to delete material. You can only delete your own pending materials.";
            }
            break;
    }
}

// Get student's materials
$studentMaterials = $materialService->getStudentMaterials($student['id']);
$studentUploads = array_filter($studentMaterials, function($material) use ($student) {
    return $material['student_id'] == $student['id'];
});

// Filter materials by type
$studyMaterials = array_filter($studentMaterials, function($material) {
    return ($material['material_type'] ?? 'study_material') === 'study_material';
});

$syllabusMaterials = array_filter($studentMaterials, function($material) {
    return ($material['material_type'] ?? 'study_material') === 'syllabus';
});

$questionBankMaterials = array_filter($studentMaterials, function($material) {
    return ($material['material_type'] ?? 'study_material') === 'question_bank';
});

// Get available classes and subjects for the student
$availableClasses = $studentService->getStudentClasses($student['id']);
$availableSubjects = $studentService->getStudentSubjects($student['id']);

$title = "Study Materials";
include '../../src/views/student/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Study Materials</h1>
            <div class="flex space-x-2">
                <button onclick="openUploadModal()" class="btn btn-primary">
                    <i class="fas fa-upload mr-2"></i> Share Material
                </button>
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
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($studyMaterials) ?></h3>
                    <p>Study Materials</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($syllabusMaterials) ?></h3>
                    <p>Syllabus</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-question-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($questionBankMaterials) ?></h3>
                    <p>Question Banks</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-upload"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($studentUploads) ?></h3>
                    <p>My Uploads</p>
                </div>
            </div>
        </div>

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
                    <button onclick="switchTab('my_uploads')" 
                            class="<?= $activeTab === 'my_uploads' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?> flex-1 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm text-center">
                        <i class="fas fa-upload mr-2"></i>My Uploads
                        <span class="ml-2 bg-gray-100 text-gray-900 py-0.5 px-2 rounded-full text-xs"><?= count($studentUploads) ?></span>
                    </button>
                </nav>
            </div>

            <!-- Study Materials Tab -->
            <div id="materials-tab" class="tab-content <?= $activeTab === 'materials' ? 'block' : 'hidden' ?> p-6">
                <?php if (empty($studyMaterials)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-book-open text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">No study materials available</p>
                        <p class="text-sm mt-2">Your teachers will upload study materials for your class</p>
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
                                    <?php if ($material['uploaded_by'] === 'student'): ?>
                                        <p class="material-card-uploader text-xs">By: <?= htmlspecialchars($material['uploaded_by_name'] ?? 'Student') ?></p>
                                    <?php else: ?>
                                        <p class="material-card-uploader text-xs">By: Teacher</p>
                                    <?php endif; ?>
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
                <?php if (empty($syllabusMaterials)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-graduation-cap text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">No syllabus available</p>
                        <p class="text-sm mt-2">Your teachers will upload syllabus for your classes</p>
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
                                    <?php if ($material['uploaded_by'] === 'student'): ?>
                                        <p class="material-card-uploader text-xs">By: <?= htmlspecialchars($material['uploaded_by_name'] ?? 'Student') ?></p>
                                    <?php else: ?>
                                        <p class="material-card-uploader text-xs">By: Teacher</p>
                                    <?php endif; ?>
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
                <?php if (empty($questionBankMaterials)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-question-circle text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">No question banks available</p>
                        <p class="text-sm mt-2">Your teachers will upload question papers and practice tests</p>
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
                                    <?php if ($material['uploaded_by'] === 'student'): ?>
                                        <p class="material-card-uploader text-xs">By: <?= htmlspecialchars($material['uploaded_by_name'] ?? 'Student') ?></p>
                                    <?php else: ?>
                                        <p class="material-card-uploader text-xs">By: Teacher</p>
                                    <?php endif; ?>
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

            <!-- My Uploads Tab -->
            <div id="my_uploads-tab" class="tab-content <?= $activeTab === 'my_uploads' ? 'block' : 'hidden' ?> p-6">
                <?php if (empty($studentUploads)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-upload text-4xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">No uploads yet</p>
                        <p class="text-sm mt-2">Share study materials with your class</p>
                        <button onclick="openUploadModal()" class="btn btn-primary mt-4">
                            <i class="fas fa-share mr-2"></i> Share Your First Material
                        </button>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($studentUploads as $material): ?>
                        <div class="material-card">
                            <div class="material-card-header <?= $material['status'] === 'pending' ? 'bg-yellow-500' : ($material['status'] === 'approved' ? 'bg-green-500' : 'bg-red-500') ?>">
                                <div class="material-card-icon">
                                    <i class="fas fa-<?= $material['file_type_icon'] ?>"></i>
                                </div>
                                <div class="material-card-info">
                                    <h3 class="material-card-title"><?= htmlspecialchars($material['title']) ?></h3>
                                    <p class="material-card-subtitle"><?= htmlspecialchars($material['class_name']) ?> • <?= htmlspecialchars($material['subject_name']) ?></p>
                                    <p class="material-card-type text-xs">Type: <?= ucfirst(str_replace('_', ' ', $material['material_type'] ?? 'study_material')) ?></p>
                                </div>
                            </div>
                            <div class="material-card-body">
                                <p class="material-card-description"><?= htmlspecialchars(substr($material['description'], 0, 100)) ?>...</p>
                                <div class="material-card-meta">
                                    <span class="material-card-size"><?= $materialService->formatFileSize($material['file_size']) ?></span>
                                    <span class="material-card-date"><?= date('M j, Y', strtotime($material['created_at'])) ?></span>
                                    <span class="px-2 py-1 rounded-full text-xs <?= $material['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($material['status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') ?>">
                                        <?= ucfirst($material['status']) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="material-card-actions">
                                <a href="<?= $material['file_path'] ?>" class="material-card-btn primary" target="_blank">
                                    <i class="fas fa-download"></i> Download
                                </a>
                                <button class="material-card-btn secondary" onclick="previewMaterial(<?= $material['id'] ?>)">
                                    <i class="fas fa-eye"></i> Preview
                                </button>
                                <?php if ($material['status'] === 'pending'): ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="delete_material">
                                        <input type="hidden" name="material_id" value="<?= $material['id'] ?>">
                                        <button type="submit" class="material-card-btn danger" onclick="return confirm('Are you sure you want to delete this material?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Upload Modal -->
<div id="uploadModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Share Study Material</h3>
            <button onclick="closeUploadModal()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="upload_material">
                <input type="hidden" name="material_type" id="materialType" value="study_material">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Material Type</label>
                    <select name="material_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md" id="materialTypeSelect" onchange="updateMaterialType()">
                        <option value="study_material">Study Material</option>
                        <option value="syllabus">Syllabus</option>
                        <option value="question_bank">Question Bank</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2" id="titleLabel">Material Title</label>
                    <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Enter material title" id="titleInput">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Class</label>
                        <select name="class_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Class</option>
                            <?php foreach ($availableClasses as $class): ?>
                                <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                        <select name="subject_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Subject</option>
                            <?php foreach ($availableSubjects as $subject): ?>
                                <option value="<?= $subject['id'] ?>"><?= htmlspecialchars($subject['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">File Type</label>
                    <select name="file_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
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
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Brief description of the material"></textarea>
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
                
                <div class="bg-blue-50 border border-blue-200 rounded-md p-3">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-500 mt-1 mr-2"></i>
                        <div>
                            <p class="text-sm text-blue-700 font-medium">Note</p>
                            <p class="text-xs text-blue-600">Your uploaded material will be reviewed by the teacher before it becomes visible to other students.</p>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-full" id="submitButton">
                    <i class="fas fa-share mr-2"></i> Share Material
                </button>
            </form>
        </div>
    </div>
</div>

<style>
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

.material-card-uploader {
    font-size: 0.75rem;
    opacity: 0.8;
}

.material-card-type {
    font-size: 0.75rem;
    opacity: 0.8;
    font-style: italic;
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
    align-items: center;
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
    border: none;
    cursor: pointer;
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

.material-card-btn.danger {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.material-card-btn.danger:hover {
    background: #fecaca;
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

function openUploadModal() {
    document.getElementById('uploadModal').classList.remove('hidden');
}

function closeUploadModal() {
    document.getElementById('uploadModal').classList.add('hidden');
}

function updateMaterialType() {
    const materialType = document.getElementById('materialTypeSelect').value;
    const materialTypeInput = document.getElementById('materialType');
    const titleInput = document.getElementById('titleInput');
    
    materialTypeInput.value = materialType;
    
    // Update placeholder based on material type
    switch(materialType) {
        case 'syllabus':
            titleInput.placeholder = 'e.g., Mathematics Syllabus 2024';
            break;
        case 'question_bank':
            titleInput.placeholder = 'e.g., Physics Mid-Term Questions';
            break;
        default:
            titleInput.placeholder = 'Enter material title';
    }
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

<?php include '../../src/views/student/footer.php'; ?>