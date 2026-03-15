<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('doctor');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user   = currentUser();
$userId = $user['id'];

// Load all pending requests assigned to this doctor
$stmt = $conn->prepare("
    SELECT id, requester_name, requester_role, department, from_date, to_date, days_count
    FROM wfh_requests
    WHERE status = 'doctor_review' AND doctor_user_id = ?
    ORDER BY created_at ASC
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($requests)) {
    header('Location: /doctor_requests.php?no_pending=1');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_name     = trim($_POST['doctor_name']     ?? '');
    $doctor_position = trim($_POST['doctor_position'] ?? '');
    $doctor_note     = trim($_POST['doctor_note']     ?? '');

    if (!$doctor_name)     $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    if (!$doctor_position) $errors[] = 'กรุณากรอกตำแหน่ง';

    if (empty($errors)) {
        $now = date('Y-m-d H:i:s');
        $conn->begin_transaction();

        try {
            $stmtUp = $conn->prepare("
                UPDATE wfh_requests
                SET status = 'approved',
                    doctor_user_id = ?, doctor_name = ?, doctor_position = ?,
                    doctor_result = 1, doctor_approved_at = ?, doctor_note = ?
                WHERE id = ? AND status = 'doctor_review' AND doctor_user_id = ?
            ");

            foreach ($requests as $r) {
                $stmtUp->bind_param('issssii',
                    $userId, $doctor_name, $doctor_position,
                    $now, $doctor_note, $r['id'], $userId
                );
                $stmtUp->execute();
            }
            $stmtUp->close();
            $conn->commit();
            header('Location: /doctor_requests.php?bulk_approved=1');
            exit;
        } catch (\Throwable $e) {
            $conn->rollback();
            $errors[] = 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง';
        }
    }
}

$pageTitle = 'อนุมัติทั้งหมด (นายแพทย์ฯ)';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-3">
    <a href="/doctor_requests.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="page-title mb-0">
        <i class="bi bi-check-all me-2 text-success"></i>อนุมัติทั้งหมดในฐานะนายแพทย์สาธารณสุขจังหวัด
    </h4>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="row g-4">
<div class="col-lg-7">

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-list-check me-2 text-primary"></i>รายการที่จะอนุมัติ (<?= count($requests) ?> รายการ)
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-3">#</th>
                        <th>ผู้ยื่น</th>
                        <th>บทบาท</th>
                        <th>ช่วงวันที่ WFH</th>
                        <th class="text-center">วัน</th>
                        <th>ผลที่จะเกิด</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $i => $r): ?>
                    <tr>
                        <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($r['requester_name']) ?></td>
                        <td>
                            <?php
                            $roleMap = ['staff'=>'เจ้าหน้าที่','head'=>'หัวหน้า','deputy'=>'รองนายแพทย์ฯ'];
                            $rr = $r['requester_role'] ?? 'staff';
                            echo '<span class="badge bg-secondary">' . htmlspecialchars($roleMap[$rr] ?? $rr) . '</span>';
                            ?>
                        </td>
                        <td><?= thaiDate($r['from_date']) ?> – <?= thaiDate($r['to_date']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-secondary rounded-pill"><?= $r['days_count'] ?></span>
                        </td>
                        <td>
                            <span class="text-success small"><i class="bi bi-check-circle me-1"></i>อนุมัติสมบูรณ์</span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="stat-card stat-card--success">
            <div class="stat-card__icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-card__body">
                <div class="stat-card__value"><?= count($requests) ?></div>
                <div class="stat-card__label">รายการที่จะอนุมัติสมบูรณ์</div>
            </div>
        </div>
    </div>
</div>

</div><!-- /col-lg-7 -->

<div class="col-lg-5">
<div class="card border-success">
    <div class="card-header bg-success text-white">
        <i class="bi bi-clipboard-check me-2"></i>ยืนยันการอนุมัติทั้งหมด
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">ชื่อ-นามสกุล นายแพทย์ฯ <span class="text-danger">*</span></label>
                <input type="text" name="doctor_name" class="form-control"
                       value="<?= htmlspecialchars($_POST['doctor_name'] ?? $user['full_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">ตำแหน่ง <span class="text-danger">*</span></label>
                <input type="text" name="doctor_position" class="form-control"
                       value="<?= htmlspecialchars($_POST['doctor_position'] ?? $user['position']) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label">หมายเหตุ (ถ้ามี)</label>
                <textarea name="doctor_note" class="form-control" rows="2"
                          placeholder="หมายเหตุสำหรับทุกรายการ..."><?= htmlspecialchars($_POST['doctor_note'] ?? '') ?></textarea>
            </div>
            <div class="alert alert-warning small mb-3">
                <i class="bi bi-exclamation-triangle me-1"></i>
                การดำเนินการนี้จะอนุมัติ <strong>ทั้ง <?= count($requests) ?> รายการ</strong> พร้อมกัน ไม่สามารถยกเลิกได้
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-all me-2"></i>ยืนยันอนุมัติทั้งหมด
                </button>
                <a href="/doctor_requests.php" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
