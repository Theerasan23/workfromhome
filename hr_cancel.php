<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('hr');
require_once __DIR__ . '/config/db.php';

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: /hr_requests.php');
    exit;
}

// HR can cancel any hr_review request
$stmt = $conn->prepare("UPDATE wfh_requests SET status = 'cancelled' WHERE id = ? AND status = 'hr_review'");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

header('Location: /hr_requests.php?cancelled=1');
exit;
