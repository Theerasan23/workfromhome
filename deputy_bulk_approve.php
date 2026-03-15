<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('deputy');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user   = currentUser();
$userId = $user['id'];

// Load all pending requests assigned to this deputy
$stmt = $conn->prepare("
    SELECT id, requester_name, requester_role, department, from_date, to_date, days_count
    FROM wfh_requests
    WHERE status = 'deputy_review' AND assigned_deputy_id = ?
    ORDER BY created_at ASC
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($requests)) {
    header('Location: /deputy_requests.php?no_pending=1');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $deputy_name     = trim($_POST['deputy_name']     ?? '');
    $deputy_position = trim($_POST['deputy_position'] ?? '');
    $deputy_note     = trim($_POST['deputy_note']     ?? '');

    if (!$deputy_name)     $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    if (!$deputy_position) $errors[] = 'กรุณากรอกตำแหน่ง';

    if (empty($errors)) {
        $now = date('Y-m-d H:i:s');
        $conn->begin_transaction();

        try {
            $stmtUp = $conn->prepare("
                UPDATE wfh_requests
                SET status = ?,
                    deputy_user_id = ?, deputy_name = ?, deputy_position = ?,
                    deputy_result = 1, deputy_approved_at = ?, deputy_note = ?
                WHERE id = ? AND status = 'deputy_review' AND assigned_deputy_id = ?
            ");

            foreach ($requests as $r) {
                // staff approved → final; head approved → send to doctor
                $newStatus = ($r['requester_role'] === 'head') ? 'doctor_review' : 'approved';
                $stmtUp->bind_param('ssisssii',
                    $newStatus, $userId, $deputy_name, $deputy_position,
                    $now, $deputy_note, $r['id'], $userId
                );
                $stmtUp->execute();
            }
            $stmtUp->close();
            $conn->commit();
            header('Location: /deputy_requests.php?bulk_approved=1');
            exit;
        } catch (\Throwable $e) {
            $conn->rollback();
            $errors[] = 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง';
        }
    }
}

// Count per outcome for preview
$staffCount = count(array_filter($requests, fn($r) => ($r['requester_role'] ?? 'staff') !== 'head'));
$headCount  = count(array_filter($requests, fn($r) => ($r['requester_role'] ?? 'staff') === 'head'));

$pageTitle = 'อนุมัติทั้งหมด (รองนายแพทย์ฯ)';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-3">
    <a href="/deputy_requests.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="page-title mb-0">
        <i class="bi bi-check-all me-2 text-success"></i>อนุมัติทั้งหมดในฐานะรองนายแพทย์สาธารณสุขจังหวัด
    </h4>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="row g-4">
<div class="col-lg-7">

<!-- Summary Table -->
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
                    <?php $isHead = ($r['requester_role'] ?? 'staff') === 'head'; ?>
                    <tr>
                        <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($r['requester_name']) ?></td>
                        <td>
                            <?php if ($isHead): ?>
                            <span class="badge bg-warning text-dark">หัวหน้า</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">เจ้าหน้าที่</span>
                            <?php endif; ?>
                        </td>
                        <td><?= thaiDate($r['from_date']) ?> – <?= thaiDate($r['to_date']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-secondary rounded-pill"><?= $r['days_count'] ?></span>
                        </td>
                        <td>
                            <?php if ($isHead): ?>
                            <span class="text-info small"><i class="bi bi-arrow-right me-1"></i>ส่งต่อนายแพทย์ฯ</span>
                            <?php else: ?>
                            <span class="text-success small"><i class="bi bi-check-circle me-1"></i>อนุมัติสมบูรณ์</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Outcome summary -->
<?php if ($staffCount > 0 || $headCount > 0): ?>
<div class="row g-3 mb-4">
    <?php if ($staffCount > 0): ?>
    <div class="col-6">
        <div class="stat-card stat-card--success">
            <div class="stat-card__icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-card__body">
                <div class="stat-card__value"><?= $staffCount ?></div>
                <div class="stat-card__label">อนุมัติสมบูรณ์ (เจ้าหน้าที่)</div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($headCount > 0): ?>
    <div class="col-6">
        <div class="stat-card stat-card--info">
            <div class="stat-card__icon"><i class="bi bi-arrow-right-circle-fill"></i></div>
            <div class="stat-card__body">
                <div class="stat-card__value"><?= $headCount ?></div>
                <div class="stat-card__label">ส่งต่อนายแพทย์ฯ (หัวหน้า)</div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

</div><!-- /col-lg-7 -->

<div class="col-lg-5">
<div class="card border-success">
    <div class="card-header bg-success text-white">
        <i class="bi bi-clipboard-check me-2"></i>ยืนยันการอนุมัติทั้งหมด
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">ชื่อ-นามสกุล รองนายแพทย์ฯ <span class="text-danger">*</span></label>
                <input type="text" name="deputy_name" class="form-control"
                       value="<?= htmlspecialchars($_POST['deputy_name'] ?? $user['full_name']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">ตำแหน่ง <span class="text-danger">*</span></label>
                <input type="text" name="deputy_position" class="form-control"
                       value="<?= htmlspecialchars($_POST['deputy_position'] ?? $user['position']) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label">หมายเหตุ (ถ้ามี)</label>
                <textarea name="deputy_note" class="form-control" rows="2"
                          placeholder="หมายเหตุสำหรับทุกรายการ..."><?= htmlspecialchars($_POST['deputy_note'] ?? '') ?></textarea>
            </div>
            <div class="alert alert-warning small mb-3">
                <i class="bi bi-exclamation-triangle me-1"></i>
                การดำเนินการนี้จะอนุมัติ <strong>ทั้ง <?= count($requests) ?> รายการ</strong> พร้อมกัน ไม่สามารถยกเลิกได้
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-check-all me-2"></i>ยืนยันอนุมัติทั้งหมด
                </button>
                <a href="/deputy_requests.php" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
