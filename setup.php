<?php
/**
 * setup.php — รัน 1 ครั้งเพื่อสร้าง users ตัวอย่าง
 * เข้าถึงที่ http://localhost:8080/setup.php
 * ลบไฟล์นี้ออกหลังจากใช้งานแล้ว
 */

require_once __DIR__ . '/config/db.php';

$users = [
    [
        'username'  => 'staff1',
        'password'  => 'staff1234',
        'full_name' => 'นายสมชาย ใจดี',
        'position'  => 'นักวิชาการสาธารณสุข',
        'role'      => 'staff',
    ],
    [
        'username'  => 'staff2',
        'password'  => 'staff1234',
        'full_name' => 'นางสาวสุดา รักงาน',
        'position'  => 'เจ้าพนักงานสาธารณสุข',
        'role'      => 'staff',
    ],
    [
        'username'  => 'head1',
        'password'  => 'head1234',
        'full_name' => 'นางสาวสมศรี มีสุข',
        'position'  => 'หัวหน้ากลุ่มงานพัฒนาคุณภาพและรูปแบบบริการ',
        'role'      => 'head',
    ],
    [
        'username'  => 'deputy1',
        'password'  => 'deputy1234',
        'full_name' => 'นายแพทย์สมหมาย ดีงาม',
        'position'  => 'รองนายแพทย์สาธารณสุขจังหวัดนนทบุรี',
        'role'      => 'deputy',
    ],
    [
        'username'  => 'deputy2',
        'password'  => 'deputy1234',
        'full_name' => 'นางพิมพ์ชนก สุขสมบูรณ์',
        'position'  => 'รองนายแพทย์สาธารณสุขจังหวัดนนทบุรี',
        'role'      => 'deputy',
    ],
    [
        'username'  => 'hr1',
        'password'  => 'hr1234',
        'full_name' => 'นางสาวจันทิมา บริหารงาน',
        'position'  => 'นักวิชาการสาธารณสุข ฝ่ายการจัดการเจ้าหน้าที่',
        'role'      => 'hr',
    ],
    [
        'username'  => 'doctor1',
        'password'  => 'doctor1234',
        'full_name' => 'นายแพทย์วิชัย รักษาสุข',
        'position'  => 'นายแพทย์สาธารณสุขจังหวัดนนทบุรี',
        'role'      => 'doctor',
    ],
];

$inserted = 0;
$skipped  = 0;

foreach ($users as $u) {
    // Check exists
    $chk = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $chk->bind_param('s', $u['username']);
    $chk->execute();
    $exists = $chk->get_result()->fetch_assoc();
    $chk->close();

    if ($exists) {
        $skipped++;
        continue;
    }

    $hash = password_hash($u['password'], PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, position, role) VALUES (?,?,?,?,?)");
    $stmt->bind_param('sssss', $u['username'], $hash, $u['full_name'], $u['position'], $u['role']);
    $stmt->execute();
    $stmt->close();
    $inserted++;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Setup</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width:900px">
    <div class="card">
        <div class="card-header bg-success text-white fw-bold">
            <i class="bi bi-gear-fill me-2"></i>Setup สำเร็จ
        </div>
        <div class="card-body">
            <p class="text-muted">เพิ่ม <?= $inserted ?> ผู้ใช้ / ข้าม <?= $skipped ?> ผู้ใช้ที่มีอยู่แล้ว</p>
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr><th>Username</th><th>Password</th><th>ชื่อ</th><th>บทบาท</th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><code><?= $u['username'] ?></code></td>
                    <td><code><?= $u['password'] ?></code></td>
                    <td><?= htmlspecialchars($u['full_name']) ?></td>
                    <td>
                        <?php
                        switch ($u['role']) {
                            case 'staff':  echo '<span class="badge bg-secondary">เจ้าหน้าที่</span>';          break;
                            case 'head':   echo '<span class="badge bg-info text-dark">หัวหน้ากลุ่มงาน</span>'; break;
                            case 'deputy': echo '<span class="badge bg-primary">รองนายแพทย์ฯ</span>';           break;
                            case 'hr':     echo '<span class="badge bg-warning text-dark">HR</span>';             break;
                            case 'doctor': echo '<span class="badge bg-success">นายแพทย์ฯ</span>';               break;
                            default:       echo '<span class="badge bg-secondary">' . $u['role'] . '</span>';
                        }
                        ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="alert alert-warning mt-3 mb-0">
                <strong>⚠️ ลบไฟล์ setup.php ออกหลังจาก setup เสร็จแล้ว!</strong><br>
                <code>rm /var/www/html/setup.php</code>
            </div>
            <div class="mt-3">
                <a href="/index.php" class="btn btn-primary">
                    <i class="bi bi-box-arrow-in-right me-2"></i>ไปหน้า Login
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
