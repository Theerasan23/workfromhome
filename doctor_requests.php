<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('doctor');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user   = currentUser();
$userId = $user['id'];

$filter  = $_GET['filter'] ?? 'pending';
$allowed = ['pending', 'done', 'all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

if ($filter === 'pending') {
    $where = "WHERE r.status = 'doctor_review' AND r.doctor_user_id = $userId";
} elseif ($filter === 'done') {
    $where = "WHERE r.status IN ('approved','rejected') AND r.doctor_user_id = $userId";
} else {
    $where = "WHERE r.doctor_user_id = $userId";
}

$result = $conn->query("
    SELECT r.id, r.requester_name, r.requester_role, r.department,
           r.from_date, r.to_date, r.days_count, r.status, r.created_at,
           r.doctor_result, r.doctor_approved_at
    FROM wfh_requests r
    $where
    ORDER BY r.created_at DESC
");
$requests = $result->fetch_all(MYSQLI_ASSOC);

$cntRow = $conn->query("SELECT COUNT(*) AS c FROM wfh_requests WHERE status='doctor_review' AND doctor_user_id=$userId")->fetch_assoc();
$pendingCount = $cntRow['c'];

// Stats: requests assigned to this doctor
$stmtStat = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(doctor_result = 1) AS approved,
        SUM(doctor_result = 0 AND doctor_result IS NOT NULL) AS rejected,
        SUM(CASE WHEN status = 'approved' THEN days_count ELSE 0 END) AS total_days
    FROM wfh_requests
    WHERE doctor_user_id = ?
");
$stmtStat->bind_param('i', $userId);
$stmtStat->execute();
$statsWork = $stmtStat->get_result()->fetch_assoc();
$stmtStat->close();

$pageTitle = 'หน้านายแพทย์สาธารณสุขจังหวัด';
include __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['approved'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle-fill me-2"></i>บันทึกผลการพิจารณาเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (isset($_GET['bulk_approved'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-all me-2"></i>อนุมัติทั้งหมดเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title mb-0">
        <i class="bi bi-person-badge-fill me-2 text-primary"></i>รายการคำขอ WFH (นายแพทย์สาธารณสุขจังหวัด)
    </h4>
    <?php if ($pendingCount > 0): ?>
    <span class="badge bg-danger fs-6"><?= $pendingCount ?> รายการรอพิจารณา</span>
    <a href="/doctor_bulk_approve.php" class="btn btn-success btn-sm ms-1">
        <i class="bi bi-check-all me-1"></i>อนุมัติทั้งหมด
    </a>
    <?php endif; ?>
</div>

<?= statsCards(defaultStats($statsWork, 'อนุมัติแล้ว', 'วันที่อนุมัติรวม'), 'ยอดรวมคำขอที่ได้รับมอบหมาย', 'bar-chart') ?>

<ul class="nav nav-tabs mb-4">
    <?php
    $tabs = [
        'pending' => ['label' => 'รอพิจารณา',    'icon' => 'hourglass-split'],
        'done'    => ['label' => 'ดำเนินการแล้ว', 'icon' => 'check-circle'],
        'all'     => ['label' => 'ทั้งหมด',        'icon' => 'list-ul'],
    ];
    foreach ($tabs as $key => $tab):
    ?>
    <li class="nav-item">
        <a class="nav-link <?= $filter === $key ? 'active' : '' ?>" href="?filter=<?= $key ?>">
            <i class="bi bi-<?= $tab['icon'] ?> me-1"></i><?= $tab['label'] ?>
        </a>
    </li>
    <?php endforeach; ?>
</ul>

<?php if (empty($requests)): ?>
<div class="card">
    <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>ไม่มีรายการในหมวดนี้</p>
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
                        <th>ผู้ยื่น</th>
                        <th>บทบาท</th>
                        <th>สังกัด</th>
                        <th>ช่วงวันที่ WFH</th>
                        <th class="text-center">วัน</th>
                        <th>สถานะ</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $i => $r): ?>
                    <tr <?= $r['status'] === 'doctor_review' ? 'class="table-warning"' : '' ?>>
                        <td class="ps-4 text-muted"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($r['requester_name']) ?></td>
                        <td>
                            <?php
                            $roleMap = ['staff'=>'เจ้าหน้าที่','head'=>'หัวหน้า','deputy'=>'รองนายแพทย์ฯ'];
                            $rr = $r['requester_role'] ?? 'staff';
                            echo '<span class="badge bg-secondary">' . htmlspecialchars($roleMap[$rr] ?? $rr) . '</span>';
                            ?>
                        </td>
                        <td class="small"><?= htmlspecialchars($r['department']) ?></td>
                        <td><?= thaiDate($r['from_date']) ?> – <?= thaiDate($r['to_date']) ?></td>
                        <td class="text-center">
                            <span class="badge bg-secondary rounded-pill"><?= $r['days_count'] ?></span>
                        </td>
                        <td><?= statusBadge($r['status']) ?></td>
                        <td class="text-center">
                            <a href="/request_view.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                <i class="bi bi-eye"></i>
                            </a>
                            <?php if ($r['status'] === 'doctor_review'): ?>
                            <a href="/doctor_approve.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-success">
                                <i class="bi bi-check-lg"></i> พิจารณา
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
