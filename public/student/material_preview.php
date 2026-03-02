<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/MaterialService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('student');

$db = (new Database())->getConnection();
$materialService = new MaterialService($db);

$materialId = $_GET['id'] ?? null;

if (!$materialId) {
    die("Material ID is required");
}

// Get material details
$material = $materialService->getMaterialById($materialId);

if (!$material) {
    die("Material not found");
}

// Check access permissions
if ($material['status'] !== 'approved') {
    die("You don't have permission to view this material");
}

$title = "Preview: " . htmlspecialchars($material['title']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-4">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($material['title']) ?></h1>
                <button onclick="window.close()" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-times mr-2"></i> Close
                </button>
            </div>
            
            <div class="mb-4">
                <div class="grid grid-cols-2 gap-4 text-sm text-gray-600">
                    <div>
                        <strong>Subject:</strong> <?= htmlspecialchars($material['subject_name'] ?? 'N/A') ?>
                    </div>
                    <div>
                        <strong>Class:</strong> <?= htmlspecialchars($material['class_name'] ?? 'N/A') ?>
                    </div>
                    <div>
                        <strong>File Type:</strong> <?= strtoupper($material['file_type']) ?>
                    </div>
                    <div>
                        <strong>File Size:</strong> <?= $materialService->formatFileSize($material['file_size']) ?>
                    </div>
                    <div>
                        <strong>Uploaded By:</strong> 
                        <?= $material['uploaded_by'] === 'teacher' ? 'Teacher' : 'Student' ?>
                    </div>
                    <div>
                        <strong>Upload Date:</strong> <?= date('M j, Y', strtotime($material['created_at'])) ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($material['description'])): ?>
            <div class="mb-6">
                <h3 class="font-semibold text-gray-700 mb-2">Description:</h3>
                <p class="text-gray-600"><?= htmlspecialchars($material['description']) ?></p>
            </div>
            <?php endif; ?>
            
            <div class="border rounded-lg p-4">
                <?php
                $filePath = $material['file_path'];
                $fileType = $material['file_type'];
                $fileName = basename($filePath);
                
                switch ($fileType) {
                    case 'pdf':
                        echo '<iframe src="' . $filePath . '" width="100%" height="600px" class="border-0"></iframe>';
                        break;
                        
                    case 'image':
                        echo '<img src="' . $filePath . '" alt="' . htmlspecialchars($material['title']) . '" class="max-w-full h-auto mx-auto">';
                        break;
                        
                    case 'video':
                        echo '<video controls width="100%" class="max-w-2xl mx-auto">
                                <source src="' . $filePath . '" type="video/mp4">
                                Your browser does not support the video tag.
                              </video>';
                        break;
                        
                    case 'audio':
                        echo '<audio controls class="w-full">
                                <source src="' . $filePath . '" type="audio/mpeg">
                                Your browser does not support the audio element.
                              </audio>';
                        break;
                        
                    default:
                        echo '<div class="text-center py-8">
                                <i class="fas fa-file text-4xl text-gray-300 mb-4"></i>
                                <p class="text-gray-500">Preview not available for this file type</p>
                                <p class="text-sm text-gray-400 mt-2">Please download the file to view it</p>
                                <a href="' . $filePath . '" download class="btn btn-primary mt-4">
                                    <i class="fas fa-download mr-2"></i> Download File
                                </a>
                              </div>';
                        break;
                }
                ?>
            </div>
            
            <div class="mt-6 flex justify-between">
                <a href="<?= $filePath ?>" download class="btn btn-primary">
                    <i class="fas fa-download mr-2"></i> Download
                </a>
                <button onclick="window.print()" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-print mr-2"></i> Print
                </button>
            </div>
        </div>
    </div>
</body>
</html>