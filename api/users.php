<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';

requireAdmin();

header('Content-Type: application/json');

$userObj = new User();

if (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $user_data = $userObj->getById($user_id);
    
    if ($user_data) {
        echo json_encode(['success' => true, 'user' => $user_data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
