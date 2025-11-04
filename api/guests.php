<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Guest.php';

requireLogin();

header('Content-Type: application/json');

$guest = new Guest();

if (isset($_GET['id'])) {
    $guest_id = intval($_GET['id']);
    $guest_data = $guest->getById($guest_id);
    
    if ($guest_data) {
        echo json_encode(['success' => true, 'guest' => $guest_data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Guest not found']);
    }
} elseif (isset($_GET['search'])) {
    $search = sanitizeInput($_GET['search']);
    $results = $guest->search($search, 50, 0);
    echo json_encode(['success' => true, 'guests' => $results]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
