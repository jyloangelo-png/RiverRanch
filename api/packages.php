<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/PackageRate.php';

requireAdmin();

header('Content-Type: application/json');

$packageObj = new PackageRate();

if (isset($_GET['id'])) {
    $package_id = intval($_GET['id']);
    $package_data = $packageObj->getById($package_id);
    
    if ($package_data) {
        echo json_encode(['success' => true, 'package' => $package_data]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Package not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
