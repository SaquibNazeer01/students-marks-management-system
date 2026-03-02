<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/UserService.php';
require_once '../../src/services/ClassService.php';

// Check authentication and role
require_once '../../src/middleware/auth.php';
require_once '../../src/middleware/role.php';

authMiddleware();
roleMiddleware('coe');

$db = (new Database())->getConnection();
$userService = new UserService($db);
$classService = new ClassService($db);

// Handle user actions
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = $_POST['user_id'] ?? null;
    
    switch ($action) {
        case 'activate':
            if ($userService->updateUserStatus($userId, 'active')) {
                $success = "User activated successfully";
            } else {
                $error = "Failed to activate user";
            }
            break;
            
        case 'deactivate':
            if ($userService->updateUserStatus($userId, 'inactive')) {
                $success = "User deactivated successfully";
            } else {
                $error = "Failed to deactivate user";
            }
            break;
            
        case 'reset_password':
            if ($userService->resetPassword($userId)) {
                $success = "Password reset successfully. User will need to set a new password on next login.";
            } else {
                $error = "Failed to reset password";
            }
            break;
            
        case 'change_role':
            $newRole = $_POST['new_role'] ?? '';
            if ($userService->updateUserRole($userId, $newRole)) {
                $success = "User role updated successfully";
            } else {
                $error = "Failed to update user role";
            }
            break;
            
        case 'create_user':
            $userData = [
                'username' => $_POST['username'],
                'password' => $_POST['password'],
                'role' => $_POST['role'],
                'email' => $_POST['email'],
                'full_name' => $_POST['full_name']
            ];
            
            if ($userService->createUser($userData)) {
                $success = "User created successfully";
            } else {
                $error = "Failed to create user";
            }
            break;
    }
}

// Get all users with additional information
$users = $userService->getAllUsersWithDetails();
$userStats = $userService->getUserStatistics();
$classes = $classService->getAllClasses();

$title = "User Management";
include '../../src/views/coe/header.php';
?>

<main class="p-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">User Management</h1>
        <p class="text-gray-600">Manage system users, roles, and permissions</p>
    </div>

    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= $success ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <!-- User Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <h3><?= $userStats['total_users'] ?></h3>
                <p>Total Users</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stat-content">
                <h3><?= $userStats['total_teachers'] ?></h3>
                <p>Teachers</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-content">
                <h3><?= $userStats['total_students'] ?></h3>
                <p>Students</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon danger">
                <i class="fas fa-user-cog"></i>
            </div>
            <div class="stat-content">
                <h3><?= $userStats['total_admins'] ?></h3>
                <p>Administrators</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Create New User Form -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Create New User</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="create_user">
                    
                    <div class="form-group">
                        <label for="full_name" class="block text-gray-700 font-medium mb-2">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    </div>
                    
                    <div class="form-group">
                        <label for="username" class="block text-gray-700 font-medium mb-2">Username *</label>
                        <input type="text" id="username" name="username" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="block text-gray-700 font-medium mb-2">Email</label>
                        <input type="email" id="email" name="email" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="block text-gray-700 font-medium mb-2">Password *</label>
                        <input type="password" id="password" name="password" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    </div>
                    
                    <div class="form-group">
                        <label for="role" class="block text-gray-700 font-medium mb-2">Role *</label>
                        <select id="role" name="role" required 
                                class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Select Role</option>
                            <option value="student">Student</option>
                            <option value="teacher">Teacher</option>
                            <option value="coe">COE</option>
                        </select>
                    </div>
                    
                    <div id="studentFields" class="hidden">
                        <div class="form-group">
                            <label for="class_id" class="block text-gray-700 font-medium mb-2">Class</label>
                            <select id="class_id" name="class_id" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md">
                                <option value="">Select Class</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class['id'] ?>"><?= htmlspecialchars($class['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="roll_number" class="block text-gray-700 font-medium mb-2">Roll Number</label>
                            <input type="text" id="roll_number" name="roll_number" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full mt-4">
                        <i class="fas fa-user-plus mr-2"></i> Create User
                    </button>
                </form>
            </div>
        </div>

        <!-- Users List -->
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="text-lg font-semibold">All Users</h2>
            </div>
            <div class="card-body">
                <div class="overflow-x-auto">
                    <table class="table w-full">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-gray-500">
                                        No users found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="flex items-center">
                                                <div class="h-8 w-8 rounded-full bg-primary flex items-center justify-center text-white mr-3">
                                                    <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div class="font-medium"><?= htmlspecialchars($user['full_name']) ?></div>
                                                    <div class="text-sm text-gray-500"><?= htmlspecialchars($user['username']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full 
                                                <?= $user['role'] === 'coe' ? 'bg-purple-100 text-purple-800' : 
                                                   ($user['role'] === 'teacher' ? 'bg-blue-100 text-blue-800' : 
                                                   ($user['role'] === 'student' ? 'bg-green-100 text-green-800' : 
                                                   'bg-gray-100 text-gray-800')) ?>">
                                                <?= ucfirst($user['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="px-2 py-1 text-xs rounded-full 
                                                <?= $user['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                                <?= ucfirst($user['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-sm text-gray-500">
                                            <?= $user['last_login'] ? date('M j, Y', strtotime($user['last_login'])) : 'Never' ?>
                                        </td>
                                        <td>
                                            <div class="flex space-x-2">
                                                <!-- Activate/Deactivate -->
                                                <?php if ($user['status'] === 'active'): ?>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="action" value="deactivate">
                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                        <button type="submit" class="text-yellow-600 hover:text-yellow-800" title="Deactivate">
                                                            <i class="fas fa-pause"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="action" value="activate">
                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                        <button type="submit" class="text-green-600 hover:text-green-800" title="Activate">
                                                            <i class="fas fa-play"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <!-- Reset Password -->
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <button type="submit" class="text-blue-600 hover:text-blue-800" title="Reset Password" 
                                                            onclick="return confirm('Reset password for <?= htmlspecialchars($user['full_name']) ?>?')">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                </form>
                                                
                                                <!-- Change Role (for non-admin users) -->
                                                <?php if ($user['role'] !== 'admin'): ?>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="action" value="change_role">
                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                        <select name="new_role" onchange="this.form.submit()" 
                                                                class="text-xs border rounded px-1 py-0.5">
                                                            <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                                            <option value="teacher" <?= $user['role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                                                            <option value="coe" <?= $user['role'] === 'coe' ? 'selected' : '' ?>>COE</option>
                                                        </select>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination would go here -->
                <div class="mt-4 flex justify-between items-center">
                    <span class="text-sm text-gray-600">Showing <?= count($users) ?> users</span>
                    <div class="flex space-x-2">
                        <button class="px-3 py-1 text-sm border rounded-md">Previous</button>
                        <button class="px-3 py-1 text-sm border rounded-md bg-primary text-white">1</button>
                        <button class="px-3 py-1 text-sm border rounded-md">Next</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role');
    const studentFields = document.getElementById('studentFields');
    
    roleSelect.addEventListener('change', function() {
        if (this.value === 'student') {
            studentFields.classList.remove('hidden');
        } else {
            studentFields.classList.add('hidden');
        }
    });
    
    // Trigger change event on page load if student is selected
    if (roleSelect.value === 'student') {
        studentFields.classList.remove('hidden');
    }
});
</script>

<?php include '../../src/views/coe/footer.php'; ?>