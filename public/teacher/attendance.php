<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/TeacherService.php';
require_once '../../src/services/ClassService.php';
require_once '../../src/services/AttendanceService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('teacher');

$db = (new Database())->getConnection();
$teacherService = new TeacherService($db);
$classService = new ClassService($db);
$attendanceService = new AttendanceService($db);

$teacherId = $_SESSION['user_id'];
$classId = $_GET['class_id'] ?? null;
$subjectId = $_GET['subject_id'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');
$action = $_GET['action'] ?? '';

// Get teacher's classes and subjects
$teacherClasses = $teacherService->getTeacherClasses($teacherId);
$teacherSubjects = [];

if ($classId) {
    $teacherSubjects = $teacherService->getTeacherSubjects($teacherId, $classId);
}

$classDetails = null;
$classStudents = [];
$attendanceData = [];
$attendanceStats = [];

if ($classId && $subjectId) {
    $classDetails = $classService->getClassWithDetails($classId);
    $classStudents = $classService->getClassStudents($classId);
    $attendanceData = $attendanceService->getClassAttendance($classId, $subjectId, $date);
    $attendanceStats = $attendanceService->getAttendanceStats($classId, $subjectId, $date);
}

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendanceRecords = $_POST['attendance'] ?? [];
    $attendanceDate = $_POST['attendance_date'] ?? $date;
    $classId = $_POST['class_id'] ?? $classId;
    $subjectId = $_POST['subject_id'] ?? $subjectId;
    
    if (!empty($attendanceRecords) && $classId && $subjectId) {
        $successCount = 0;
        
        foreach ($attendanceRecords as $studentId => $status) {
            if ($attendanceService->markAttendance($studentId, $classId, $subjectId, $attendanceDate, $status, $teacherId)) {
                $successCount++;
            }
        }
        
        if ($successCount > 0) {
            $success = "Attendance marked successfully for {$successCount} students!";
            // Refresh data
            $attendanceData = $attendanceService->getClassAttendance($classId, $subjectId, $attendanceDate);
            $attendanceStats = $attendanceService->getAttendanceStats($classId, $subjectId, $attendanceDate);
        } else {
            $error = "Failed to save attendance. Please try again.";
        }
    }
}

// Handle bulk actions
if ($action === 'mark_all_present' && $classId && $subjectId) {
    $attendanceService->markAllPresent($classId, $subjectId, $date, $teacherId);
    $success = "All students marked as present!";
    $attendanceData = $attendanceService->getClassAttendance($classId, $subjectId, $date);
    $attendanceStats = $attendanceService->getAttendanceStats($classId, $subjectId, $date);
}

$title = "Attendance Management";
include_once '../../src/views/teacher/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Attendance Management</h1>
            <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
            </a>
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

        <!-- Class Selection and Date Picker -->
        <div class="card mb-6">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Select Class, Subject and Date</h2>
            </div>
            <div class="card-body">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>
                        <select name="class_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md" onchange="this.form.submit()">
                            <option value="">Choose a class</option>
                            <?php foreach ($teacherClasses as $class): ?>
                                <option value="<?= $class['id'] ?>" <?= $classId == $class['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($classId): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Subject</label>
                        <select name="subject_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md" onchange="this.form.submit()">
                            <option value="">Choose a subject</option>
                            <?php foreach ($teacherSubjects as $subject): ?>
                                <option value="<?= $subject['id'] ?>" <?= $subjectId == $subject['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['name']) ?> (<?= $subject['code'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Date</label>
                        <input type="date" name="date" value="<?= $date ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md"
                               max="<?= date('Y-m-d') ?>"
                               onchange="this.form.submit()">
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="btn btn-primary w-full">
                            <i class="fas fa-search mr-2"></i> Load Attendance
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($classId && $subjectId && $classDetails): ?>
            <!-- Attendance Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= $classDetails['student_count'] ?? 0 ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= $attendanceStats['present'] ?? 0 ?></h3>
                        <p>Present Today</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-user-times"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= $attendanceStats['absent'] ?? 0 ?></h3>
                        <p>Absent Today</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= $attendanceStats['attendance_rate'] ?? 0 ?>%</h3>
                        <p>Attendance Rate</p>
                    </div>
                </div>
            </div>

            <!-- Class and Subject Information -->
            <div class="card mb-6">
                <div class="card-body">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-lg font-semibold">
                                <?= htmlspecialchars($classDetails['name']) ?> - 
                                <?= htmlspecialchars($teacherSubjects[$subjectId]['name'] ?? 'Subject') ?>
                            </h3>
                            <p class="text-gray-600"><?= htmlspecialchars($classDetails['description'] ?? 'Class') ?></p>
                            <p class="text-sm text-gray-500">Date: <?= date('F j, Y', strtotime($date)) ?></p>
                        </div>
                        <div class="flex space-x-2">
                            <a href="?class_id=<?= $classId ?>&subject_id=<?= $subjectId ?>&date=<?= $date ?>&action=mark_all_present" 
                               class="btn bg-green-100 text-green-800 hover:bg-green-200">
                                <i class="fas fa-check-circle mr-2"></i> Mark All Present
                            </a>
                            <button onclick="printAttendanceSheet()" class="btn bg-blue-100 text-blue-800 hover:bg-blue-200">
                                <i class="fas fa-print mr-2"></i> Print Sheet
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Form -->
            <?php if (!empty($classStudents)): ?>
                <form method="POST" id="attendanceForm">
                    <input type="hidden" name="class_id" value="<?= $classId ?>">
                    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
                    <input type="hidden" name="attendance_date" value="<?= $date ?>">
                    
                    <div class="card">
                        <div class="card-header flex justify-between items-center">
                            <h2 class="text-lg font-semibold">Mark Attendance</h2>
                            <div class="flex items-center space-x-2">
                                <button type="button" onclick="selectAllPresent()" class="btn bg-gray-200 hover:bg-gray-300 text-sm">
                                    <i class="fas fa-check-double mr-1"></i> All Present
                                </button>
                                <button type="button" onclick="selectAllAbsent()" class="btn bg-gray-200 hover:bg-gray-300 text-sm">
                                    <i class="fas fa-times-circle mr-1"></i> All Absent
                                </button>
                                <button type="submit" class="btn btn-primary text-sm">
                                    <i class="fas fa-save mr-1"></i> Save Attendance
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="overflow-x-auto">
                                <table class="table w-full">
                                    <thead>
                                        <tr>
                                            <th class="w-12">#</th>
                                            <th>Student Name</th>
                                            <th>Roll Number</th>
                                            <th class="w-40">Attendance Status</th>
                                            <th class="w-32">Last Attendance</th>
                                            <th class="w-24">Overall %</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($classStudents as $index => $student): 
                                            $studentAttendance = $attendanceData[$student['id']] ?? ['status' => '', 'attendance_date' => ''];
                                            $overallPercentage = $attendanceService->getStudentAttendancePercentage($student['id'], $subjectId);
                                        ?>
                                            <tr>
                                                <td class="font-medium"><?= $index + 1 ?></td>
                                                <td>
                                                    <div class="flex items-center">
                                                        <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center mr-3">
                                                            <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                                                        </div>
                                                        <?= htmlspecialchars($student['full_name']) ?>
                                                    </div>
                                                </td>
                                                <td class="font-mono text-sm"><?= htmlspecialchars($student['roll_number']) ?></td>
                                                <td>
                                                    <div class="flex space-x-2">
                                                        <label class="attendance-option present">
                                                            <input type="radio" name="attendance[<?= $student['id'] ?>]" value="present" 
                                                                   <?= $studentAttendance['status'] === 'present' ? 'checked' : '' ?> required>
                                                            <span class="attendance-label">Present</span>
                                                        </label>
                                                        <label class="attendance-option absent">
                                                            <input type="radio" name="attendance[<?= $student['id'] ?>]" value="absent"
                                                                   <?= $studentAttendance['status'] === 'absent' ? 'checked' : '' ?>>
                                                            <span class="attendance-label">Absent</span>
                                                        </label>
                                                        <label class="attendance-option late">
                                                            <input type="radio" name="attendance[<?= $student['id'] ?>]" value="late"
                                                                   <?= $studentAttendance['status'] === 'late' ? 'checked' : '' ?>>
                                                            <span class="attendance-label">Late</span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-sm text-gray-600">
                                                        <?= !empty($studentAttendance['attendance_date']) ? date('M j', strtotime($studentAttendance['attendance_date'])) : 'Never' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="flex items-center">
                                                        <div class="w-full bg-gray-200 rounded-full h-2 mr-2">
                                                            <div class="bg-green-600 h-2 rounded-full" 
                                                                 style="width: <?= $overallPercentage ?>%"></div>
                                                        </div>
                                                        <span class="text-xs font-medium"><?= $overallPercentage ?>%</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Attendance Legend -->
                            <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                                <h3 class="font-semibold text-gray-900 mb-2">Attendance Codes</h3>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                                    <div class="flex items-center">
                                        <span class="w-3 h-3 bg-green-500 rounded-full mr-2"></span>
                                        <span class="font-medium text-green-700 mr-2">Present:</span>
                                        <span>Student attended the class</span>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="w-3 h-3 bg-red-500 rounded-full mr-2"></span>
                                        <span class="font-medium text-red-700 mr-2">Absent:</span>
                                        <span>Student did not attend</span>
                                    </div>
                                    <div class="flex items-center">
                                        <span class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></span>
                                        <span class="font-medium text-yellow-700 mr-2">Late:</span>
                                        <span>Student arrived late</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-8">
                        <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No students found in this class.</p>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($classId && !$subjectId): ?>
            <div class="card">
                <div class="card-body text-center py-8">
                    <i class="fas fa-book text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Please select a subject to mark attendance.</p>
                </div>
            </div>
        <?php elseif ($classId): ?>
            <div class="card">
                <div class="card-body text-center py-8">
                    <i class="fas fa-exclamation-triangle text-4xl text-yellow-300 mb-4"></i>
                    <p class="text-gray-500">Class or subject not found or you don't have access.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-12">
                    <i class="fas fa-calendar-check text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Attendance Management</h3>
                    <p class="text-gray-600">Select a class and subject to start marking attendance.</p>
                    <p class="text-sm text-gray-500 mt-2">Choose from your assigned classes above</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Keep the same CSS and JavaScript from your original file -->
<style>
.attendance-option {
    display: flex;
    align-items: center;
    padding: 0.5rem;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.attendance-option.present {
    background: #f0fdf4;
    color: #166534;
}

.attendance-option.present:hover, .attendance-option.present input:checked + .attendance-label {
    background: #dcfce7;
    border-color: #22c55e;
}

.attendance-option.absent {
    background: #fef2f2;
    color: #991b1b;
}

.attendance-option.absent:hover, .attendance-option.absent input:checked + .attendance-label {
    background: #fecaca;
    border-color: #ef4444;
}

.attendance-option.late {
    background: #fffbeb;
    color: #92400e;
}

.attendance-option.late:hover, .attendance-option.late input:checked + .attendance-label {
    background: #fef3c7;
    border-color: #f59e0b;
}

.attendance-option input[type="radio"] {
    display: none;
}

.attendance-label {
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
}

.attendance-option input:checked + .attendance-label {
    font-weight: 600;
}

.table th {
    background: #f8fafc;
    font-weight: 600;
    color: #374151;
    padding: 0.75rem;
    border-bottom: 1px solid #e5e7eb;
}

.table td {
    padding: 0.75rem;
    border-bottom: 1px solid #f3f4f6;
}

.table tr:hover {
    background: #f9fafb;
}
</style>

<script>
// Keep all the JavaScript functions from your original file
function selectAllPresent() {
    document.querySelectorAll('input[value="present"]').forEach(radio => {
        radio.checked = true;
    });
}

function selectAllAbsent() {
    document.querySelectorAll('input[value="absent"]').forEach(radio => {
        radio.checked = true;
    });
}

function printAttendanceSheet() {
    const className = document.querySelector('h3').textContent;
    const dateText = document.querySelector('p.text-sm').textContent;
    
    const printContent = `
        <div style="padding: 20px; font-family: Arial, sans-serif;">
            <h2 style="text-align: center; margin-bottom: 10px;">Attendance Sheet</h2>
            <h3 style="text-align: center; color: #666; margin-bottom: 20px;">
                ${className} - ${dateText}
            </h3>
            <table style="width: 100%; border-collapse: collapse; margin-top: 20px; border: 1px solid #ddd;">
                <thead>
                    <tr style="background-color: #f8f9fa;">
                        <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">#</th>
                        <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Student Name</th>
                        <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Roll Number</th>
                        <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Signature</th>
                        <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    ${Array.from(document.querySelectorAll('tbody tr')).map((row, index) => `
                        <tr>
                            <td style="border: 1px solid #ddd; padding: 8px;">${index + 1}</td>
                            <td style="border: 1px solid #ddd; padding: 8px;">${row.cells[1].textContent.trim()}</td>
                            <td style="border: 1px solid #ddd; padding: 8px;">${row.cells[2].textContent.trim()}</td>
                            <td style="border: 1px solid #ddd; padding: 8px; height: 30px;"></td>
                            <td style="border: 1px solid #ddd; padding: 8px;"></td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
            <div style="margin-top: 30px;">
                <div style="float: left; width: 50%;">
                    <p><strong>Teacher's Signature:</strong></p>
                    <div style="height: 50px; border-bottom: 1px solid #ddd; margin-top: 40px;"></div>
                </div>
                <div style="float: right; width: 50%;">
                    <p><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                </div>
                <div style="clear: both;"></div>
            </div>
        </div>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Attendance Sheet - ${className}</title>
                <style>
                    @media print {
                        body { margin: 0; }
                        table { width: 100%; font-size: 12px; }
                        h2 { font-size: 18px; }
                        h3 { font-size: 14px; }
                    }
                    body { font-family: Arial, sans-serif; }
                    table { border-collapse: collapse; width: 100%; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    th { background-color: #f8f9fa; }
                </style>
            </head>
            <body>${printContent}</body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}

// Auto-save functionality
let autoSaveTimer;
document.addEventListener('change', function(e) {
    if (e.target.type === 'radio' && e.target.name.startsWith('attendance')) {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(() => {
            document.getElementById('attendanceForm').dispatchEvent(new Event('submit', {cancelable: true}));
        }, 2000);
        
        // Show auto-save indicator
        showAutoSaveIndicator();
    }
});

function showAutoSaveIndicator() {
    let indicator = document.getElementById('autoSaveIndicator');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.id = 'autoSaveIndicator';
        indicator.className = 'fixed bottom-4 right-4 bg-blue-500 text-white px-4 py-2 rounded-lg shadow-lg z-50';
        document.body.appendChild(indicator);
    }
    indicator.textContent = 'Auto-saving...';
    indicator.style.display = 'block';
    
    setTimeout(() => {
        indicator.style.display = 'none';
    }, 1000);
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey || e.metaKey) {
        switch(e.key) {
            case 's':
                e.preventDefault();
                document.getElementById('attendanceForm').dispatchEvent(new Event('submit', {cancelable: true}));
                break;
            case 'p':
                e.preventDefault();
                printAttendanceSheet();
                break;
        }
    }
    
    // Number shortcuts for attendance (when focused on a row)
    if (e.target.type === 'radio') {
        const row = e.target.closest('tr');
        if (row) {
            switch(e.key) {
                case '1':
                    row.querySelector('input[value="present"]').checked = true;
                    e.preventDefault();
                    break;
                case '2':
                    row.querySelector('input[value="absent"]').checked = true;
                    e.preventDefault();
                    break;
                case '3':
                    row.querySelector('input[value="late"]').checked = true;
                    e.preventDefault();
                    break;
            }
        }
    }
});

// Quick navigation between rows using arrow keys
document.addEventListener('keydown', function(e) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        const currentRow = e.target.closest('tr');
        if (currentRow) {
            e.preventDefault();
            const allRows = Array.from(document.querySelectorAll('tbody tr'));
            const currentIndex = allRows.indexOf(currentRow);
            
            let nextRow;
            if (e.key === 'ArrowDown' && currentIndex < allRows.length - 1) {
                nextRow = allRows[currentIndex + 1];
            } else if (e.key === 'ArrowUp' && currentIndex > 0) {
                nextRow = allRows[currentIndex - 1];
            }
            
            if (nextRow) {
                const firstRadio = nextRow.querySelector('input[type="radio"]');
                if (firstRadio) {
                    firstRadio.focus();
                }
            }
        }
    }
});

document.addEventListener('DOMContentLoaded', function() {
    console.log('Attendance page loaded successfully');
    
    // Focus on first attendance radio button for quick navigation
    const firstRadio = document.querySelector('input[type="radio"]');
    if (firstRadio) {
        firstRadio.focus();
    }
    
    // Add confirmation for form submission
    document.getElementById('attendanceForm').addEventListener('submit', function(e) {
        const presentCount = document.querySelectorAll('input[value="present"]:checked').length;
        const totalCount = document.querySelectorAll('input[type="radio"]').length / 3;
        
        if (presentCount === 0) {
            if (!confirm('No students are marked as present. Are you sure you want to save?')) {
                e.preventDefault();
                return false;
            }
        }
        
        return true;
    });
});
</script>

<?php include_once '../../src/views/teacher/footer.php'; ?>