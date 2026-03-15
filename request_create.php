<?php
require_once __DIR__ . '/includes/auth.php';
requireRoles(['staff', 'head', 'deputy', 'hr']);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user   = currentUser();
$errors = [];

// Load head users for staff selection (from office_info)
$headUsers = [];
if ($user['role'] === 'staff') {
    $hRes = $conn->query("
        SELECT id,
               CONCAT(firstname, ' ', lastname) AS full_name,
               position_name AS position
        FROM office_info
        WHERE group_type = 2
          AND (workgroup_code IS NULL OR workgroup_code != '0010')
        ORDER BY firstname, lastname
    ");
    $headUsers = $hRes->fetch_all(MYSQLI_ASSOC);
}

$reasons = [
    'วิกฤตฝุ่นละออง PM2.5 สูงเกินมาตรฐาน',
    'ภัยพิบัติทางธรรมชาติ',
    'การแพร่ระบาดของโรค COVID-19',
    'มีพฤติการณ์ที่จำเป็นและเห็นสมควร',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $written_at    = trim($_POST['written_at']    ?? '');
    $written_date  = $_POST['written_date']        ?? '';
    $requester_name = trim($_POST['requester_name'] ?? '');
    $requester_pos = trim($_POST['requester_position'] ?? '');
    $department    = trim($_POST['department']    ?? '');
    $reason        = trim($_POST['reason']        ?? '');
    $custom_reason = trim($_POST['custom_reason'] ?? '');
    $from_date     = $_POST['from_date']           ?? '';
    $to_date       = $_POST['to_date']             ?? '';
    $working_days  = (int)($_POST['working_days']  ?? 0);
    $phone         = trim($_POST['phone']         ?? '');
    $line_id       = trim($_POST['line_id']       ?? '');
    $other_app     = trim($_POST['other_app']     ?? '');
    $assigned_head_id = (int)($_POST['assigned_head_id'] ?? 0);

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
    if ($user['role'] === 'staff' && !$assigned_head_id)
                          $errors[] = 'กรุณาเลือกหัวหน้ากลุ่มงานที่ต้องการส่งคำขอ';

    if (empty($errors)) {
        $days = (int)((strtotime($to_date) - strtotime($from_date)) / 86400) + 1;

        // Determine initial status based on requester role
        // staff → pending (รอหัวหน้าอนุมัติ)
        // head/deputy/hr → hr_review (ข้ามขั้นตอนหัวหน้า ไป HR มอบหมายโดยตรง)
        $requester_role = $user['role'];
        $initial_status = 'pending';
        if (in_array($requester_role, ['head', 'deputy', 'hr'])) {
            $initial_status = 'hr_review';
        }

        // For staff: save assigned head; for others: null
        $headId = ($requester_role === 'staff' && $assigned_head_id) ? $assigned_head_id : null;

        $stmt = $conn->prepare("
            INSERT INTO wfh_requests
                (user_id, requester_role, status, written_at, written_date, requester_name, requester_position,
                 department, reason, custom_reason,
                 from_date, to_date, days_count, working_days,
                 phone, line_id, other_app, head_user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('isssssssssssiisssi',
            $user['id'], $requester_role, $initial_status,
            $written_at, $written_date, $requester_name, $requester_pos,
            $department, $reason, $custom_reason,
            $from_date, $to_date, $days, $working_days,
            $phone, $line_id, $other_app, $headId
        );
        $stmt->execute();
        $newId = $conn->insert_id;
        $stmt->close();
        header("Location: /request_view.php?id=$newId&new=1");
        exit;
    }
}

$today     = date('Y-m-d');
$pageTitle = 'ยื่นคำขอ WFH';
switch ($user['role']) {
    case 'head':   $backUrl = '/head_requests.php';   break;
    case 'deputy': $backUrl = '/deputy_requests.php'; break;
    case 'hr':     $backUrl = '/hr_requests.php';     break;
    default:       $backUrl = '/staff_requests.php';
}
include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
<div class="col-lg-9">

<div class="d-flex align-items-center mb-4 gap-3">
    <a href="<?= $backUrl ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="page-title mb-0">
        <i class="bi bi-file-earmark-plus me-2 text-primary"></i>ยื่นคำขออนุญาตปฏิบัติงานนอกสถานที่
    </h4>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" id="wfhForm">

<?php if ($user['role'] === 'staff'): ?>
<!-- เลือกหัวหน้ากลุ่มงาน -->
<div class="card mb-4 border-primary">
    <div class="card-header bg-primary text-white">
        <i class="bi bi-person-check me-2"></i>เลือกหัวหน้ากลุ่มงาน <span class="opacity-75 small">(ผู้อนุมัติขั้นแรก)</span>
    </div>
    <div class="card-body">
        <?php if (empty($headUsers)): ?>
        <div class="alert alert-warning mb-0">
            <i class="bi bi-exclamation-triangle me-2"></i>ไม่พบข้อมูลหัวหน้ากลุ่มงานในระบบ กรุณาติดต่อผู้ดูแลระบบ
        </div>
        <?php else: ?>
        <label class="form-label fw-semibold">หัวหน้ากลุ่มงาน <span class="text-danger">*</span></label>
        <select name="assigned_head_id" class="form-select form-select-lg" required>
            <option value="">-- กรุณาเลือกหัวหน้ากลุ่มงาน --</option>
            <?php foreach ($headUsers as $h): ?>
            <option value="<?= $h['id'] ?>"
                <?= (isset($_POST['assigned_head_id']) && (int)$_POST['assigned_head_id'] === $h['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($h['full_name']) ?>
                <?php if ($h['position']): ?> — <?= htmlspecialchars($h['position']) ?><?php endif; ?>
            </option>
            <?php endforeach; ?>
        </select>
        <div class="form-text mt-2">
            <i class="bi bi-info-circle me-1"></i>คำขอจะถูกส่งไปยังหัวหน้าที่เลือกเพื่ออนุมัติขั้นแรก
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- ข้อมูลหัวบันทึก -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-geo-alt me-2"></i>ข้อมูลหัวบันทึก
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">เขียนที่ <span class="text-danger">*</span></label>
                <input type="text" name="written_at" class="form-control"
                       value="<?= htmlspecialchars($_POST['written_at'] ?? 'สำนักงานสาธารณสุขจังหวัดนนทบุรี') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">วันที่ <span class="text-danger">*</span></label>
                <input type="date" name="written_date" class="form-control"
                       value="<?= htmlspecialchars($_POST['written_date'] ?? $today) ?>" required>
            </div>
        </div>
    </div>
</div>

<!-- ข้อมูลผู้ยื่น -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-person-badge me-2"></i>ข้อมูลผู้ยื่นคำขอ
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                <input type="text" name="requester_name" class="form-control"
                       value="<?= htmlspecialchars($_POST['requester_name'] ?? $user['full_name']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">ตำแหน่ง <span class="text-danger">*</span></label>
                <input type="text" name="requester_position" class="form-control"
                       value="<?= htmlspecialchars($_POST['requester_position'] ?? $user['position']) ?>" required>
            </div>
            <div class="col-md-12">
                <label class="form-label">สังกัด <span class="text-danger">*</span></label>
                <input type="text" name="department" class="form-control"
                       placeholder="ระบุหน่วยงาน/กลุ่มงานที่สังกัด"
                       value="<?= htmlspecialchars($_POST['department'] ?? $user['department']) ?>" required>
            </div>
        </div>
    </div>
</div>

<!-- เหตุผล -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-card-checklist me-2"></i>เหตุผลการขออนุมัติ (เนื่องจาก)
    </div>
    <div class="card-body">
        <div class="row g-2">
            <?php foreach ($reasons as $r): ?>
            <div class="col-12">
                <div class="form-check border rounded p-3 <?= (($_POST['reason'] ?? '') === $r) ? 'border-primary bg-primary bg-opacity-5' : '' ?>">
                    <input class="form-check-input" type="radio" name="reason"
                           id="reason_<?= md5($r) ?>" value="<?= htmlspecialchars($r) ?>"
                           <?= (($_POST['reason'] ?? '') === $r) ? 'checked' : '' ?>
                           required>
                    <label class="form-check-label w-100 d-flex align-items-center gap-2"
                           for="reason_<?= md5($r) ?>">
                        <span class="text-primary">○</span>
                        <?= htmlspecialchars($r) ?>
                        <?php if ($r === 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร'): ?>
                        <span class="text-muted small">(ระบุ)</span>
                        <?php endif; ?>
                    </label>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <!-- Custom reason text field -->
        <div class="mt-3" id="customReasonBox"
             style="display:<?= (($_POST['reason'] ?? '') === 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร') ? 'block' : 'none' ?>">
            <label class="form-label">ระบุเหตุผล (พฤติการณ์ที่จำเป็น) <span class="text-danger">*</span></label>
            <textarea name="custom_reason" class="form-control" rows="2"
                      placeholder="ระบุเหตุผลที่จำเป็นและเห็นสมควร..."
                ><?= htmlspecialchars($_POST['custom_reason'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<!-- ช่วงเวลา -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-calendar-range me-2"></i>ช่วงเวลาปฏิบัติงานนอกสถานที่
    </div>
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">ตั้งแต่วันที่ <span class="text-danger">*</span></label>
                <input type="date" name="from_date" id="from_date" class="form-control"
                       value="<?= htmlspecialchars($_POST['from_date'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">ถึงวันที่ <span class="text-danger">*</span></label>
                <input type="date" name="to_date" id="to_date" class="form-control"
                       value="<?= htmlspecialchars($_POST['to_date'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">จำนวนวัน (รวม)</label>
                <div class="input-group">
                    <input type="text" id="days_display" class="form-control bg-light" readonly
                           value="<?= (isset($_POST['from_date'], $_POST['to_date']) && $_POST['from_date'] && $_POST['to_date'])
                               ? ((int)((strtotime($_POST['to_date'])-strtotime($_POST['from_date']))/86400)+1) : '' ?>">
                    <span class="input-group-text">วัน</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">จำนวนวันทำการ <span class="text-danger">*</span></label>
                <div class="input-group">
                    <input type="number" name="working_days" id="working_days" class="form-control"
                           min="1" placeholder="0"
                           value="<?= htmlspecialchars($_POST['working_days'] ?? '') ?>" required>
                    <span class="input-group-text">วัน</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ข้อมูลติดต่อ -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-telephone me-2"></i>ข้อมูลการติดต่อ
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label"><span class="badge bg-secondary me-1">1</span>เบอร์โทรศัพท์</label>
                <input type="text" name="phone" class="form-control"
                       placeholder="เช่น 081-234-5678"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label"><span class="badge bg-secondary me-1">2</span>Line</label>
                <input type="text" name="line_id" class="form-control"
                       placeholder="Line ID"
                       value="<?= htmlspecialchars($_POST['line_id'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label"><span class="badge bg-secondary me-1">3</span>Application อื่นๆ</label>
                <input type="text" name="other_app" class="form-control"
                       placeholder="เช่น Zoom, Teams"
                       value="<?= htmlspecialchars($_POST['other_app'] ?? '') ?>">
            </div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 justify-content-end mb-4">
    <a href="<?= $backUrl ?>" class="btn btn-outline-secondary">ยกเลิก</a>
    <button type="submit" class="btn btn-primary px-4">
        <i class="bi bi-send me-2"></i>ส่งคำขอ
    </button>
</div>

</form>
</div>
</div>

<script>
// คำนวณวันรวม
function calcDays() {
    const from = document.getElementById('from_date').value;
    const to   = document.getElementById('to_date').value;
    if (from && to && to >= from) {
        const d = Math.round((new Date(to) - new Date(from)) / 86400000) + 1;
        document.getElementById('days_display').value = d;
        // auto-fill working days ถ้ายังว่าง
        const wd = document.getElementById('working_days');
        if (!wd.value) wd.value = d;
    } else {
        document.getElementById('days_display').value = '';
    }
}
document.getElementById('from_date').addEventListener('change', calcDays);
document.getElementById('to_date').addEventListener('change', calcDays);

// แสดง/ซ่อน custom reason
document.querySelectorAll('input[name="reason"]').forEach(el => {
    el.addEventListener('change', function() {
        const box = document.getElementById('customReasonBox');
        const show = this.value === 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร';
        box.style.display = show ? 'block' : 'none';
        const ta = box.querySelector('textarea');
        ta.required = show;

        // highlight selected
        document.querySelectorAll('.form-check').forEach(fc => {
            fc.classList.remove('border-primary','bg-primary','bg-opacity-5');
        });
        this.closest('.form-check').classList.add('border-primary','bg-primary','bg-opacity-5');
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
