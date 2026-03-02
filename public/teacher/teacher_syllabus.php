<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/MaterialService.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$materialService = new MaterialService($db);

$teacherId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $materialData = [
        'title' => $_POST['title'],
        'description' => $_POST['description'],
        'subject_id' => $_POST['subject_id'],
        'class_id' => $_POST['class_id'],
        'file_type' => $_POST['file_type'],
        'teacher_id' => $teacherId,
        'uploaded_by' => 'teacher',
        'status' => 'approved',
        'material_type' => 'syllabus'
    ];
    
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === 0) {
        $uploadResult = $materialService->handleFileUpload($_FILES['material_file']);
        if ($uploadResult['success']) {
            $materialData['file_path'] = $uploadResult['file_path'];
            $materialData['file_size'] = $_FILES['material_file']['size'];
            
            if ($materialService->createMaterial($materialData)) {
                $success = "Syllabus uploaded successfully!";
            } else {
                $error = "Failed to upload syllabus.";
            }
        } else {
            $error = $uploadResult['error'];
        }
    }
}

$syllabusMaterials = $materialService->getMaterialsByType($teacherId, 'syllabus');
$teacherClasses = $teacherService->getTeacherClasses($teacherId);
$teacherSubjects = $teacherService->getTeacherSubjects($teacherId);

$title = "Syllabus Management";
include '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Syllabus Management</h1>
            <div class="flex space-x-2">
                <button onclick="openUploadModal()" class="btn btn-primary">
                    <i class="fas fa-upload mr-2"></i> Upload Syllabus
                </button>
                <a href="teaching_materials.php" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Materials
                </a>
            </div>
        </div>

        <!-- Syllabus Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($syllabusMaterials) ?></h3>
                    <p>Total Syllabus</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count(array_unique(array_column($syllabusMaterials, 'class_id'))) ?></h3>
                    <p>Classes Covered</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count(array_unique(array_column($syllabusMaterials, 'subject_id'))) ?></h3>
                    <p>Subjects Covered</p>
                </div>
            </div>
        </div>

        <!-- Syllabus Materials -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Syllabus Library</h2>
            </div>
            <div class="card-body">
                <?php if (empty($syllabusMaterials)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-book-open text-4xl mb-4 text-gray-300"></i>
                        <p>No syllabus uploaded yet</p>
                        <p class="text-sm mt-2">Upload syllabus for your classes and subjects</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($syllabusMaterials as $material): ?>
                        <div class="material-card">
                            <div class="material-card-header bg-blue-500">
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
                                    <span class="material-card-date"><?= date('M j', strtotime($material['created_at'])) ?></span>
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
    </div>
</main>

<!-- Upload Modal -->
<div id="uploadModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Upload Syllabus</h3>
            <button onclick="closeUploadModal()" class="modal-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Syllabus Title</label>
                    <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="e.g., Mathematics Syllabus 2024">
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
                    <select name="file_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="pdf">PDF Document</option>
                        <option value="document">Word Document</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="Brief description of the syllabus"></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload Syllabus File</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-md p-4 text-center">
                        <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 mb-2"></i>
                        <p class="text-sm text-gray-600">Upload syllabus document (PDF/DOC)</p>
                        <input type="file" name="material_file" required class="hidden" id="fileInput" onchange="updateFileName()" accept=".pdf,.doc,.docx">
                        <button type="button" onclick="document.getElementById('fileInput').click()" class="btn bg-gray-200 hover:bg-gray-300 mt-2">
                            <i class="fas fa-folder-open mr-2"></i> Choose File
                        </button>
                        <div id="fileName" class="text-xs text-gray-500 mt-2"></div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-full">
                    <i class="fas fa-upload mr-2"></i> Upload Syllabus
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function openUploadModal() {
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

document.getElementById('uploadModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeUploadModal();
    }
});
</script>

<?php include '../../src/views/teacher/footer.php'; ?>