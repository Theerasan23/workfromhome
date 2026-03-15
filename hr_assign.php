<?php
require_once __DIR__ . '/includes/auth.php';
requireRole('hr');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM wfh_requests WHERE id = ? AND status = 'hr_review'");
$stmt->bind_param('i', $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    header('Location: /hr_requests.php');
    exit;
}

$requester_role = $req['requester_role'] ?? 'staff';

// Load assignable users based on requester role
// deputy-submitted -> assign to doctor only
// head-submitted   -> assign to deputy + pre-select doctor
// staff/hr-submitted -> assign to deputy only
if ($requester_role === 'deputy') {
    $assignRole = 'doctor';
    $assignLabel = 'นายแพทย์สาธารณสุขจังหวัด';
} else {
    $assignRole = 'deputy';
    $assignLabel = 'รองนายแพทย์สาธารณสุขจังหวัด';
}

// Map role label → group_type for office_info query
$assignGroupType = ($assignRole === 'doctor') ? 98 : 12;

$usersResult = $conn->query("
    SELECT id,
           CONCAT(firstname, ' ', lastname) AS full_name,
           position_name AS position
    FROM office_info
    WHERE group_type = $assignGroupType
      AND (workgroup_code IS NULL OR workgroup_code != '0010')
    ORDER BY firstname, lastname
");
$assignUsers = $usersResult->fetch_all(MYSQLI_ASSOC);

// For head-submitted: also load doctors so HR can pre-assign doctor
$doctorUsers = [];
if ($requester_role === 'head') {
    $drResult = $conn->query("
        SELECT id,
               CONCAT(firstname, ' ', lastname) AS full_name,
               position_name AS position
        FROM office_info
        WHERE group_type = 98
          AND (workgroup_code IS NULL OR workgroup_code != '0010')
        ORDER BY firstname, lastname
    ");
    $doctorUsers = $drResult->fetch_all(MYSQLI_ASSOC);
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assigned_id    = (int)($_POST['assigned_id'] ?? 0);
    $assigned_doctor = (int)($_POST['assigned_doctor'] ?? 0);
    $hr_note        = trim($_POST['hr_note'] ?? '');

    if (!$assigned_id) {
        $errors[] = 'กรุณาเลือก' . $assignLabel;
    } else {
        $chk = $conn->prepare("SELECT id FROM office_info WHERE id = ? AND group_type = ?");
        $chk->bind_param('ii', $assigned_id, $assignGroupType);
        $chk->execute();
        $valid = $chk->get_result()->fetch_assoc();
        $chk->close();
        if (!$valid) $errors[] = 'ผู้ใช้ที่เลือกไม่ถูกต้อง';
    }

    // For head-submitted, doctor must also be selected
    if ($requester_role === 'head') {
        if (!$assigned_doctor) {
            $errors[] = 'กรุณาเลือกนายแพทย์สาธารณสุขจังหวัดที่จะพิจารณาขั้นสุดท้าย';
        } else {
            $chkDr = $conn->prepare("SELECT id FROM office_info WHERE id = ? AND group_type = 98");
            $chkDr->bind_param('i', $assigned_doctor);
            $chkDr->execute();
            $validDr = $chkDr->get_result()->fetch_assoc();
            $chkDr->close();
            if (!$validDr) $errors[] = 'นายแพทย์ที่เลือกไม่ถูกต้อง';
        }
    }

    if (empty($errors)) {
        $now = date('Y-m-d H:i:s');

        if ($requester_role === 'deputy') {
            // Assign directly to doctor
            $stmt = $conn->prepare("
                UPDATE wfh_requests
                SET status = 'doctor_review',
                    hr_user_id = ?,
                    hr_note = ?,
                    hr_assigned_at = ?,
                    doctor_user_id = ?
                WHERE id = ? AND status = 'hr_review'
            ");
            $stmt->bind_param('issii', $user['id'], $hr_note, $now, $assigned_id, $id);
        } elseif ($requester_role === 'head') {
            // Assign to deputy + pre-save doctor_user_id for later routing
            $stmt = $conn->prepare("
                UPDATE wfh_requests
                SET status = 'deputy_review',
                    hr_user_id = ?,
                    hr_note = ?,
                    hr_assigned_at = ?,
                    assigned_deputy_id = ?,
                    doctor_user_id = ?
                WHERE id = ? AND status = 'hr_review'
            ");
            $stmt->bind_param('issiii', $user['id'], $hr_note, $now, $assigned_id, $assigned_doctor, $id);
        } else {
            // staff/hr: assign to deputy only
            $stmt = $conn->prepare("
                UPDATE wfh_requests
                SET status = 'deputy_review',
                    hr_user_id = ?,
                    hr_note = ?,
                    hr_assigned_at = ?,
                    assigned_deputy_id = ?
                WHERE id = ? AND status = 'hr_review'
            ");
            $stmt->bind_param('issii', $user['id'], $hr_note, $now, $assigned_id, $id);
        }
        $stmt->execute();
        $stmt->close();
        header("Location: /hr_requests.php?assigned=1");
        exit;
    }
}

$pageTitle = 'รายงานต่อคำขอ WFH';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex align-items-center mb-4 gap-3">
    <a href="/hr_requests.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="mb-0">
        <i class="bi bi-send me-2 text-warning"></i>รายงานต่อคำขอ WFH #<?= $req['id'] ?>
    </h4>
    <?= statusBadge($req['status']) ?>
</div>

<div class="row g-4">
<div class="col-lg-7">
<!-- Request Summary -->
<div class="card mb-4">
    <div class="card-header bg-light fw-semibold">
        <i class="bi bi-file-earmark-text me-2"></i>สรุปคำขอ
    </div>
    <div class="card-body">
        <table class="table table-borderless mb-0">
            <tr><th width="130">ผู้ยื่น</th><td><?= htmlspecialchars($req['requester_name']) ?></td></tr>
            <tr><th>บทบาท</th>
                <td>
                    <?php
                    $roleMap = ['staff'=>'เจ้าหน้าที่','head'=>'หัวหน้ากลุ่มงาน','deputy'=>'รองนายแพทย์ฯ'];
                    echo htmlspecialchars($roleMap[$requester_role] ?? $requester_role);
                    ?>
                </td>
            </tr>
            <tr><th>ตำแหน่ง</th><td><?= htmlspecialchars($req['requester_position']) ?></td></tr>
            <tr><th>สังกัด</th><td><?= htmlspecialchars($req['department']) ?></td></tr>
            <tr><th>ช่วงวันที่</th>
                <td><?= thaiDateFull($req['from_date']) ?> – <?= thaiDateFull($req['to_date']) ?>
                    <span class="badge bg-primary ms-2"><?= $req['days_count'] ?> วัน</span>
                </td>
            </tr>
            <tr><th>เหตุผล</th><td><?= htmlspecialchars($req['reason']) ?><?= $req['custom_reason'] ? ' – ' . htmlspecialchars($req['custom_reason']) : '' ?></td></tr>
        </table>
        <?php if ($req['head_approved_at']): ?>
        <div class="mt-2 p-2 border rounded bg-light small">
            <strong>หัวหน้าอนุมัติ:</strong> <?= htmlspecialchars($req['head_name']) ?> — <?= thaiDateFull($req['head_approved_at']) ?>
        </div>
        <?php endif; ?>
        <div class="mt-2">
            <a href="/request_view.php?id=<?= $req['id'] ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-eye me-1"></i>ดูแบบบันทึกเต็ม
            </a>
        </div>
    </div>
</div>
</div>

<div class="col-lg-5">
<!-- Assign Form -->
<div class="card border-warning">
    <div class="card-header bg-warning text-dark fw-semibold">
        <i class="bi bi-send me-2"></i>รายงานต่อให้<?= htmlspecialchars($assignLabel) ?>
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <?php if ($requester_role === 'deputy'): ?>
        <div class="alert alert-info small mb-3">
            <i class="bi bi-info-circle me-1"></i>คำขอนี้ยื่นโดย <strong>รองนายแพทย์ฯ</strong> — จะส่งตรงไปยังนายแพทย์สาธารณสุขจังหวัด
        </div>
        <?php elseif ($requester_role === 'head'): ?>
        <div class="alert alert-info small mb-3">
            <i class="bi bi-info-circle me-1"></i>คำขอนี้ยื่นโดย <strong>หัวหน้ากลุ่มงาน</strong> — กรุณาเลือกทั้งรองนายแพทย์ฯ (พิจารณาขั้นแรก) และนายแพทย์ฯ (อนุมัติขั้นสุดท้าย)
        </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold">เลือก<?= htmlspecialchars($assignLabel) ?> <span class="text-danger">*</span></label>
                <?php if (empty($assignUsers)): ?>
                <div class="alert alert-warning small">ไม่มี<?= htmlspecialchars($assignLabel) ?>ในระบบ</div>
                <?php else: ?>
                <select name="assigned_id" class="form-select" required>
                    <option value="">-- เลือก<?= htmlspecialchars($assignLabel) ?> --</option>
                    <?php foreach ($assignUsers as $au): ?>
                    <option value="<?= $au['id'] ?>"
                        <?= (isset($_POST['assigned_id']) && $_POST['assigned_id'] == $au['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($au['full_name']) ?>
                        <?php if ($au['position']): ?>(<?= htmlspecialchars($au['position']) ?>)<?php endif; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>

            <?php if ($requester_role === 'head'): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    เลือกนายแพทย์สาธารณสุขจังหวัด (อนุมัติขั้นสุดท้าย) <span class="text-danger">*</span>
                </label>
                <?php if (empty($doctorUsers)): ?>
                <div class="alert alert-warning small">ไม่มีนายแพทย์สาธารณสุขจังหวัดในระบบ</div>
                <?php else: ?>
                <select name="assigned_doctor" class="form-select" required>
                    <option value="">-- เลือกนายแพทย์สาธารณสุขจังหวัด --</option>
                    <?php foreach ($doctorUsers as $dr): ?>
                    <option value="<?= $dr['id'] ?>"
                        <?= (isset($_POST['assigned_doctor']) && $_POST['assigned_doctor'] == $dr['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($dr['full_name']) ?>
                        <?php if ($dr['position']): ?>(<?= htmlspecialchars($dr['position']) ?>)<?php endif; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="mb-4">
                <label class="form-label">หมายเหตุ HR (ถ้ามี)</label>
                <textarea name="hr_note" class="form-control" rows="3"
                          placeholder="ระบุหมายเหตุหรือข้อมูลเพิ่มเติม..."><?= htmlspecialchars($_POST['hr_note'] ?? '') ?></textarea>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-warning text-dark btn-lg"
                    <?= (empty($assignUsers) || ($requester_role === 'head' && empty($doctorUsers))) ? 'disabled' : '' ?>>
                    <i class="bi bi-send me-2"></i>รายงานต่อและส่งต่อ
                </button>
                <a href="/hr_requests.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>กลับ
                </a>
            </div>
        </form>

        <hr class="my-3">
        <div class="d-grid">
            <a href="/hr_cancel.php?id=<?= $req['id'] ?>"
               class="btn btn-outline-danger"
               onclick="return confirm('ยืนยันการยกเลิกคำขอ #<?= $req['id'] ?> ของ <?= htmlspecialchars($req['requester_name']) ?>?')">
                <i class="bi bi-x-circle me-2"></i>ยกเลิกคำขอนี้
            </a>
        </div>
    </div>
</div>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
