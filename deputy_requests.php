<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('deputy');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user   = currentUser();
$userId = $user['id'];

// Also load deputy's own submitted requests
$myReqResult = $conn->prepare("SELECT id, written_date, department, from_date, to_date, days_count, status FROM wfh_requests WHERE user_id = ? ORDER BY created_at DESC");
$myReqResult->bind_param('i', $userId);
$myReqResult->execute();
$myRequests = $myReqResult->get_result()->fetch_all(MYSQLI_ASSOC);
$myReqResult->close();

$filter  = $_GET['filter'] ?? 'pending';
$allowed = ['pending', 'done', 'all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

if ($filter === 'pending') {
    $where = "WHERE r.status = 'deputy_review' AND r.assigned_deputy_id = $userId";
} elseif ($filter === 'done') {
    $where = "WHERE r.status IN ('approved','rejected','doctor_review') AND r.assigned_deputy_id = $userId";
} else {
    $where = "WHERE r.assigned_deputy_id = $userId";
}

$result = $conn->query("
    SELECT r.id, r.requester_name, r.requester_role, r.department, r.from_date, r.to_date,
           r.days_count, r.status, r.head_name, r.deputy_result, r.head_approved_at, r.hr_note
    FROM wfh_requests r
    $where
    ORDER BY r.created_at DESC
");
$requests = $result->fetch_all(MYSQLI_ASSOC);

$cntRow = $conn->query("SELECT COUNT(*) AS c FROM wfh_requests WHERE status='deputy_review' AND assigned_deputy_id=$userId")->fetch_assoc();
$pendingCount = $cntRow['c'];

// Stats: requests assigned to this deputy
$stmtStat = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(deputy_result = 1) AS approved,
        SUM(deputy_result = 0 AND deputy_result IS NOT NULL) AS rejected,
        SUM(CASE WHEN status = 'approved' THEN days_count ELSE 0 END) AS total_days
    FROM wfh_requests
    WHERE assigned_deputy_id = ?
");
$stmtStat->bind_param('i', $userId);
$stmtStat->execute();
$statsWork = $stmtStat->get_result()->fetch_assoc();
$stmtStat->close();

// Stats: own submissions
$stmtMyStat = $conn->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected,
        SUM(CASE WHEN status = 'approved' THEN days_count ELSE 0 END) AS total_days
    FROM wfh_requests
    WHERE user_id = ?
");
$stmtMyStat->bind_param('i', $userId);
$stmtMyStat->execute();
$statsMyOwn = $stmtMyStat->get_result()->fetch_assoc();
$stmtMyStat->close();

$pageTitle = 'หน้ารองนายแพทย์สาธารณสุขจังหวัด';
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
<?php if (isset($_GET['cancelled'])): ?>
<div class="alert alert-info alert-dismissible fade show">
    <i class="bi bi-info-circle-fill me-2"></i>ยกเลิกคำขอเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title mb-0">
        <i class="bi bi-person-badge me-2 text-primary"></i>รายการคำขอ WFH (รองนายแพทย์สาธารณสุขจังหวัด)
    </h4>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <?php if ($pendingCount > 0): ?>
        <span class="badge bg-danger fs-6"><?= $pendingCount ?> รายการรอพิจารณา</span>
        <a href="/deputy_bulk_approve.php" class="btn btn-success btn-sm">
            <i class="bi bi-check-all me-1"></i>อนุมัติทั้งหมด
        </a>
        <?php endif; ?>
        <a href="/request_create.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>ยื่นคำขอของตัวเอง
        </a>
    </div>
</div>

<?= statsCards(defaultStats($statsWork, 'อนุมัติแล้ว', 'วันที่อนุมัติรวม'), 'ยอดรวมคำขอที่ได้รับมอบหมาย', 'bar-chart') ?>
<?= statsCards(defaultStats($statsMyOwn), 'คำขอ WFH ของฉัน', 'person-circle') ?>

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
                    <tr <?= $r['status'] === 'deputy_review' ? 'class="table-info"' : '' ?>>
                        <td class="ps-4 text-muted"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($r['requester_name']) ?></td>
                        <td>
                            <?php
                            $roleMap = ['staff'=>'เจ้าหน้าที่','head'=>'หัวหน้า','deputy'=>'รองนายแพทย์ฯ'];
                            echo '<span class="badge bg-secondary">' . htmlspecialchars($roleMap[$r['requester_role'] ?? 'staff'] ?? ($r['requester_role'] ?? '-')) . '</span>';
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
                            <?php if ($r['status'] === 'deputy_review'): ?>
                            <a href="/deputy_approve.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-success">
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

<!-- My own WFH requests -->
<?php if (!empty($myRequests)): ?>
<hr class="my-4">
<h5 class="fw-bold mb-3" style="color:var(--brand-dark)">
    <i class="bi bi-person-circle me-2 text-secondary"></i>คำขอ WFH ของฉัน
</h5>
<div class="d-flex justify-content-end mb-2">
    <a href="/request_create.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>ยื่นคำขอใหม่
    </a>
</div>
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
                        <th class="text-center">ดู</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($myRequests as $i => $r): ?>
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
                        <?php if ($r['status'] === 'hr_review'): ?>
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
<?php else: ?>
<div class="d-flex justify-content-end mt-3">
    <a href="/request_create.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>ยื่นคำขอ WFH ของตนเอง
    </a>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
