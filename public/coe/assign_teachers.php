<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/ClassService.php';
require_once '../../src/services/SubjectService.php';
require_once '../../src/services/TeacherService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$classService = new ClassService($db);
$subjectService = new SubjectService($db);
$teacherService = new TeacherService($db);

$allClasses = $classService->getAllClasses();
$allSubjects = $subjectService->getAllSubjects();
$allTeachers = $teacherService->getAllTeachers();

$error = '';
$success = '';

// Get existing assignments
$existingAssignments = [];
try {
    $query = "SELECT cs.*, c.name as class_name, s.name as subject_name, u.full_name as teacher_name
             FROM class_subjects cs
             JOIN classes c ON cs.class_id = c.id
             JOIN subjects s ON cs.subject_id = s.id
             JOIN users u ON cs.teacher_id = u.id
             ORDER BY c.name, s.name";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $existingAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error getting existing assignments: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();

        // Clear existing assignments if requested
        if (isset($_POST['clear_assignments'])) {
            $clearQuery = "DELETE FROM class_subjects";
            $stmt = $db->prepare($clearQuery);
            $stmt->execute();
            $success = "All teacher assignments cleared successfully!";
        } else {
            // Process new assignments
            $assignments = $_POST['assignments'] ?? [];
            $assignmentsCreated = 0;

            foreach ($assignments as $assignment) {
                if (!empty($assignment['class_id']) && !empty($assignment['subject_id']) && !empty($assignment['teacher_id'])) {
                    $query = "INSERT INTO class_subjects (class_id, subject_id, teacher_id) 
                             VALUES (:class_id, :subject_id, :teacher_id)
                             ON DUPLICATE KEY UPDATE teacher_id = :teacher_id";
                    
                    $stmt = $db->prepare($query);
                    if ($stmt->execute([
                        ':class_id' => $assignment['class_id'],
                        ':subject_id' => $assignment['subject_id'],
                        ':teacher_id' => $assignment['teacher_id']
                    ])) {
                        $assignmentsCreated++;
                    }
                }
            }

            if ($assignmentsCreated > 0) {
                $success = "Successfully created/updated $assignmentsCreated teacher assignments!";
            } else {
                $error = "No valid assignments were created. Please check your inputs.";
            }
        }

        $db->commit();
        
        // Refresh existing assignments
        $stmt = $db->prepare($query);
        $stmt->execute();
        $existingAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        $db->rollBack();
        $error = $e->getMessage();
    }
}

$title = "Assign Teachers to Classes & Subjects";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Assign Teachers to Classes & Subjects</h1>
            <a href="create_exam.php" class="btn btn-primary">
                <i class="fas fa-arrow-left mr-2"></i> Back to Create Exam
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

        <!-- Existing Assignments -->
        <?php if (!empty($existingAssignments)): ?>
        <div class="card mb-6">
            <div class="card-header flex justify-between items-center">
                <h2 class="text-lg font-semibold">Current Teacher Assignments</h2>
                <form method="POST" class="inline">
                    <button type="submit" name="clear_assignments" value="1" 
                            class="btn bg-red-100 text-red-700 hover:bg-red-200 text-sm"
                            onclick="return confirm('Are you sure you want to clear all teacher assignments? This will remove all current assignments.')">
                        <i class="fas fa-trash mr-1"></i> Clear All Assignments
                    </button>
                </form>
            </div>
            <div class="card-body">
                <div class="overflow-x-auto">
                    <table class="table w-full">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th>Email</th>
                                <th>Assigned Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($existingAssignments as $assignment): ?>
                            <tr>
                                <td class="font-medium"><?= htmlspecialchars($assignment['class_name']) ?></td>
                                <td><?= htmlspecialchars($assignment['subject_name']) ?></td>
                                <td><?= htmlspecialchars($assignment['teacher_name']) ?></td>
                                <td class="text-sm text-gray-600">
                                    <?php 
                                    $teacher = array_filter($allTeachers, function($t) use ($assignment) {
                                        return $t['id'] == $assignment['teacher_id'];
                                    });
                                    $teacher = reset($teacher);
                                    echo htmlspecialchars($teacher['email'] ?? '');
                                    ?>
                                </td>
                                <td class="text-sm text-gray-500">
                                    <?= date('M j, Y', strtotime($assignment['created_at'])) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Assignment Form -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Assign Teachers</h2>
                <p class="text-sm text-gray-600 mt-1">Assign teachers to class-subject combinations. These assignments will be used for automatic exam distribution.</p>
            </div>
            <div class="card-body">
                <form method="POST" id="assignmentForm">
                    <div id="assignmentsContainer">
                        <div class="assignment-row border border-gray-200 rounded-lg p-4 mb-4 bg-white">
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Class *</label>
                                    <select name="assignments[0][class_id]" required 
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                        <option value="">Select Class</option>
                                        <?php foreach ($allClasses as $class): ?>
                                            <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Subject *</label>
                                    <select name="assignments[0][subject_id]" required 
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                        <option value="">Select Subject</option>
                                        <?php foreach ($allSubjects as $subject): ?>
                                            <option value="<?= $subject['id'] ?>"><?= htmlspecialchars($subject['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Teacher *</label>
                                    <select name="assignments[0][teacher_id]" required 
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                        <option value="">Select Teacher</option>
                                        <?php foreach ($allTeachers as $teacher): ?>
                                            <option value="<?= $teacher['id'] ?>">
                                                <?= htmlspecialchars($teacher['full_name']) ?> 
                                                (<?= htmlspecialchars($teacher['email']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="flex items-end">
                                    <button type="button" class="remove-assignment btn bg-red-100 text-red-700 hover:bg-red-200 w-full"
                                            onclick="this.closest('.assignment-row').remove(); updateAssignmentIndices();">
                                        <i class="fas fa-trash mr-1"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex space-x-4 mt-6">
                        <button type="button" id="addAssignment" class="btn bg-green-100 text-green-700 hover:bg-green-200">
                            <i class="fas fa-plus mr-2"></i> Add Another Assignment
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-2"></i> Save Assignments
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const assignmentsContainer = document.getElementById('assignmentsContainer');
    const addAssignmentBtn = document.getElementById('addAssignment');
    let assignmentCount = 1;

    // Add new assignment
    addAssignmentBtn.addEventListener('click', function() {
        const newAssignment = assignmentsContainer.firstElementChild.cloneNode(true);
        
        // Update all input names
        const inputs = newAssignment.querySelectorAll('select');
        inputs.forEach(input => {
            const name = input.getAttribute('name').replace(/\[\d+\]/, `[${assignmentCount}]`);
            input.setAttribute('name', name);
            input.value = ''; // Clear values
        });

        assignmentsContainer.appendChild(newAssignment);
        assignmentCount++;
    });

    // Update assignment indices when assignments are removed
    function updateAssignmentIndices() {
        const assignments = assignmentsContainer.querySelectorAll('.assignment-row');
        assignmentCount = 0;
        
        assignments.forEach((assignment, index) => {
            const inputs = assignment.querySelectorAll('select');
            inputs.forEach(input => {
                const name = input.getAttribute('name').replace(/\[\d+\]/, `[${index}]`);
                input.setAttribute('name', name);
            });
            assignmentCount++;
        });
    }

    // Form validation
    document.getElementById('assignmentForm').addEventListener('submit', function(e) {
        const assignments = assignmentsContainer.querySelectorAll('.assignment-row');
        let valid = true;

        assignments.forEach(assignment => {
            const classSelect = assignment.querySelector('select[name*="class_id"]');
            const subjectSelect = assignment.querySelector('select[name*="subject_id"]');
            const teacherSelect = assignment.querySelector('select[name*="teacher_id"]');

            if (!classSelect.value || !subjectSelect.value || !teacherSelect.value) {
                valid = false;
                assignment.style.borderColor = '#ef4444';
            } else {
                assignment.style.borderColor = '#e5e7eb';
            }
        });

        if (!valid) {
            e.preventDefault();
            alert('Please fill in all fields for each assignment.');
        }
    });
});
</script>

<?php include '../../src/views/coe/footer.php'; ?>