<?php
session_start();
require_once __DIR__ . '/config/db.php';

// ─── Hash-based auto-login ──────────────────────────────────────────────────
// URL format: http://host/?a1676fb6b05ab7ac8f4c5b612d1e80a0
$qs = $_SERVER['QUERY_STRING'] ?? '';
if ($qs && preg_match('/^[a-f0-9]{32}$/i', $qs)) {

    $stmt = $conn->prepare("
        SELECT id, firstname, lastname, position_name, position_level,
               office_name, group_type, workgroup_code
        FROM office_info
        WHERE person_hashcid = ?
        LIMIT 1
    ");
    $stmt->bind_param('s', $qs);
    $stmt->execute();
    $person = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($person) {
        // ล้าง session เก่าก่อนสร้างใหม่ (กรณีสลับ link)
        session_unset();
        session_regenerate_id(true);

        // Map group_type → role  (workgroup_code '0010' = HR overrides all)
        $wc = trim($person['workgroup_code'] ?? '');
        $gt = (int)($person['group_type'] ?? 0);

        if ($wc === '0010') {
            $role = 'hr';
        } else {
            switch ($gt) {
                case 2:  $role = 'head';   break;
                case 8:
                case 12: $role = 'deputy'; break;
                case 98: $role = 'doctor'; break;
                default: $role = 'staff';
            }
        }

        $fullName = trim(($person['firstname'] ?? '') . ' ' . ($person['lastname'] ?? ''));
        $position = trim($person['position_name'] ?? '');
        if (!empty($person['position_level'])) {
            $position .= ' ' . trim($person['position_level']);
        }

        $_SESSION['user_id']    = $person['id'];
        $_SESSION['username']   = $person['id'];   // ใช้ id แทน username
        $_SESSION['full_name']  = $fullName;
        $_SESSION['position']   = $position;
        $_SESSION['role']       = $role;
        $_SESSION['department'] = $person['office_name'] ?? '';

        header('Location: /dashboard.php');
        exit;

    } else {
        $hashError = 'ไม่พบข้อมูลผู้ใช้ หรือ Link ไม่ถูกต้อง';
    }
}

// ─── Already logged in ───────────────────────────────────────────────────────
if (!empty($_SESSION['user_id'])) {
    header('Location: /dashboard.php');
    exit;
}

// ─── Form-based login (fallback สำหรับ admin) ────────────────────────────────
$error = $hashError ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $conn->prepare("SELECT id, username, password, full_name, position, role FROM users WHERE username = ? AND is_active = 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['full_name']  = $user['full_name'];
            $_SESSION['position']   = $user['position'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['department'] = '';
            header('Location: /dashboard.php');
            exit;
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    } else {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - WFH สสจ.นนทบุรี</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0d3b6e 0%, #1a6cb5 100%);
            min-height: 100vh;
            font-family: 'Sarabun', sans-serif;
        }
        .login-card { border: none; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.3); }
        .login-header { background: linear-gradient(135deg, #0d3b6e, #1a6cb5); border-radius: 16px 16px 0 0; }
        .btn-primary { background-color: #1a6cb5; border-color: #1a6cb5; }
        .btn-primary:hover { background-color: #155a9a; border-color: #155a9a; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">
<div class="container" style="max-width:420px">
    <div class="card login-card">
        <div class="login-header text-white text-center p-4">
            <i class="bi bi-hospital-fill" style="font-size:3rem"></i>
            <h5 class="mt-2 mb-0">ระบบขออนุญาตปฏิบัติงานนอกสถานที่</h5>
            <small class="opacity-75">สำนักงานสาธารณสุขจังหวัดนนทบุรี</small>
        </div>
        <div class="card-body p-4">

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">ชื่อผู้ใช้</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">รหัสผ่าน</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="password" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-2"></i>เข้าสู่ระบบ
                </button>
            </form>

        </div>
    </div>
    <p class="text-center text-white-50 mt-3 small">
        <i class="bi bi-link-45deg me-1"></i>หากได้รับ Link จากระบบ กดที่ Link นั้นเพื่อเข้าสู่ระบบโดยอัตโนมัติ
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
