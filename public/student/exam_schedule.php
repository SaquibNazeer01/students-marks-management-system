<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/StudentService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('student');

$db = (new Database())->getConnection();
$studentService = new StudentService($db);

// Get student data
$userId = $_SESSION['user_id'];
$student = $studentService->getStudentByUserId($userId);

if (!$student) {
    header('Location: login.php');
    exit();
}

$studentId = $student['id'];
$examData = $studentService->getExamSchedule($studentId);
$upcomingExams = $examData['upcoming'];
$completedExams = $examData['completed'];

$title = "Exam Schedule";
include '../../src/views/student/header.php';
?>

<main class="p-8">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Exam Schedule</h1>
                <p class="text-gray-600">View your upcoming and completed examination schedule</p>
            </div>
            <a href="student_dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <!-- Tabs -->
        <div class="mb-6">
            <div class="border-b border-gray-200">
                <nav class="-mb-px flex space-x-8">
                    <button id="upcoming-tab" class="tab-button active py-2 px-1 border-b-2 border-blue-500 font-medium text-sm text-blue-600">
                        <i class="fas fa-calendar-alt mr-2"></i>
                        Upcoming Exams
                        <span class="ml-2 bg-blue-100 text-blue-600 text-xs px-2 py-1 rounded-full">
                            <?= count($upcomingExams) ?>
                        </span>
                    </button>
                    <button id="completed-tab" class="tab-button py-2 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-check-circle mr-2"></i>
                        Completed Exams
                        <span class="ml-2 bg-gray-100 text-gray-600 text-xs px-2 py-1 rounded-full">
                            <?= count($completedExams) ?>
                        </span>
                    </button>
                </nav>
            </div>
        </div>

        <!-- Upcoming Exams Tab Content -->
        <div id="upcoming-content" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Upcoming Examinations</h2>
                    <p class="text-sm text-gray-600 mt-1">Scheduled exams that are yet to be conducted</p>
                </div>
                <div class="card-body">
                    <?php if (!empty($upcomingExams)): ?>
                        <div class="space-y-6">
                            <?php 
                            $currentDate = null;
                            foreach ($upcomingExams as $exam): 
                                $examDate = date('Y-m-d', strtotime($exam['exam_date']));
                                if ($examDate !== $currentDate):
                                    $currentDate = $examDate;
                            ?>
                                <div class="border-l-4 border-blue-500 pl-4 mb-4">
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        <?= date('l, F j, Y', strtotime($exam['exam_date'])) ?>
                                        <?php if ($examDate == date('Y-m-d')): ?>
                                            <span class="ml-2 bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">Today</span>
                                        <?php endif; ?>
                                    </h3>
                                </div>
                            <?php endif; ?>
                            
                            <div class="border border-gray-200 rounded-lg p-4 hover:border-blue-300 transition-colors duration-200 ml-4">
                                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <h3 class="text-lg font-semibold text-gray-900 mb-2">
                                                    <?= htmlspecialchars($exam['exam_name']) ?> - <?= htmlspecialchars($exam['subject_name']) ?>
                                                </h3>
                                                
                                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm text-gray-600">
                                                    <div class="flex items-center">
                                                        <i class="fas fa-clock mr-2 text-green-500"></i>
                                                        <span><?= $exam['start_time'] ?> - <?= $exam['end_time'] ?></span>
                                                    </div>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-door-open mr-2 text-purple-500"></i>
                                                        <span>Room: <?= htmlspecialchars($exam['room_number']) ?></span>
                                                    </div>
                                                    
                                                    <div class="flex items-center">
                                                        <i class="fas fa-book mr-2 text-blue-500"></i>
                                                        <span>Type: <?= ucfirst($exam['exam_type']) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-4 md:mt-0 flex flex-col items-end">
                                                <div class="text-right mb-2">
                                                    <div class="text-sm text-gray-500">Total Marks</div>
                                                    <div class="font-semibold text-gray-900"><?= $exam['total_marks'] ?></div>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-sm text-gray-500">Passing Marks</div>
                                                    <div class="font-semibold text-gray-900"><?= $exam['passing_marks'] ?></div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if ($exam['description']): ?>
                                        <div class="mt-3 p-3 bg-blue-50 rounded-lg">
                                            <p class="text-sm text-blue-800"><?= htmlspecialchars($exam['description']) ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">No Upcoming Exams</h3>
                            <p class="text-gray-600">There are no scheduled exams at the moment.</p>
                            <p class="text-sm text-gray-400 mt-2">Check back later for updates.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Completed Exams Tab Content -->
        <div id="completed-content" class="tab-content hidden">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Completed Examinations</h2>
                    <p class="text-sm text-gray-600 mt-1">Exams that have already been conducted</p>
                </div>
                <div class="card-body">
                    <?php if (!empty($completedExams)): ?>
                        <div class="space-y-6">
                            <?php 
                            $currentDate = null;
                            foreach ($completedExams as $exam): 
                                $examDate = date('Y-m-d', strtotime($exam['exam_date']));
                                if ($examDate !== $currentDate):
                                    $currentDate = $examDate;
                            ?>
                                <div class="border-l-4 border-gray-400 pl-4 mb-4">
                                    <h3 class="text-lg font-semibold text-gray-700">
                                        <?= date('l, F j, Y', strtotime($exam['exam_date'])) ?>
                                    </h3>
                                </div>
                            <?php endif; ?>
                            
                            <div class="border border-gray-200 rounded-lg p-4 bg-gray-50 ml-4">
                                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-start justify-between">
                                            <div>
                                                <h3 class="text-lg font-semibold text-gray-700 mb-2">
                                                    <?= htmlspecialchars($exam['exam_name']) ?> - <?= htmlspecialchars($exam['subject_name']) ?>
                                                    <span class="ml-2 bg-gray-200 text-gray-700 text-xs px-2 py-1 rounded-full">Completed</span>
                                                </h3>
                                                
                                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-sm text-gray-600">
                                                    <div class="flex items-center">
                                                        <i class="fas fa-clock mr-2 text-gray-500"></i>
                                                        <span><?= $exam['start_time'] ?> - <?= $exam['end_time'] ?></span>
                                                    </div>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-door-open mr-2 text-gray-500"></i>
                                                        <span>Room: <?= htmlspecialchars($exam['room_number']) ?></span>
                                                    </div>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-chalkboard-teacher mr-2 text-gray-500"></i>
                                                        <span>Teacher: <?= htmlspecialchars($exam['teacher_name']) ?></span>
                                                    </div>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-book mr-2 text-gray-500"></i>
                                                        <span>Type: <?= ucfirst($exam['exam_type']) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-4 md:mt-0 flex flex-col items-end">
                                                <div class="text-right mb-2">
                                                    <div class="text-sm text-gray-500">Total Marks</div>
                                                    <div class="font-semibold text-gray-700"><?= $exam['total_marks'] ?></div>
                                                </div>
                                                <div class="text-right">
                                                    <div class="text-sm text-gray-500">Passing Marks</div>
                                                    <div class="font-semibold text-gray-700"><?= $exam['passing_marks'] ?></div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if ($exam['description']): ?>
                                        <div class="mt-3 p-3 bg-gray-100 rounded-lg">
                                            <p class="text-sm text-gray-700"><?= htmlspecialchars($exam['description']) ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <i class="fas fa-calendar-check text-6xl text-gray-300 mb-4"></i>
                            <h3 class="text-lg font-semibold text-gray-900 mb-2">No Completed Exams</h3>
                            <p class="text-gray-600">No exams have been completed yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Important Notes -->
        <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">Important Notes</h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <ul class="list-disc list-inside space-y-1">
                            <li>Please arrive at the examination hall 15 minutes before the scheduled time</li>
                            <li>Carry your student ID card and necessary stationery</li>
                            <li>Electronic devices are not permitted in the examination hall</li>
                            <li>Contact your class teacher for any schedule changes</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const upcomingTab = document.getElementById('upcoming-tab');
    const completedTab = document.getElementById('completed-tab');
    const upcomingContent = document.getElementById('upcoming-content');
    const completedContent = document.getElementById('completed-content');

    function switchTab(activeTab, activeContent) {
        // Remove active state from all tabs
        document.querySelectorAll('.tab-button').forEach(tab => {
            tab.classList.remove('active', 'border-blue-500', 'text-blue-600');
            tab.classList.add('border-transparent', 'text-gray-500');
        });

        // Hide all content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.add('hidden');
        });

        // Activate selected tab
        activeTab.classList.add('active', 'border-blue-500', 'text-blue-600');
        activeTab.classList.remove('border-transparent', 'text-gray-500');
        
        // Show selected content
        activeContent.classList.remove('hidden');
    }

    upcomingTab.addEventListener('click', () => switchTab(upcomingTab, upcomingContent));
    completedTab.addEventListener('click', () => switchTab(completedTab, completedContent));
});
</script>

<?php include '../../src/views/student/footer.php'; ?>