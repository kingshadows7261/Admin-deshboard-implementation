<?php
require_once('../includes/session_config.php');
require_once('../includes/config.php');
require_once('../php/db_connection.php');
require_once('../php/auth.php');

// Initialize auth
$auth = new Auth($pdo);

// Check if user is logged in and is admin
if(!$auth->isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id']) || !isset($data['is_visible'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'FAQ ID and visibility status are required']);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE faq SET is_visible = ? WHERE id = ?");
    $result = $stmt->execute([$data['is_visible'], $data['id']]);

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error updating FAQ visibility']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 