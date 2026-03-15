<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('hr');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$filter  = $_GET['filter'] ?? 'pending';
$allowed = ['pending', 'done', 'all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

if ($filter === 'pending') {
    $where = "WHERE r.status = 'hr_review'";
} elseif ($filter === 'done') {
    $where = "WHERE r.status IN ('deputy_review','doctor_review','approved','rejected')";
} else {
    $where = "WHERE r.status NOT IN ('pending','head_approved')";
}

$result = $conn->query("
    SELECT r.id, r.requester_name, r.requester_role, r.requester_position, r.department,
           r.from_date, r.to_date, r.days_count, r.status, r.created_at, r.hr_assigned_at
    FROM wfh_requests r
    $where
    ORDER BY r.created_at DESC
");
$requests = $result->fetch_all(MYSQLI_ASSOC);

$cntRow = $conn->query("SELECT COUNT(*) AS c FROM wfh_requests WHERE status='hr_review'")->fetch_assoc();
$pendingCount = $cntRow['c'];

// Global stats (all requests except pending/head_approved = not yet reached HR)
$statsGlobal = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected,
        SUM(CASE WHEN status = 'approved' THEN days_count ELSE 0 END) AS total_days
    FROM wfh_requests
    WHERE status NOT IN ('pending','head_approved')
")->fetch_assoc();

$pageTitle = 'หน้า HR – รายการคำขอ WFH';
include __DIR__ . '/includes/header.php';
?>

<?php if (isset($_GET['assigned'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle-fill me-2"></i>รายงานต่อคำขอเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (isset($_GET['cancelled'])): ?>
<div class="alert alert-info alert-dismissible fade show">
    <i class="bi bi-info-circle-fill me-2"></i>ยกเลิกคำขอเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (isset($_GET['edited'])): ?>
<div class="alert alert-info alert-dismissible fade show">
    <i class="bi bi-pencil me-2"></i>แก้ไขข้อมูลคำขอเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h4 class="page-title mb-0">
        <i class="bi bi-people me-2 text-primary"></i>รายการคำขอ WFH (ฝ่ายการจัดการเจ้าหน้าที่)
    </h4>
    <div class="d-flex align-items-center gap-2">
        <?php if ($pendingCount > 0): ?>
        <span class="badge bg-danger fs-6"><?= $pendingCount ?> รายการรอรายงานต่อ</span>
        <?php endif; ?>
        <a href="/hr_stats.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-bar-chart-line me-1"></i>ยอดรวมรายบุคคล
        </a>
        <a href="/request_create.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>ยื่นคำขอของตัวเอง
        </a>
    </div>
</div>

<?= statsCards(defaultStats($statsGlobal, 'อนุมัติแล้ว', 'วันที่อนุมัติรวม'), 'ยอดรวมคำขอทั้งระบบ', 'bar-chart') ?>

<ul class="nav nav-tabs mb-4">
    <?php
    $tabs = [
        'pending' => ['label' => 'รอรายงานต่อ',    'icon' => 'hourglass-split'],
        'done'    => ['label' => 'รายงานต่อแล้ว',  'icon' => 'check-circle'],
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
                        <th>บทบาทผู้ยื่น</th>
                        <th>ตำแหน่ง</th>
                        <th>สังกัด</th>
                        <th>ช่วงวันที่ WFH</th>
                        <th class="text-center">วัน</th>
                        <th>สถานะ</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $i => $r): ?>
                    <tr <?= $r['status'] === 'hr_review' ? 'class="table-warning"' : '' ?>>
                        <td class="ps-4 text-muted"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($r['requester_name']) ?></td>
                        <td>
                            <?php
                            $roleMap = ['staff'=>'เจ้าหน้าที่','head'=>'หัวหน้ากลุ่มงาน','deputy'=>'รองนายแพทย์ฯ'];
                            $rr = $r['requester_role'] ?? 'staff';
                            echo '<span class="badge bg-secondary">' . htmlspecialchars($roleMap[$rr] ?? $rr) . '</span>';
                            ?>
                        </td>
                        <td class="small"><?= htmlspecialchars($r['requester_position']) ?></td>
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
                            <?php if ($r['status'] === 'hr_review'): ?>
                            <a href="/hr_edit.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-secondary me-1" title="แก้ไขคำขอ">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="/hr_assign.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-warning text-dark">
                                <i class="bi bi-send me-1"></i>รายงานต่อ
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
