<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/StudentService.php';
require_once '../../src/services/TimetableService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('student');

$db = (new Database())->getConnection();
$studentService = new StudentService($db);
$timetableService = new TimetableService($db);

// Get student data
$userId = $_SESSION['user_id'];
$student = $studentService->getStudentByUserId($userId);

if (!$student) {
    header('Location: login.php');
    exit();
}

// Try to get today's classes from database
$todaysClasses = $timetableService->getTodaysClassesForStudent($student['id']);
$nextClass = $timetableService->getNextClassForStudent($student['id']);

// If no classes found in database, use sample data for today
$usingSampleData = false;
if (empty($todaysClasses)) {
    $usingSampleData = true;
    $todaysClasses = $timetableService->getTodaysSampleClasses();
}

$title = "Class Timetable";
include '../../src/views/student/header.php';
?>

<main class="p-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Class Timetable</h1>
                <p class="text-gray-600">View your weekly class schedule - <?= htmlspecialchars($student['class_name'] ?? 'Your Class') ?></p>
            </div>
            <div class="flex space-x-3">
                <button onclick="window.print()" class="btn bg-blue-600 text-white hover:bg-blue-700">
                    <i class="fas fa-print mr-2"></i> Print
                </button>
                <a href="dashboard.php" class="btn bg-gray-200 hover:bg-gray-300">
                    <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                </a>
            </div>
        </div>

        <!-- Current Week Info & Today's Schedule -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Current Week Info -->
            <div class="card lg:col-span-2">
                <div class="card-body">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Week of <?= date('F j', strtotime('monday this week')) ?> - <?= date('j, Y', strtotime('friday this week')) ?></h3>
                            <p class="text-gray-600">Today: <?= date('l, F j, Y') ?></p>
                        </div>
                        <div class="flex items-center space-x-4 text-sm">
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 bg-blue-500 rounded"></div>
                                <span>Regular Class</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 bg-green-500 rounded"></div>
                                <span>Lab Session</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Next Class Card -->
            <div class="card">
                <div class="card-body">
                    <?php if ($nextClass): ?>
                        <div class="text-center">
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-clock text-green-600 text-xl"></i>
                            </div>
                            <h3 class="font-semibold text-gray-900">Next Class</h3>
                            <p class="text-sm text-gray-600 mt-1"><?= htmlspecialchars($nextClass['subject_name']) ?></p>
                            <p class="text-lg font-bold text-green-600 mt-1">
                                <?= date('g:i A', strtotime($nextClass['start_time'])) ?>
                            </p>
                            <p class="text-xs text-gray-500">with <?= htmlspecialchars($nextClass['teacher_name']) ?></p>
                        </div>
                    <?php else: ?>
                        <div class="text-center">
                            <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-check text-gray-400 text-xl"></i>
                            </div>
                            <h3 class="font-semibold text-gray-900">No More Classes</h3>
                            <p class="text-sm text-gray-600 mt-1">All classes completed for today</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Timetable -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Weekly Schedule</h2>
            </div>
            <div class="card-body p-0">
                <div class="overflow-x-auto">
                    <table class="timetable-table w-full">
                        <thead>
                            <tr>
                                <th class="timetable-time-header">Time</th>
                                <th class="timetable-day-header">Monday</th>
                                <th class="timetable-day-header">Tuesday</th>
                                <th class="timetable-day-header">Wednesday</th>
                                <th class="timetable-day-header">Thursday</th>
                                <th class="timetable-day-header">Friday</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Period 1: 9:00 - 10:00 -->
                            <tr class="timetable-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium">9:00 - 10:00</div>
                                    <div class="text-xs text-gray-500">Period 1</div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Mathematics</div>
                                        <div class="text-sm text-gray-600">Dr. Smith</div>
                                        <div class="text-xs text-gray-500">Room: B-201</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Physics</div>
                                        <div class="text-sm text-gray-600">Prof. Johnson</div>
                                        <div class="text-xs text-gray-500">Room: B-205</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Mathematics</div>
                                        <div class="text-sm text-gray-600">Dr. Smith</div>
                                        <div class="text-xs text-gray-500">Room: B-201</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Chemistry</div>
                                        <div class="text-sm text-gray-600">Dr. Wilson</div>
                                        <div class="text-xs text-gray-500">Room: B-203</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Physics</div>
                                        <div class="text-sm text-gray-600">Prof. Johnson</div>
                                        <div class="text-xs text-gray-500">Room: B-205</div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Period 2: 10:00 - 11:00 -->
                            <tr class="timetable-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium">10:00 - 11:00</div>
                                    <div class="text-xs text-gray-500">Period 2</div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class lab-class">
                                        <div class="font-medium">Physics Lab</div>
                                        <div class="text-sm text-gray-600">Prof. Johnson</div>
                                        <div class="text-xs text-gray-500">Lab: Physics-1</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Mathematics</div>
                                        <div class="text-sm text-gray-600">Dr. Smith</div>
                                        <div class="text-xs text-gray-500">Room: B-201</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class lab-class">
                                        <div class="font-medium">Chemistry Lab</div>
                                        <div class="text-sm text-gray-600">Dr. Wilson</div>
                                        <div class="text-xs text-gray-500">Lab: Chemistry-1</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Biology</div>
                                        <div class="text-sm text-gray-600">Dr. Brown</div>
                                        <div class="text-xs text-gray-500">Room: B-207</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Mathematics</div>
                                        <div class="text-sm text-gray-600">Dr. Smith</div>
                                        <div class="text-xs text-gray-500">Room: B-201</div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Break 1: 11:00 - 11:30 -->
                            <tr class="timetable-break-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium text-orange-600">11:00 - 11:30</div>
                                    <div class="text-xs text-orange-500">Break</div>
                                </td>
                                <td colspan="5" class="timetable-break-cell">
                                    <div class="flex items-center justify-center py-4">
                                        <i class="fas fa-coffee text-orange-500 mr-2"></i>
                                        <span class="font-medium text-orange-700">Break Time - 30 minutes</span>
                                    </div>
                                </td>
                            </tr>

                            <!-- Period 3: 11:30 - 12:30 -->
                            <tr class="timetable-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium">11:30 - 12:30</div>
                                    <div class="text-xs text-gray-500">Period 3</div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Computer Science</div>
                                        <div class="text-sm text-gray-600">Mr. Davis</div>
                                        <div class="text-xs text-gray-500">Room: C-101</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Biology</div>
                                        <div class="text-sm text-gray-600">Dr. Brown</div>
                                        <div class="text-xs text-gray-500">Room: B-207</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Computer Science</div>
                                        <div class="text-sm text-gray-600">Mr. Davis</div>
                                        <div class="text-xs text-gray-500">Room: C-101</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class lab-class">
                                        <div class="font-medium">Computer Lab</div>
                                        <div class="text-sm text-gray-600">Mr. Davis</div>
                                        <div class="text-xs text-gray-500">Lab: Computer-2</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class lab-class">
                                        <div class="font-medium">Biology Lab</div>
                                        <div class="text-sm text-gray-600">Dr. Brown</div>
                                        <div class="text-xs text-gray-500">Lab: Biology-1</div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Period 4: 12:30 - 1:30 -->
                            <tr class="timetable-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium">12:30 - 1:30</div>
                                    <div class="text-xs text-gray-500">Period 4</div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Chemistry</div>
                                        <div class="text-sm text-gray-600">Dr. Wilson</div>
                                        <div class="text-xs text-gray-500">Room: B-203</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Computer Science</div>
                                        <div class="text-sm text-gray-600">Mr. Davis</div>
                                        <div class="text-xs text-gray-500">Room: C-101</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Physics</div>
                                        <div class="text-sm text-gray-600">Prof. Johnson</div>
                                        <div class="text-xs text-gray-500">Room: B-205</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Mathematics</div>
                                        <div class="text-sm text-gray-600">Dr. Smith</div>
                                        <div class="text-xs text-gray-500">Room: B-201</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Biology</div>
                                        <div class="text-sm text-gray-600">Dr. Brown</div>
                                        <div class="text-xs text-gray-500">Room: B-207</div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Lunch Break: 1:30 - 2:30 -->
                            <tr class="timetable-lunch-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium text-red-600">1:30 - 2:30</div>
                                    <div class="text-xs text-red-500">Lunch</div>
                                </td>
                                <td colspan="5" class="timetable-lunch-cell">
                                    <div class="flex items-center justify-center py-4">
                                        <i class="fas fa-utensils text-red-500 mr-2"></i>
                                        <span class="font-medium text-red-700">Lunch Break - 1 hour</span>
                                    </div>
                                </td>
                            </tr>

                            <!-- Period 5: 2:30 - 3:30 -->
                            <tr class="timetable-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium">2:30 - 3:30</div>
                                    <div class="text-xs text-gray-500">Period 5</div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">English</div>
                                        <div class="text-sm text-gray-600">Ms. Garcia</div>
                                        <div class="text-xs text-gray-500">Room: A-101</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Social Studies</div>
                                        <div class="text-sm text-gray-600">Mr. Thompson</div>
                                        <div class="text-xs text-gray-500">Room: A-102</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">English</div>
                                        <div class="text-sm text-gray-600">Ms. Garcia</div>
                                        <div class="text-xs text-gray-500">Room: A-101</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Social Studies</div>
                                        <div class="text-sm text-gray-600">Mr. Thompson</div>
                                        <div class="text-xs text-gray-500">Room: A-102</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">English</div>
                                        <div class="text-sm text-gray-600">Ms. Garcia</div>
                                        <div class="text-xs text-gray-500">Room: A-101</div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Break 2: 3:30 - 4:00 -->
                            <tr class="timetable-break-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium text-orange-600">3:30 - 4:00</div>
                                    <div class="text-xs text-orange-500">Break</div>
                                </td>
                                <td colspan="5" class="timetable-break-cell">
                                    <div class="flex items-center justify-center py-4">
                                        <i class="fas fa-coffee text-orange-500 mr-2"></i>
                                        <span class="font-medium text-orange-700">Break Time - 30 minutes</span>
                                    </div>
                                </td>
                            </tr>

                            <!-- Period 6: 4:00 - 5:00 -->
                            <tr class="timetable-row">
                                <td class="timetable-time-cell">
                                    <div class="font-medium">4:00 - 5:00</div>
                                    <div class="text-xs text-gray-500">Period 6</div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Physical Education</div>
                                        <div class="text-sm text-gray-600">Coach Miller</div>
                                        <div class="text-xs text-gray-500">Ground</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Art & Craft</div>
                                        <div class="text-sm text-gray-600">Ms. Rodriguez</div>
                                        <div class="text-xs text-gray-500">Room: Art-1</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Physical Education</div>
                                        <div class="text-sm text-gray-600">Coach Miller</div>
                                        <div class="text-xs text-gray-500">Ground</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Art & Craft</div>
                                        <div class="text-sm text-gray-600">Ms. Rodriguez</div>
                                        <div class="text-xs text-gray-500">Room: Art-1</div>
                                    </div>
                                </td>
                                <td class="timetable-class-cell">
                                    <div class="timetable-class regular-class">
                                        <div class="font-medium">Club Activities</div>
                                        <div class="text-sm text-gray-600">Various Teachers</div>
                                        <div class="text-xs text-gray-500">Various Rooms</div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Additional Information -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
            <!-- Today's Classes -->
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Today's Classes (<?= date('l') ?>)</h2>
                </div>
                <div class="card-body">
                    <?php if (!empty($todaysClasses)): ?>
                        <div class="space-y-3">
                            <?php 
                            $currentTime = date('H:i:s');
                            foreach ($todaysClasses as $class): 
                                $isCurrentClass = $currentTime >= $class['start_time'] && $currentTime < $class['end_time'];
                                $isUpcoming = $currentTime < $class['start_time'];
                            ?>
                                <div class="flex items-center justify-between p-3 rounded-lg border <?= $isCurrentClass ? 'bg-blue-50 border-blue-200' : ($isUpcoming ? 'bg-gray-50 border-gray-200' : 'bg-green-50 border-green-200') ?>">
                                    <div class="flex items-center space-x-3">
                                        <?php if ($isCurrentClass): ?>
                                            <div class="w-3 h-3 bg-blue-500 rounded-full animate-pulse"></div>
                                        <?php elseif ($isUpcoming): ?>
                                            <div class="w-3 h-3 bg-gray-400 rounded-full"></div>
                                        <?php else: ?>
                                            <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="font-medium text-gray-900"><?= htmlspecialchars($class['subject_name']) ?></div>
                                            <div class="text-sm text-gray-600"><?= htmlspecialchars($class['teacher_name']) ?></div>
                                            <?php if ($class['room_number']): ?>
                                                <div class="text-xs text-gray-500">Room: <?= htmlspecialchars($class['room_number']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-medium <?= $isCurrentClass ? 'text-blue-600' : 'text-gray-600' ?>">
                                            <?= date('g:i A', strtotime($class['start_time'])) ?>
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            <?= $isCurrentClass ? 'Now' : ($isUpcoming ? 'Upcoming' : 'Completed') ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-gray-500">
                            <i class="fas fa-calendar-times text-2xl mb-2"></i>
                            <p>No classes scheduled for today</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Important Notes -->
            <div class="card">
                <div class="card-header">
                    <h2 class="text-lg font-semibold">Important Notes & Reminders</h2>
                </div>
                <div class="card-body">
                    <div class="space-y-3 text-sm">
                        <div class="flex items-start space-x-2 p-2 bg-blue-50 rounded-lg">
                            <i class="fas fa-flask text-blue-500 mt-0.5"></i>
                            <span><strong>Lab Sessions:</strong> Bring lab coat and safety goggles for Physics & Chemistry labs</span>
                        </div>
                        
                        <div class="flex items-start space-x-2 p-2 bg-green-50 rounded-lg">
                            <i class="fas fa-laptop text-green-500 mt-0.5"></i>
                            <span><strong>Computer Lab:</strong> Bring your own laptop if possible</span>
                        </div>
                        
                        <div class="flex items-start space-x-2 p-2 bg-yellow-50 rounded-lg">
                            <i class="fas fa-dumbbell text-yellow-500 mt-0.5"></i>
                            <span><strong>Physical Education:</strong> Wear sports uniform and proper shoes</span>
                        </div>
                        
                        <div class="flex items-start space-x-2 p-2 bg-purple-50 rounded-lg">
                            <i class="fas fa-palette text-purple-500 mt-0.5"></i>
                            <span><strong>Art Class:</strong> Bring art supplies and apron</span>
                        </div>
                        
                        <div class="flex items-start space-x-2 p-2 bg-red-50 rounded-lg">
                            <i class="fas fa-clock text-red-500 mt-0.5"></i>
                            <span><strong>Timing:</strong> Classes follow strict schedule. Be punctual.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.timetable-table {
    border-collapse: collapse;
    width: 100%;
    background: white;
}

.timetable-time-header {
    background: #4f46e5;
    color: white;
    padding: 12px 8px;
    text-align: center;
    font-weight: 600;
    border: 1px solid #e5e7eb;
    min-width: 100px;
}

.timetable-day-header {
    background: #4f46e5;
    color: white;
    padding: 12px 8px;
    text-align: center;
    font-weight: 600;
    border: 1px solid #e5e7eb;
    min-width: 180px;
}

.timetable-row {
    border-bottom: 1px solid #e5e7eb;
}

.timetable-break-row {
    background: #fff7ed;
    border-bottom: 1px solid #fed7aa;
}

.timetable-lunch-row {
    background: #fef2f2;
    border-bottom: 1px solid #fecaca;
}

.timetable-time-cell {
    background: #f8fafc;
    padding: 12px 8px;
    text-align: center;
    border: 1px solid #e5e7eb;
    font-weight: 500;
    min-width: 100px;
}

.timetable-class-cell {
    padding: 8px;
    border: 1px solid #e5e7eb;
    vertical-align: top;
    min-width: 180px;
}

.timetable-break-cell {
    background: #fff7ed;
    padding: 0;
    border: 1px solid #fed7aa;
    text-align: center;
}

.timetable-lunch-cell {
    background: #fef2f2;
    padding: 0;
    border: 1px solid #fecaca;
    text-align: center;
}

.timetable-class {
    padding: 12px;
    border-radius: 8px;
    transition: all 0.3s ease;
    height: 100%;
    min-height: 80px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.timetable-class:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.regular-class {
    background: #dbeafe;
    border-left: 4px solid #3b82f6;
}

.lab-class {
    background: #dcfce7;
    border-left: 4px solid #16a34a;
}

@media print {
    .btn {
        display: none;
    }
    
    .timetable-class:hover {
        transform: none;
        box-shadow: none;
    }
}

@media (max-width: 1024px) {
    .timetable-table {
        font-size: 0.875rem;
    }
    
    .timetable-class {
        padding: 8px;
        min-height: 70px;
    }
}
</style>

<script>
// Add current day highlighting
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().getDay(); // 0 = Sunday, 1 = Monday, etc.
    const dayHeaders = document.querySelectorAll('.timetable-day-header');
    
    // Adjust for Monday as first day (index 1)
    if (today >= 1 && today <= 5) {
        const todayIndex = today; // Monday = 1, Tuesday = 2, etc.
        if (dayHeaders[todayIndex]) {
            dayHeaders[todayIndex].style.background = '#10b981';
        }
    }
});

// Auto-refresh every minute to update current class status
setInterval(function() {
    location.reload();
}, 60000);
</script>

<?php include '../../src/views/student/footer.php'; ?>