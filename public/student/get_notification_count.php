<?php
require_once '../src/config/Database.php';
require_once '../src/services/NotificationService.php';

authMiddleware();

$db = (new Database())->getConnection();
$notificationService = new NotificationService($db);

$unreadCount = $notificationService->getUnreadCount($_SESSION['user_id']);

header('Content-Type: application/json');
echo json_encode(['unreadCount' => $unreadCount]);