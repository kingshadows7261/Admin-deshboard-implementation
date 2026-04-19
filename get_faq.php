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

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'FAQ ID is required']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM faq WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $faq = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$faq) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'FAQ not found']);
        exit();
    }

    echo json_encode($faq);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 