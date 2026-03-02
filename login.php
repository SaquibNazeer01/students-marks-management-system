<?php
session_start();
require_once 'src/config/Database.php';
require_once 'src/models/User.php';

// Check if role is set
$role = isset($_GET['role']) ? $_GET['role'] : '';
$valid_roles = ['student', 'teacher', 'coe'];

if (!in_array($role, $valid_roles)) {
    header("Location: index.php");
    exit();
}

// Role titles for display
$role_titles = [
    'student' => 'Student',
    'teacher' => 'Teacher',
    'coe' => 'Controller of Examination'
];

$role_title = $role_titles[$role];
$role_icon = [
    'student' => 'user-graduate',
    'teacher' => 'chalkboard-teacher',
    'coe' => 'user-tie'
][$role];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();
    
    // Create user model
    $user = new User($db);
    $user->username = $username;
    
    // Attempt authentication
    if ($user->authenticate($password)) {
        // Verify role matches
        if ($user->role === $role || ($role === 'coe' && $user->role === 'admin')) {
            // Store user in session
            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['role'] = $user->role;
            $_SESSION['full_name'] = $user->full_name;
            $_SESSION['must_change_password'] = $user->must_change_password;
            
            // Redirect to appropriate dashboard
            header("Location: dashboard_base.php");
            exit();
        } else {
            $error = "You don't have permission to access this portal";
        }
    } else {
        $error = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $role_title; ?> Login | SMSS</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="bg-indigo-600 py-6 px-8 text-white">
            <div class="flex items-center justify-center">
                <i class="fas fa-<?php echo $role_icon; ?> text-3xl mr-4"></i>
                <h1 class="text-2xl font-bold"><?php echo $role_title; ?> Login</h1>
            </div>
        </div>
        
        <div class="p-8">
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form action="" method="POST">
                <input type="hidden" name="role" value="<?php echo $role; ?>">
                
                <div class="mb-6">
                    <label for="username" class="block text-gray-700 font-medium mb-2">Username</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user text-gray-400"></i>
                        </div>
                        <input type="text" id="username" name="username" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Enter your username" required>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label for="password" class="block text-gray-700 font-medium mb-2">Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-gray-400"></i>
                        </div>
                        <input type="password" id="password" name="password" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="Enter your password" required>
                    </div>
                </div>
                
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center">
                        <input type="checkbox" id="remember" name="remember" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                        <label for="remember" class="ml-2 block text-sm text-gray-700">Remember me</label>
                    </div>
                    <div>
                        <a href="#" class="text-sm text-indigo-600 hover:underline">Forgot password?</a>
                    </div>
                </div>
                
                <button type="submit" class="w-full bg-indigo-600 text-white py-3 px-4 rounded-lg font-medium hover:bg-indigo-700 transition duration-300 flex items-center justify-center">
                    <i class="fas fa-sign-in-alt mr-2"></i> Login
                </button>
            </form>
            
            <div class="mt-6 text-center">
                <p class="text-gray-600">Not a <?php echo strtolower($role_title); ?>? 
                    <a href="index.php" class="text-indigo-600 hover:underline">Go back</a>
                </p>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>