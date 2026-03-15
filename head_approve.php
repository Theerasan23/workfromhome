<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('head');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM wfh_requests WHERE id = ? AND status = 'pending'");
$stmt->bind_param('i', $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    header('Location: /head_requests.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $head_name     = trim($_POST['head_name'] ?? '');
    $head_position = trim($_POST['head_position'] ?? '');
    $head_note     = trim($_POST['head_note'] ?? '');

    if (!$head_name)     $errors[] = 'กรุณากรอกชื่อ-นามสกุลหัวหน้า';
    if (!$head_position) $errors[] = 'กรุณากรอกตำแหน่งหัวหน้า';

    if (empty($errors)) {
        $now = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("
            UPDATE wfh_requests
            SET status = 'hr_review',
                head_user_id = ?,
                head_name = ?,
                head_position = ?,
                head_approved_at = ?,
                head_note = ?
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->bind_param('issssi', $user['id'], $head_name, $head_position, $now, $head_note, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: /head_requests.php?approved=1");
        exit;
    }
}

$pageTitle = 'อนุมัติคำขอ WFH';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-3">
    <a href="/head_requests.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="mb-0"><i class="bi bi-check-circle me-2 text-success"></i>อนุมัติคำขอ WFH #<?= $req['id'] ?></h4>
</div>

<div class="row g-4">
<div class="col-lg-7">
<!-- Request Summary -->
<div class="card mb-4">
    <div class="card-header bg-light fw-semibold">
        <i class="bi bi-file-earmark-text me-2"></i>สรุปคำขอ
    </div>
    <div class="card-body">
        <table class="table table-borderless mb-0">
            <tr><th width="150">ผู้ยื่น</th><td><?= htmlspecialchars($req['requester_name']) ?></td></tr>
            <tr><th>ตำแหน่ง</th><td><?= htmlspecialchars($req['requester_position']) ?></td></tr>
            <tr><th>สังกัด</th><td><?= htmlspecialchars($req['department']) ?></td></tr>
            <tr><th>ช่วงวันที่</th>
                <td><?= thaiDateFull($req['from_date']) ?> – <?= thaiDateFull($req['to_date']) ?>
                    <span class="badge bg-primary ms-2"><?= $req['days_count'] ?> วัน</span>
                </td>
            </tr>
            <tr><th>เบอร์โทร</th><td><?= htmlspecialchars($req['phone'] ?: '-') ?></td></tr>
            <tr><th>Line</th><td><?= htmlspecialchars($req['line_id'] ?: '-') ?></td></tr>
            <tr><th>App อื่นๆ</th><td><?= htmlspecialchars($req['other_app'] ?: '-') ?></td></tr>
        </table>
        <div class="mt-2">
            <a href="/request_view.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-eye me-1"></i>ดูแบบบันทึกเต็ม
            </a>
        </div>
    </div>
</div>
</div>

<div class="col-lg-5">
<!-- Approval Form -->
<div class="card border-success">
    <div class="card-header bg-success text-white fw-semibold">
        <i class="bi bi-pen me-2"></i>บันทึกการอนุมัติ (หัวหน้ากลุ่มงาน)
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">ชื่อ-นามสกุล หัวหน้า <span class="text-danger">*</span></label>
                <input type="text" name="head_name" class="form-control"
                       value="<?= htmlspecialchars($_POST['head_name'] ?? $user['full_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">ตำแหน่ง <span class="text-danger">*</span></label>
                <input type="text" name="head_position" class="form-control"
                       value="<?= htmlspecialchars($_POST['head_position'] ?? $user['position']) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label">หมายเหตุ (ถ้ามี)</label>
                <textarea name="head_note" class="form-control" rows="3"
                          placeholder="หมายเหตุหรือเงื่อนไขเพิ่มเติม..."><?= htmlspecialchars($_POST['head_note'] ?? '') ?></textarea>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-circle me-2"></i>อนุมัติและส่งต่อ HR
                </button>
                <a href="/head_requests.php" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
