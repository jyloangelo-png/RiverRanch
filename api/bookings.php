<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Booking.php';

requireLogin();

header('Content-Type: application/json');

$booking = new Booking();

if (isset($_GET['id'])) {
    $booking_id = intval($_GET['id']);
    $booking_data = $booking->getById($booking_id);
    
    if ($booking_data) {
        echo json_encode(['success' => true, 'booking' => $booking_data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
