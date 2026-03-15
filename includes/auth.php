<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin() {
    if (empty($_SESSION['user_id'])) {
        header('Location: /index.php');
        exit;
    }
}

function requireRole(string $role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: /dashboard.php');
        exit;
    }
}

function requireRoles(array $roles) {
    requireLogin();
    if (!in_array($_SESSION['role'], $roles)) {
        header('Location: /dashboard.php');
        exit;
    }
}

function currentUser(): array {
    return [
        'id'         => $_SESSION['user_id']    ?? 0,
        'username'   => $_SESSION['username']   ?? '',
        'full_name'  => $_SESSION['full_name']  ?? '',
        'position'   => $_SESSION['position']   ?? '',
        'role'       => $_SESSION['role']       ?? '',
        'department' => $_SESSION['department'] ?? '',
    ];
}

function roleLabel(string $role): string {
    switch ($role) {
        case 'staff':  return 'เจ้าหน้าที่';
        case 'head':   return 'หัวหน้ากลุ่มงาน';
        case 'deputy': return 'รองนายแพทย์สาธารณสุขจังหวัด';
        case 'hr':     return 'ฝ่ายการจัดการเจ้าหน้าที่';
        case 'doctor': return 'นายแพทย์สาธารณสุขจังหวัด';
        default:       return $role;
    }
}

function statusLabel(string $status): string {
    switch ($status) {
        case 'pending':       return 'รออนุมัติหัวหน้า';
        case 'head_approved': return 'รอ HR ตรวจสอบ';
        case 'hr_review':     return 'รอ HR รายงานต่อ';
        case 'deputy_review': return 'รออนุมัติรองนายแพทย์ฯ';
        case 'doctor_review': return 'รออนุมัตินายแพทย์ฯ';
        case 'approved':      return 'อนุมัติแล้ว';
        case 'rejected':      return 'ไม่อนุมัติ';
        case 'cancelled':     return 'ยกเลิกแล้ว';
        default:              return $status;
    }
}

function statusBadge(string $status): string {
    switch ($status) {
        case 'pending':       $class = 'bg-warning text-dark'; break;
        case 'head_approved': $class = 'bg-info text-dark';    break;
        case 'hr_review':     $class = 'bg-primary';           break;
        case 'deputy_review': $class = 'bg-info text-dark';    break;
        case 'doctor_review': $class = 'bg-warning text-dark'; break;
        case 'approved':      $class = 'bg-success';           break;
        case 'rejected':      $class = 'bg-danger';            break;
        default:              $class = 'bg-secondary';
    }
    return '<span class="badge ' . $class . '">' . statusLabel($status) . '</span>';
}

/**
 * Returns the status that allows a requester to still edit/cancel their own request.
 * Returns null if the role cannot edit at all.
 */
function editableStatus(string $role) {
    switch ($role) {
        case 'staff':   return 'pending';
        case 'head':
        case 'deputy':  return 'hr_review';
        default:        return null;
    }
}
