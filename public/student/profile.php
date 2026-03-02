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
$statistics = $studentService->getStudentStatistics($studentId);

$title = "My Profile";
include '../../src/views/student/header.php';
?>

<main class="p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">My Profile</h1>
                <p class="text-gray-600">Manage your personal information and academic details</p>
            </div>
            <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Profile Information -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Personal Information Card -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Personal Information</h2>
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                <p class="text-gray-900"><?= htmlspecialchars($student['full_name']) ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                <p class="text-gray-900"><?= htmlspecialchars($student['email']) ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Roll Number</label>
                                <p class="text-gray-900"><?= htmlspecialchars($student['roll_number']) ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                                <p class="text-gray-900"><?= htmlspecialchars($student['class_name']) ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Admission Date</label>
                                <p class="text-gray-900"><?= date('M j, Y', strtotime($student['admission_date'])) ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Student ID</label>
                                <p class="text-gray-900">#<?= $student['id'] ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academic Performance Card -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Academic Performance</h2>
                    </div>
                    <div class="card-body">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                            <div class="p-4 bg-blue-50 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600"><?= $statistics['overall_percentage'] ?>%</div>
                                <div class="text-sm text-blue-600">Overall</div>
                            </div>
                            <div class="p-4 bg-green-50 rounded-lg">
                                <div class="text-2xl font-bold text-green-600"><?= $statistics['class_rank'] ?></div>
                                <div class="text-sm text-green-600">Class Rank</div>
                            </div>
                            <div class="p-4 bg-purple-50 rounded-lg">
                                <div class="text-2xl font-bold text-purple-600"><?= $statistics['total_exams'] ?></div>
                                <div class="text-sm text-purple-600">Exams Taken</div>
                            </div>
                            <div class="p-4 bg-orange-50 rounded-lg">
                                <div class="text-2xl font-bold text-orange-600"><?= $statistics['passed_exams'] ?></div>
                                <div class="text-sm text-orange-600">Exams Passed</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions & Status -->
            <div class="space-y-6">
                <!-- Account Status -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Account Status</h2>
                    </div>
                    <div class="card-body">
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Account Status</span>
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Active</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Last Login</span>
                                <span class="text-sm text-gray-900"><?= date('M j, Y g:i A') ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Member Since</span>
                                <span class="text-sm text-gray-900"><?= date('M j, Y', strtotime($student['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Quick Actions</h2>
                    </div>
                    <div class="card-body space-y-2">
                        <a href="change_password.php" class="flex items-center p-3 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            <i class="fas fa-key mr-3 text-gray-400"></i>
                            Change Password
                        </a>
                        <a href="my_results.php" class="flex items-center p-3 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            <i class="fas fa-clipboard-list mr-3 text-gray-400"></i>
                            View All Results
                        </a>
                        <a href="exam_schedule.php" class="flex items-center p-3 text-sm text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
                            <i class="fas fa-calendar-alt mr-3 text-gray-400"></i>
                            Exam Schedule
                        </a>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-lg font-semibold">Need Help?</h2>
                    </div>
                    <div class="card-body">
                        <div class="space-y-2 text-sm">
                            <div class="flex items-center">
                                <i class="fas fa-envelope mr-2 text-gray-400"></i>
                                <span>student-support@school.com</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-phone mr-2 text-gray-400"></i>
                                <span>+1 (555) 123-4567</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-clock mr-2 text-gray-400"></i>
                                <span>Mon - Fri, 9:00 AM - 5:00 PM</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../../src/views/student/footer.php'; ?>