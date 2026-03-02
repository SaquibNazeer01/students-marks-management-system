<?php
require_once '../../src/config/Database.php';
require_once '../../src/services/ExamService.php';

header('Content-Type: application/json');

// Verify CSRF token
if (!isset($_SERVER['HTTP_X_CSRF_TOKEN']) || $_SERVER['HTTP_X_CSRF_TOKEN'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF token validation failed']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$examService = new ExamService($db);

$id = $_GET['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
    exit;
}

try {
    $success = $examService->deleteExam($id);
    echo json_encode(['success' => $success]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}