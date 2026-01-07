<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $position = $data['position'] ?? 'left';
    if (in_array($position, ['left', 'top', 'left'])) {
        $_SESSION['layout_position'] = $position;
        echo json_encode(['success' => true, 'position' => $position]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid position']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}
?>
