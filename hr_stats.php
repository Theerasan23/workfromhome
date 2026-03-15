<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('hr');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

// Filter by department (optional)
$deptFilter = trim($_GET['dept'] ?? '');

// Global stats
$statsGlobal = $conn->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected,
        SUM(CASE WHEN status = 'approved' THEN days_count ELSE 0 END) AS total_days
    FROM wfh_requests
    WHERE status NOT IN ('pending','head_approved')
")->fetch_assoc();

// All distinct departments for filter dropdown
$deptRows = $conn->query("
    SELECT DISTINCT department FROM wfh_requests
    WHERE status NOT IN ('pending','head_approved')
    ORDER BY department ASC
")->fetch_all(MYSQLI_ASSOC);

// Per-person breakdown
$havingDept = $deptFilter ? "HAVING department = '" . $conn->real_escape_string($deptFilter) . "'" : '';
$perPerson = $conn->query("
    SELECT
        requester_name,
        requester_position,
        requester_role,
        department,
        COUNT(*) AS total,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected,
        SUM(CASE WHEN status = 'approved' THEN days_count ELSE 0 END) AS total_days
    FROM wfh_requests
    WHERE status NOT IN ('pending','head_approved')
    GROUP BY user_id, requester_name, requester_position, requester_role, department
    $havingDept
    ORDER BY total_days DESC, total DESC, requester_name ASC
")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'ยอดรวมรายบุคคล – HR';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-3 flex-wrap">
    <a href="/hr_requests.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="page-title mb-0">
        <i class="bi bi-bar-chart-line me-2 text-primary"></i>ยอดรวมรายบุคคล
    </h4>
</div>

<?= statsCards(defaultStats($statsGlobal, 'อนุมัติแล้ว', 'วันที่อนุมัติรวม'), 'ยอดรวมคำขอทั้งระบบ', 'bar-chart') ?>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="d-flex align-items-center gap-3 flex-wrap">
            <label class="form-label mb-0 fw-semibold text-nowrap">
                <i class="bi bi-funnel me-1 text-secondary"></i>กรองตามสังกัด
            </label>
            <select name="dept" class="form-select form-select-sm" style="max-width:320px">
                <option value="">— ทุกสังกัด —</option>
                <?php foreach ($deptRows as $d): ?>
                <option value="<?= htmlspecialchars($d['department']) ?>"
                    <?= $deptFilter === $d['department'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($d['department']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-search me-1"></i>กรอง
            </button>
            <?php if ($deptFilter): ?>
            <a href="/hr_stats.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x me-1"></i>ล้างตัวกรอง
            </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Per-person table -->
<?php if (empty($perPerson)): ?>
<div class="card">
    <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>ไม่มีข้อมูลในหมวดนี้</p>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-people me-2 text-secondary"></i>
            ยอดรวมรายบุคคล
            <?php if ($deptFilter): ?>
            <span class="badge bg-primary ms-2"><?= htmlspecialchars($deptFilter) ?></span>
            <?php endif; ?>
        </span>
        <span class="text-muted small"><?= count($perPerson) ?> คน</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>บทบาท</th>
                        <th>ตำแหน่ง / สังกัด</th>
                        <th class="text-center">ยื่นทั้งหมด</th>
                        <th class="text-center">อนุมัติ</th>
                        <th class="text-center">ไม่อนุมัติ</th>
                        <th class="text-center">วันที่ได้รับอนุมัติ</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $roleMap = ['staff' => 'เจ้าหน้าที่', 'head' => 'หัวหน้ากลุ่มงาน', 'deputy' => 'รองนายแพทย์ฯ'];
                foreach ($perPerson as $i => $p):
                    $roleLabel = $roleMap[$p['requester_role'] ?? 'staff'] ?? ($p['requester_role'] ?? '-');
                ?>
                <tr>
                    <td class="ps-4 text-muted"><?= $i + 1 ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($p['requester_name']) ?></td>
                    <td>
                        <span class="badge bg-secondary"><?= htmlspecialchars($roleLabel) ?></span>
                    </td>
                    <td class="text-muted">
                        <?= htmlspecialchars($p['requester_position']) ?>
                        <br><span class="small text-secondary"><?= htmlspecialchars($p['department']) ?></span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-primary rounded-pill"><?= (int)$p['total'] ?></span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-success rounded-pill"><?= (int)$p['approved'] ?></span>
                    </td>
                    <td class="text-center">
                        <?php if ((int)$p['rejected'] > 0): ?>
                        <span class="badge bg-danger rounded-pill"><?= (int)$p['rejected'] ?></span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ((int)$p['total_days'] > 0): ?>
                        <span class="badge bg-info text-dark rounded-pill"><?= (int)$p['total_days'] ?> วัน</span>
                        <?php else: ?>
                        <span class="text-muted">—</span>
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
