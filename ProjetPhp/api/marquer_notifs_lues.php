<?php
// api/marquer_notifs_lues.php
require_once __DIR__ . '/../includes/header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $pdo->prepare("UPDATE notifications SET lu = 1 WHERE user_id = ? AND lu = 0")
        ->execute([$_SESSION['user_id']]);
    echo json_encode(['success' => true]);
}
exit();