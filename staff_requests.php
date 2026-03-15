<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('staff');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser();

$stmt = $conn->prepare("
    SELECT id, written_date, department, from_date, to_date, days_count, status, created_at
    FROM wfh_requests
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Stats for current user
$stmtStat = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected,
        SUM(CASE WHEN status = 'approved' THEN days_count ELSE 0 END) AS total_days
    FROM wfh_requests
    WHERE user_id = ?
");
$stmtStat->bind_param('i', $user['id']);
$stmtStat->execute();
$stats = $stmtStat->get_result()->fetch_assoc();
$stmtStat->close();

$pageTitle = 'รายการคำขอของฉัน';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title mb-0">
        <i class="bi bi-file-earmark-text me-2 text-primary"></i>รายการคำขอ WFH ของฉัน
    </h4>
    <a href="/request_create.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>ยื่นคำขอใหม่
    </a>
</div>

<?= statsCards(defaultStats($stats), 'สรุปคำขอของฉัน', 'bar-chart') ?>

<?php if (isset($_GET['cancelled'])): ?>
<div class="alert alert-info alert-dismissible fade show">
    <i class="bi bi-info-circle-fill me-2"></i>ยกเลิกคำขอเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (empty($requests)): ?>
<div class="card">
    <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>ยังไม่มีรายการคำขอ</p>
        <a href="/request_create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>ยื่นคำขอแรก
        </a>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">#</th>
                        <th>วันที่ยื่น</th>
                        <th>สังกัด</th>
                        <th>ช่วงวันที่ WFH</th>
                        <th class="text-center">จำนวนวัน</th>
                        <th>สถานะ</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $i => $r): ?>
                    <tr>
                        <td class="ps-4 text-muted"><?= $i + 1 ?></td>
                        <td><?= thaiDate($r['written_date']) ?></td>
                        <td class="small"><?= htmlspecialchars($r['department']) ?></td>
                        <td><?= thaiDate($r['from_date']) ?> – <?= thaiDate($r['to_date']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-secondary rounded-pill"><?= $r['days_count'] ?> วัน</span>
                        </td>
                        <td><?= statusBadge($r['status']) ?></td>
                        <td class="text-center">
                            <a href="/request_view.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye me-1"></i>ดู
                            </a>
                            <?php if ($r['status'] === 'pending'): ?>
                            <a href="/request_edit.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-warning ms-1" title="แก้ไข">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="/request_cancel.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger ms-1" title="ยกเลิก"
                               onclick="return confirm('ยืนยันการยกเลิกคำขอ #<?= $r['id'] ?>?')">
                                <i class="bi bi-x-circle"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
