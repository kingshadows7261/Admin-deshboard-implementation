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

if (!isset($data['question']) || !isset($data['answer'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Question and answer are required']);
    exit();
}

try {
    if (empty($data['id'])) {
        // Insert new FAQ
        $stmt = $pdo->prepare("INSERT INTO faq (question, answer, display_order, is_visible) VALUES (?, ?, ?, ?)");
        $result = $stmt->execute([
            $data['question'],
            $data['answer'],
            $data['display_order'] ?? 0,
            $data['is_visible'] ?? 1
        ]);
    } else {
        // Update existing FAQ
        $stmt = $pdo->prepare("UPDATE faq SET question = ?, answer = ?, display_order = ?, is_visible = ? WHERE id = ?");
        $result = $stmt->execute([
            $data['question'],
            $data['answer'],
            $data['display_order'] ?? 0,
            $data['is_visible'] ?? 1,
            $data['id']
        ]);
    }

    if ($result) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error saving FAQ']);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?> 