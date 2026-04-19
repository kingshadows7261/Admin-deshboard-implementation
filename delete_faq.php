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

if (!isset($data['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'FAQ ID is required']);
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM faq WHERE id = ?");
    $result = $stmt->execute([$data['id']]);

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error deleting FAQ']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 