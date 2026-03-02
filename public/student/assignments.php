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

$title = "Assignments";
include '../../src/views/student/header.php';
?>

<main class="p-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Assignments</h1>
                <p class="text-gray-600">View and submit your assignments</p>
            </div>
            <div class="flex space-x-3">
                <button class="btn bg-blue-600 text-white hover:bg-blue-700">
                    <i class="fas fa-sync-alt mr-2"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Assignment Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-tasks"></i>
                </div>
                <div class="stat-content">
                    <h3>8</h3>
                    <p>Total Assignments</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3>6</h3>
                    <p>Submitted</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>2</h3>
                    <p>Pending</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-content">
                    <h3>0</h3>
                    <p>Overdue</p>
                </div>
            </div>
        </div>

        <!-- Assignments List -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Current Assignments</h2>
                <div class="flex space-x-2">
                    <select class="text-sm border border-gray-300 rounded px-3 py-1">
                        <option>All Subjects</option>
                        <option>Mathematics</option>
                        <option>Physics</option>
                        <option>Chemistry</option>
                    </select>
                    <select class="text-sm border border-gray-300 rounded px-3 py-1">
                        <option>All Status</option>
                        <option>Pending</option>
                        <option>Submitted</option>
                        <option>Graded</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="overflow-x-auto">
                    <table class="table w-full">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Assignment</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Marks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="font-medium">Mathematics</td>
                                <td>
                                    <div class="font-medium">Algebra Problem Set #3</div>
                                    <div class="text-sm text-gray-500">Chapter 5: Quadratic Equations</div>
                                </td>
                                <td>
                                    <div class="font-medium">Dec 15, 2024</div>
                                    <div class="text-sm text-gray-500">3 days left</div>
                                </td>
                                <td>
                                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                        Pending
                                    </span>
                                </td>
                                <td>-</td>
                                <td>
                                    <button class="btn btn-primary btn-sm">
                                        <i class="fas fa-upload mr-1"></i> Submit
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="font-medium">Physics</td>
                                <td>
                                    <div class="font-medium">Lab Report - Optics</div>
                                    <div class="text-sm text-gray-500">Experiment: Refraction of Light</div>
                                </td>
                                <td>
                                    <div class="font-medium">Dec 18, 2024</div>
                                    <div class="text-sm text-gray-500">6 days left</div>
                                </td>
                                <td>
                                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                        Pending
                                    </span>
                                </td>
                                <td>-</td>
                                <td>
                                    <button class="btn btn-primary btn-sm">
                                        <i class="fas fa-upload mr-1"></i> Submit
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="font-medium">Chemistry</td>
                                <td>
                                    <div class="font-medium">Periodic Table Research</div>
                                    <div class="text-sm text-gray-500">Group 1 Elements Analysis</div>
                                </td>
                                <td>
                                    <div class="font-medium">Dec 10, 2024</div>
                                    <div class="text-sm text-gray-500 text-green-600">Submitted</div>
                                </td>
                                <td>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                        Submitted
                                    </span>
                                </td>
                                <td>-</td>
                                <td>
                                    <button class="btn bg-gray-200 btn-sm" disabled>
                                        <i class="fas fa-check mr-1"></i> Submitted
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td class="font-medium">Mathematics</td>
                                <td>
                                    <div class="font-medium">Calculus Assignment #2</div>
                                    <div class="text-sm text-gray-500">Integration Techniques</div>
                                </td>
                                <td>
                                    <div class="font-medium">Dec 5, 2024</div>
                                    <div class="text-sm text-gray-500">Graded</div>
                                </td>
                                <td>
                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                        Graded
                                    </span>
                                </td>
                                <td>
                                    <span class="font-semibold text-green-600">18/20</span>
                                </td>
                                <td>
                                    <button class="btn bg-purple-100 text-purple-800 btn-sm">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Feedback -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Recent Feedback</h2>
                </div>
                <div class="card-body">
                    <div class="space-y-4">
                        <div class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg">
                            <div class="flex-shrink-0 w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-medium text-gray-900">Mathematics Assignment #1</h3>
                                <p class="text-sm text-gray-600 mt-1">Excellent work on the derivative problems. Your understanding of chain rule is very good.</p>
                                <div class="flex items-center justify-between mt-2">
                                    <span class="text-xs text-gray-500">Dr. Smith • Dec 3, 2024</span>
                                    <span class="text-sm font-semibold text-green-600">18/20</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3 p-3 bg-gray-50 rounded-lg">
                            <div class="flex-shrink-0 w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center text-blue-600">
                                <i class="fas fa-comment"></i>
                            </div>
                            <div class="flex-1">
                                <h3 class="font-medium text-gray-900">Physics Lab Report</h3>
                                <p class="text-sm text-gray-600 mt-1">Good analysis but remember to include error calculations in future reports.</p>
                                <div class="flex items-center justify-between mt-2">
                                    <span class="text-xs text-gray-500">Prof. Johnson • Nov 28, 2024</span>
                                    <span class="text-sm font-semibold text-green-600">16/20</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Submission Guidelines</h2>
                </div>
                <div class="card-body">
                    <div class="space-y-3 text-sm text-gray-600">
                        <div class="flex items-start space-x-2">
                            <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                            <span>Submit assignments before the due date to avoid penalties</span>
                        </div>
                        <div class="flex items-start space-x-2">
                            <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                            <span>Only PDF, DOC, and DOCX files are accepted</span>
                        </div>
                        <div class="flex items-start space-x-2">
                            <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                            <span>Maximum file size: 10MB per assignment</span>
                        </div>
                        <div class="flex items-start space-x-2">
                            <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                            <span>Include your name and roll number in the document</span>
                        </div>
                        <div class="flex items-start space-x-2">
                            <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                            <span>Contact your teacher for technical issues</span>
                        </div>
                    </div>
                    <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                        <p class="text-sm text-blue-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            Need help with an assignment? Visit your teacher during office hours or send an email.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../../src/views/student/footer.php'; ?>