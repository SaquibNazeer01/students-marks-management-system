<?php
// Set default title if not provided
$title = $title ?? 'Teacher Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> | SMSS</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="font-sans bg-gray-50">
    <div class="main-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <i class="fas fa-graduation-cap text-2xl mr-2"></i>
                <span class="text-xl font-bold">SMSS</span>
            </div>
            
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="enter_marks.php" class="<?= basename($_SERVER['PHP_SELF']) === 'enter_marks.php' ? 'active' : '' ?>">
                    <i class="fas fa-edit"></i>
                    <span>Enter Marks</span>
                </a>
                <a href="my_classes.php" class="<?= basename($_SERVER['PHP_SELF']) === 'my_classes.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>
                    <span>My Classes</span>
                </a>
                <a href="student_performance.php" class="<?= basename($_SERVER['PHP_SELF']) === 'student_performance.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Class Performance</span>
                </a>
                <a href="teaching_materials.php" class="<?= basename($_SERVER['PHP_SELF']) === 'teaching_materials.php' ? 'active' : '' ?>">
                    <i class="fas fa-book-open"></i>
                    <span>Teaching Materials</span>
                </a>
                <a href="attendance.php" class="<?= basename($_SERVER['PHP_SELF']) === 'attendance.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>
            </nav>
            
            <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-white border-opacity-20">
                <a href="../../logout.php" class="flex items-center text-white text-opacity-80 hover:text-opacity-100 px-4 py-2">
                    <i class="fas fa-sign-out-alt mr-3"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <div class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <div class="flex items-center">
                    <button id="sidebar-toggle" class="text-gray-500 focus:outline-none mr-4 md:hidden">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="text-lg font-semibold"><?= htmlspecialchars($title) ?></h1>
                </div>
                
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <button id="notifications-btn" class="p-1 rounded-full text-gray-500 hover:text-gray-700 focus:outline-none relative">
                            <i class="fas fa-bell"></i>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-4 w-4 flex items-center justify-center">3</span>
                        </button>
                        <div id="notifications-dropdown" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-lg shadow-xl py-1 z-50 border border-gray-200">
                            <div class="px-4 py-2 border-b border-gray-200">
                                <h3 class="text-sm font-medium text-gray-900">Notifications</h3>
                            </div>
                            <div class="divide-y divide-gray-200">
                                <a href="#" class="flex items-center px-4 py-3 hover:bg-gray-50">
                                    <div class="flex-shrink-0 bg-indigo-100 rounded-full p-2 text-indigo-600 mr-3">
                                        <i class="fas fa-check"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">New assignment submitted</p>
                                        <p class="text-xs text-gray-500">2 minutes ago</p>
                                    </div>
                                </a>
                                <a href="#" class="flex items-center px-4 py-3 hover:bg-gray-50">
                                    <div class="flex-shrink-0 bg-blue-100 rounded-full p-2 text-blue-600 mr-3">
                                        <i class="fas fa-info-circle"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">Staff meeting reminder</p>
                                        <p class="text-xs text-gray-500">1 hour ago</p>
                                    </div>
                                </a>
                            </div>
                            <div class="px-4 py-2 border-t border-gray-200">
                                <a href="#" class="text-xs font-medium text-primary hover:underline">View all notifications</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="relative">
                        <button id="user-menu-btn" class="flex items-center space-x-2 focus:outline-none">
                            <div class="h-8 w-8 rounded-full bg-indigo-500 flex items-center justify-center text-white">
                                <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                            </div>
                            <span class="hidden md:block text-sm font-medium"><?= htmlspecialchars($_SESSION['full_name']) ?></span>
                            <i class="fas fa-chevron-down text-xs text-gray-500 hidden md:block"></i>
                        </button>
                        <div id="user-menu-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl py-1 z-50 border border-gray-200">
                            <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fas fa-user mr-2"></i> Your Profile
                            </a>
                            <a href="change_password.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fas fa-key mr-2"></i> Change Password
                            </a>
                            <a href="settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fas fa-cog mr-2"></i> Settings
                            </a>
                            <a href="../../logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fas fa-sign-out-alt mr-2"></i> Sign out
                            </a>
                        </div>
                    </div>
                </div>
            </header>