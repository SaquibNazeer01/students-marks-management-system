<?php
require_once '../config/Database.php';
require_once '../services/StudentService.php';
require_once '../services/ChatbotService.php';
require_once '../middleware/auth.php';

authMiddleware();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $message = $input['message'] ?? '';
    $studentId = $_SESSION['user_id'];

    if (empty($message)) {
        throw new Exception('Message is required');
    }

    $db = (new Database())->getConnection();
    $chatbotService = new ChatbotService($db);
    
    $response = $chatbotService->processMessage($studentId, $message);
    
    echo json_encode([
        'success' => true,
        'response' => $response
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>