<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('doctor');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM wfh_requests WHERE id = ? AND status = 'doctor_review' AND doctor_user_id = ?");
$stmt->bind_param('ii', $id, $user['id']);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    header('Location: /doctor_requests.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result          = isset($_POST['result']) ? (int)$_POST['result'] : -1;
    $doctor_note     = trim($_POST['doctor_note']     ?? '');
    $doctor_name     = trim($_POST['doctor_name']     ?? '');
    $doctor_position = trim($_POST['doctor_position'] ?? '');

    if (!in_array($result, [0, 1])) {
        $errors[] = 'กรุณาเลือกผลการพิจารณา';
    }
    if (!$doctor_name)     $errors[] = 'กรุณากรอกชื่อ-นามสกุลนายแพทย์ฯ';
    if (!$doctor_position) $errors[] = 'กรุณากรอกตำแหน่ง';

    if (empty($errors)) {
        $now       = date('Y-m-d H:i:s');
        $newStatus = $result === 1 ? 'approved' : 'rejected';

        $stmt = $conn->prepare("
            UPDATE wfh_requests
            SET status = ?,
                doctor_user_id = ?,
                doctor_name = ?,
                doctor_position = ?,
                doctor_result = ?,
                doctor_approved_at = ?,
                doctor_note = ?
            WHERE id = ? AND status = 'doctor_review' AND doctor_user_id = ?
        ");
        $stmt->bind_param('sississii',
            $newStatus, $user['id'], $doctor_name, $doctor_position,
            $result, $now, $doctor_note, $id, $user['id']
        );
        $stmt->execute();
        $stmt->close();
        header("Location: /doctor_requests.php?approved=1");
        exit;
    }
}

$requester_role = $req['requester_role'] ?? 'staff';
$pageTitle = 'พิจารณาคำขอ WFH (นายแพทย์สาธารณสุขจังหวัด)';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-3">
    <a href="/doctor_requests.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="mb-0">
        <i class="bi bi-person-badge-fill me-2 text-primary"></i>พิจารณาคำขอ WFH #<?= $req['id'] ?>
    </h4>
    <?= statusBadge($req['status']) ?>
</div>

<div class="row g-4">
<div class="col-lg-7">

<!-- Request Detail -->
<div class="card mb-4">
    <div class="card-header bg-light fw-semibold">
        <i class="bi bi-file-earmark-text me-2"></i>รายละเอียดคำขอ
    </div>
    <div class="card-body" style="font-family: 'TH Sarabun New', 'Sarabun', serif; font-size: 16px; line-height: 1.9;">
        <div class="d-flex justify-content-end mb-1 text-muted small">
            เขียนที่ <?= htmlspecialchars($req['written_at']) ?> &nbsp;|&nbsp; วันที่ <?= thaiDateFull($req['written_date']) ?>
        </div>
        <table class="table table-borderless mb-2 small">
            <tr><td width="120"><strong>เรื่อง</strong></td><td>ขออนุญาตปฏิบัติงานนอกสถานที่ตั้ง</td></tr>
            <tr><td><strong>เรียน</strong></td><td>นายแพทย์สาธารณสุขจังหวัดนนทบุรี</td></tr>
        </table>
        <div class="border-top pt-3">
            <p class="mb-1">ข้าพเจ้า <strong><?= htmlspecialchars($req['requester_name']) ?></strong>
               &nbsp; ตำแหน่ง <strong><?= htmlspecialchars($req['requester_position']) ?></strong></p>
            <p class="mb-1">สังกัด <strong><?= htmlspecialchars($req['department']) ?></strong></p>
            <p class="mb-1">
                ขออนุญาตปฏิบัติงานนอกสถานที่ตั้ง
                ตั้งแต่ <strong><?= thaiDateFull($req['from_date']) ?></strong>
                ถึง <strong><?= thaiDateFull($req['to_date']) ?></strong>
                เป็นจำนวน <strong><?= $req['days_count'] ?> วัน</strong>
            </p>
            <p class="mb-1 mt-2">ข้อมูลการติดต่อ</p>
            <p class="mb-0 ms-3">1. เบอร์โทร : <?= htmlspecialchars($req['phone'] ?: '-') ?></p>
            <p class="mb-0 ms-3">2. Line : <?= htmlspecialchars($req['line_id'] ?: '-') ?></p>
            <p class="mb-3 ms-3">3. Application อื่นๆ : <?= htmlspecialchars($req['other_app'] ?: '-') ?></p>
        </div>
        <a href="/request_view.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-eye me-1"></i>ดูแบบบันทึกเต็ม
        </a>
    </div>
</div>

<!-- Previous Approvals -->
<?php if ($requester_role === 'head' && $req['deputy_approved_at']): ?>
<div class="card border-info mb-3">
    <div class="card-header bg-info bg-opacity-10 text-info fw-semibold">
        <i class="bi bi-person-check me-2"></i>รองนายแพทย์ฯ ได้อนุมัติแล้ว
    </div>
    <div class="card-body">
        <div class="row g-2 small">
            <div class="col-6"><strong>ชื่อ-นามสกุล:</strong><br><?= htmlspecialchars($req['deputy_name']) ?></div>
            <div class="col-6"><strong>ตำแหน่ง:</strong><br><?= htmlspecialchars($req['deputy_position']) ?></div>
            <div class="col-12"><strong>วันที่อนุมัติ:</strong> <?= thaiDateFull($req['deputy_approved_at']) ?></div>
            <?php if ($req['deputy_note']): ?>
            <div class="col-12"><strong>หมายเหตุ:</strong> <?= htmlspecialchars($req['deputy_note']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php elseif ($requester_role === 'deputy'): ?>
<div class="alert alert-info small">
    <i class="bi bi-info-circle me-1"></i>คำขอนี้ยื่นโดย <strong>รองนายแพทย์ฯ</strong> — HR มอบหมายให้ท่านพิจารณาโดยตรง
</div>
<?php endif; ?>

<?php if ($req['hr_note']): ?>
<div class="card border-secondary mb-3">
    <div class="card-header bg-secondary bg-opacity-10 fw-semibold">
        <i class="bi bi-person-lines-fill me-2"></i>หมายเหตุจาก HR
    </div>
    <div class="card-body small"><?= htmlspecialchars($req['hr_note']) ?></div>
</div>
<?php endif; ?>

</div>

<!-- Doctor Decision Form -->
<div class="col-lg-5">
<div class="card border-success">
    <div class="card-header bg-success text-white fw-semibold">
        <i class="bi bi-clipboard-check me-2"></i>ผลการพิจารณา (นายแพทย์สาธารณสุขจังหวัด)
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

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
                <label class="form-label fw-semibold">ผลการพิจารณา <span class="text-danger">*</span></label>

                <div class="d-grid gap-2 mt-2">
                    <div class="form-check border rounded p-3 <?= (isset($_POST['result']) && $_POST['result'] == '1') ? 'border-success bg-success bg-opacity-10' : '' ?>">
                        <input class="form-check-input" type="radio" name="result" id="result1" value="1"
                               <?= (isset($_POST['result']) && $_POST['result'] == '1') ? 'checked' : '' ?> required>
                        <label class="form-check-label w-100" for="result1">
                            <span class="badge bg-success me-2 fs-6">1</span>
                            <strong class="text-success">อนุมัติ</strong>
                            <div class="small text-muted mt-1">อนุญาตให้ปฏิบัติงานนอกสถานที่ตั้ง</div>
                        </label>
                    </div>
                    <div class="form-check border rounded p-3 <?= (isset($_POST['result']) && $_POST['result'] == '0') ? 'border-danger bg-danger bg-opacity-10' : '' ?>">
                        <input class="form-check-input" type="radio" name="result" id="result0" value="0"
                               <?= (isset($_POST['result']) && $_POST['result'] == '0') ? 'checked' : '' ?>>
                        <label class="form-check-label w-100" for="result0">
                            <span class="badge bg-danger me-2 fs-6">0</span>
                            <strong class="text-danger">ไม่อนุมัติ</strong>
                            <div class="small text-muted mt-1">ไม่อนุญาตให้ปฏิบัติงานนอกสถานที่ตั้ง</div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">หมายเหตุ / เหตุผล (ถ้ามี)</label>
                <textarea name="doctor_note" class="form-control" rows="3"
                          placeholder="ระบุเหตุผลหรือเงื่อนไขเพิ่มเติม..."><?= htmlspecialchars($_POST['doctor_note'] ?? '') ?></textarea>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="bi bi-save me-2"></i>บันทึกผลการพิจารณา
                </button>
                <a href="/doctor_requests.php" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<script>
// Highlight selected option
document.querySelectorAll('input[name="result"]').forEach(el => {
    el.addEventListener('change', function() {
        document.querySelectorAll('.form-check').forEach(c => {
            c.classList.remove('border-success','bg-success','bg-opacity-10','border-danger','bg-danger');
        });
        if (this.value === '1') {
            this.closest('.form-check').classList.add('border-success','bg-success','bg-opacity-10');
        } else {
            this.closest('.form-check').classList.add('border-danger','bg-danger','bg-opacity-10');
        }
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
