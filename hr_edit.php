<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('hr');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: /hr_requests.php');
    exit;
}

// HR can edit any request still in hr_review
$stmt = $conn->prepare("SELECT * FROM wfh_requests WHERE id = ? AND status = 'hr_review'");
$stmt->bind_param('i', $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    header('Location: /hr_requests.php?error=notfound');
    exit;
}

$reasons = [
    'วิกฤตฝุ่นละออง PM2.5 สูงเกินมาตรฐาน',
    'ภัยพิบัติทางธรรมชาติ',
    'การแพร่ระบาดของโรค COVID-19',
    'มีพฤติการณ์ที่จำเป็นและเห็นสมควร',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $written_at    = trim($_POST['written_at']        ?? '');
    $written_date  = $_POST['written_date']            ?? '';
    $requester_name = trim($_POST['requester_name']   ?? '');
    $requester_pos = trim($_POST['requester_position'] ?? '');
    $department    = trim($_POST['department']         ?? '');
    $reason        = trim($_POST['reason']             ?? '');
    $custom_reason = trim($_POST['custom_reason']      ?? '');
    $from_date     = $_POST['from_date']               ?? '';
    $to_date       = $_POST['to_date']                 ?? '';
    $working_days  = (int)($_POST['working_days']      ?? 0);
    $phone         = trim($_POST['phone']              ?? '');
    $line_id       = trim($_POST['line_id']            ?? '');
    $other_app     = trim($_POST['other_app']          ?? '');

    if (!$written_at)     $errors[] = 'กรุณากรอกสถานที่เขียน';
    if (!$written_date)   $errors[] = 'กรุณาระบุวันที่เขียน';
    if (!$requester_name) $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    if (!$requester_pos)  $errors[] = 'กรุณากรอกตำแหน่ง';
    if (!$department)     $errors[] = 'กรุณากรอกสังกัด';
    if (!$reason)         $errors[] = 'กรุณาเลือกเหตุผล';
    if ($reason === 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร' && !$custom_reason)
                          $errors[] = 'กรุณาระบุเหตุผล (พฤติการณ์)';
    if (!$from_date)      $errors[] = 'กรุณาระบุวันที่เริ่มต้น';
    if (!$to_date)        $errors[] = 'กรุณาระบุวันที่สิ้นสุด';
    if ($from_date && $to_date && $from_date > $to_date)
                          $errors[] = 'วันที่เริ่มต้นต้องไม่เกินวันที่สิ้นสุด';

    if (empty($errors)) {
        $days = (int)((strtotime($to_date) - strtotime($from_date)) / 86400) + 1;

        $stmt = $conn->prepare("
            UPDATE wfh_requests
            SET written_at = ?, written_date = ?,
                requester_name = ?, requester_position = ?,
                department = ?, reason = ?, custom_reason = ?,
                from_date = ?, to_date = ?, days_count = ?, working_days = ?,
                phone = ?, line_id = ?, other_app = ?
            WHERE id = ? AND status = 'hr_review'
        ");
        $stmt->bind_param('sssssssssiisssi',
            $written_at, $written_date,
            $requester_name, $requester_pos,
            $department, $reason, $custom_reason,
            $from_date, $to_date, $days, $working_days,
            $phone, $line_id, $other_app,
            $id
        );
        $stmt->execute();
        $stmt->close();
        header("Location: /hr_requests.php?edited=1");
        exit;
    }

    // Repopulate from POST on error
    $req = array_merge($req, [
        'written_at' => $written_at, 'written_date' => $written_date,
        'requester_name' => $requester_name, 'requester_position' => $requester_pos,
        'department' => $department, 'reason' => $reason, 'custom_reason' => $custom_reason,
        'from_date' => $from_date, 'to_date' => $to_date, 'working_days' => $working_days,
        'phone' => $phone, 'line_id' => $line_id, 'other_app' => $other_app,
    ]);
}

$pageTitle = 'แก้ไขคำขอ WFH (HR)';
include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
<div class="col-lg-9">

<div class="d-flex align-items-center mb-4 gap-3">
    <a href="/hr_requests.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="page-title mb-0">
        <i class="bi bi-pencil-square me-2 text-warning"></i>แก้ไขคำขอ WFH #<?= $req['id'] ?> (HR)
    </h4>
    <?= statusBadge($req['status']) ?>
</div>

<div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill"></i>
    <div>
        แก้ไขข้อมูลคำขอของ <strong><?= htmlspecialchars($req['requester_name']) ?></strong>
        — สถานะจะยังคงเป็น <strong>รอ HR รายงานต่อ</strong>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<form method="POST">

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-geo-alt me-2 text-primary"></i>ข้อมูลหัวบันทึก
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">เขียนที่ <span class="text-danger">*</span></label>
                <input type="text" name="written_at" class="form-control"
                       value="<?= htmlspecialchars($req['written_at']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">วันที่ <span class="text-danger">*</span></label>
                <input type="date" name="written_date" class="form-control"
                       value="<?= htmlspecialchars($req['written_date']) ?>" required>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-person-badge me-2 text-primary"></i>ข้อมูลผู้ยื่นคำขอ
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                <input type="text" name="requester_name" class="form-control"
                       value="<?= htmlspecialchars($req['requester_name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">ตำแหน่ง <span class="text-danger">*</span></label>
                <input type="text" name="requester_position" class="form-control"
                       value="<?= htmlspecialchars($req['requester_position']) ?>" required>
            </div>
            <div class="col-md-12">
                <label class="form-label">สังกัด <span class="text-danger">*</span></label>
                <input type="text" name="department" class="form-control"
                       value="<?= htmlspecialchars($req['department']) ?>" required>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-card-checklist me-2 text-primary"></i>เหตุผลการขออนุมัติ (เนื่องจาก)
    </div>
    <div class="card-body">
        <div class="row g-2">
            <?php foreach ($reasons as $r): ?>
            <div class="col-12">
                <div class="form-check border rounded p-3 <?= ($req['reason'] === $r) ? 'border-primary bg-primary bg-opacity-5' : '' ?>">
                    <input class="form-check-input" type="radio" name="reason"
                           id="reason_<?= md5($r) ?>" value="<?= htmlspecialchars($r) ?>"
                           <?= ($req['reason'] === $r) ? 'checked' : '' ?> required>
                    <label class="form-check-label w-100" for="reason_<?= md5($r) ?>">
                        <?= htmlspecialchars($r) ?>
                    </label>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-3" id="customReasonBox"
             style="display:<?= ($req['reason'] === 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร') ? 'block' : 'none' ?>">
            <label class="form-label">ระบุเหตุผล <span class="text-danger">*</span></label>
            <textarea name="custom_reason" class="form-control" rows="2"><?= htmlspecialchars($req['custom_reason'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-calendar-range me-2 text-primary"></i>ช่วงเวลาปฏิบัติงานนอกสถานที่
    </div>
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">ตั้งแต่วันที่ <span class="text-danger">*</span></label>
                <input type="date" name="from_date" id="from_date" class="form-control"
                       value="<?= htmlspecialchars($req['from_date']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">ถึงวันที่ <span class="text-danger">*</span></label>
                <input type="date" name="to_date" id="to_date" class="form-control"
                       value="<?= htmlspecialchars($req['to_date']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">จำนวนวัน (รวม)</label>
                <div class="input-group">
                    <input type="text" id="days_display" class="form-control bg-light" readonly
                           value="<?= $req['days_count'] ?>">
                    <span class="input-group-text">วัน</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">จำนวนวันทำการ <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="number" name="working_days" id="working_days" class="form-control"
                           min="1" value="<?= (int)$req['working_days'] ?>" required>
                    <span class="input-group-text">วัน</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-telephone me-2 text-primary"></i>ข้อมูลการติดต่อ
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label"><span class="badge bg-secondary me-1">1</span>เบอร์โทรศัพท์</label>
                <input type="text" name="phone" class="form-control"
                       value="<?= htmlspecialchars($req['phone'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label"><span class="badge bg-secondary me-1">2</span>Line</label>
                <input type="text" name="line_id" class="form-control"
                       value="<?= htmlspecialchars($req['line_id'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label"><span class="badge bg-secondary me-1">3</span>Application อื่นๆ</label>
                <input type="text" name="other_app" class="form-control"
                       value="<?= htmlspecialchars($req['other_app'] ?? '') ?>">
            </div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 justify-content-end mb-4">
    <a href="/hr_requests.php" class="btn btn-outline-secondary">ยกเลิก</a>
    <a href="/hr_assign.php?id=<?= $req['id'] ?>" class="btn btn-outline-warning">
        <i class="bi bi-send me-1"></i>ไปรายงานต่อ
    </a>
    <button type="submit" class="btn btn-warning px-4">
        <i class="bi bi-save me-2"></i>บันทึกการแก้ไข
    </button>
</div>
</form>

</div>
</div>

<script>
function calcDays() {
    const from = document.getElementById('from_date').value;
    const to   = document.getElementById('to_date').value;
    if (from && to && to >= from) {
        const d = Math.round((new Date(to) - new Date(from)) / 86400000) + 1;
        document.getElementById('days_display').value = d;
    } else {
        document.getElementById('days_display').value = '';
    }
}
document.getElementById('from_date').addEventListener('change', calcDays);
document.getElementById('to_date').addEventListener('change', calcDays);

document.querySelectorAll('input[name="reason"]').forEach(el => {
    el.addEventListener('change', function() {
        const box = document.getElementById('customReasonBox');
        const show = this.value === 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร';
        box.style.display = show ? 'block' : 'none';
        box.querySelector('textarea').required = show;
        document.querySelectorAll('.form-check').forEach(fc => {
            fc.classList.remove('border-primary','bg-primary','bg-opacity-5');
        });
        this.closest('.form-check').classList.add('border-primary','bg-primary','bg-opacity-5');
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
