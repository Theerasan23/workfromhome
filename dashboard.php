<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

switch ($_SESSION['role']) {
    case 'head':
        header('Location: /head_requests.php');
        break;
    case 'deputy':
        header('Location: /deputy_requests.php');
        break;
    case 'hr':
        header('Location: /hr_requests.php');
        break;
    case 'doctor':
        header('Location: /doctor_requests.php');
        break;
    default:
        header('Location: /staff_requests.php');
        break;
}
exit;
