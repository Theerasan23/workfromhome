<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

// Determine which status this role can cancel from
$allowedStatus = editableStatus($user['role']);

if (!$allowedStatus || !$id) {
    header('Location: /dashboard.php');
    exit;
}

// Load the request — must belong to this user
$stmt = $conn->prepare("SELECT id, status, user_id FROM wfh_requests WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $id, $user['id']);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req || $req['status'] !== $allowedStatus) {
    header('Location: /dashboard.php?error=cancel');
    exit;
}

// Perform cancellation
$stmt = $conn->prepare("UPDATE wfh_requests SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = ?");
$stmt->bind_param('iis', $id, $user['id'], $allowedStatus);
$stmt->execute();
$stmt->close();

// Redirect back to appropriate list
switch ($user['role']) {
    case 'head':   $redirect = '/head_requests.php';   break;
    case 'deputy': $redirect = '/deputy_requests.php'; break;
    default:       $redirect = '/staff_requests.php';
}
header("Location: {$redirect}?cancelled=1");
exit;
