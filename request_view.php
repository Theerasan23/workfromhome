<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';

$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);
$new  = isset($_GET['new']);

$stmt = $conn->prepare("
    SELECT r.*, u.username
    FROM wfh_requests r
    JOIN users u ON u.id = r.user_id
    WHERE r.id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    http_response_code(404);
    die('ไม่พบข้อมูลคำขอ');
}

// Access control: staff can only see own; others see all
if ($user['role'] === 'staff' && $req['user_id'] != $user['id']) {
    header('Location: /staff_requests.php');
    exit;
}

$requester_role = $req['requester_role'] ?? 'staff';
$status         = $req['status'];

// Build timeline steps based on requester_role
if ($requester_role === 'staff') {
    $steps = [
        [
            'label' => 'ยื่นคำขอ',
            'done'  => true,
            'date'  => $req['created_at'],
            'info'  => '',
            'icon'  => 'file-earmark-plus',
        ],
        [
            'label' => 'หัวหน้ากลุ่มงานอนุมัติ',
            'done'  => in_array($status, ['hr_review','deputy_review','doctor_review','approved','rejected']),
            'date'  => $req['head_approved_at'],
            'info'  => $req['head_approved_at'] ? htmlspecialchars($req['head_name']) : ($status === 'rejected' ? '<span class="text-danger">ไม่ผ่าน</span>' : ''),
            'icon'  => 'person-check',
        ],
        [
            'label' => 'HR ตรวจสอบ / รายงานต่อ',
            'done'  => in_array($status, ['deputy_review','doctor_review','approved','rejected']),
            'date'  => $req['hr_assigned_at'],
            'info'  => '',
            'icon'  => 'people',
        ],
        [
            'label' => 'รองนายแพทย์ฯ พิจารณา',
            'done'  => in_array($status, ['approved','rejected']),
            'date'  => $req['deputy_approved_at'],
            'info'  => $req['deputy_approved_at']
                ? '<span class="fw-semibold ' . ($req['deputy_result'] ? 'text-success' : 'text-danger') . '">' . ($req['deputy_result'] ? '✓ อนุมัติ' : '✗ ไม่อนุมัติ') . '</span>'
                : '',
            'icon'  => 'person-badge',
        ],
    ];
} elseif ($requester_role === 'head') {
    $steps = [
        [
            'label' => 'ยื่นคำขอ',
            'done'  => true,
            'date'  => $req['created_at'],
            'info'  => '',
            'icon'  => 'file-earmark-plus',
        ],
        [
            'label' => 'HR ตรวจสอบ / รายงานต่อ',
            'done'  => in_array($status, ['deputy_review','doctor_review','approved','rejected']),
            'date'  => $req['hr_assigned_at'],
            'info'  => '',
            'icon'  => 'people',
        ],
        [
            'label' => 'รองนายแพทย์ฯ พิจารณา',
            'done'  => in_array($status, ['doctor_review','approved','rejected']),
            'date'  => $req['deputy_approved_at'],
            'info'  => $req['deputy_approved_at']
                ? '<span class="fw-semibold ' . ($req['deputy_result'] ? 'text-success' : 'text-danger') . '">' . ($req['deputy_result'] ? '✓ อนุมัติ' : '✗ ไม่อนุมัติ') . '</span>'
                : '',
            'icon'  => 'person-badge',
        ],
        [
            'label' => 'นายแพทย์ฯ อนุมัติ',
            'done'  => in_array($status, ['approved','rejected']),
            'date'  => $req['doctor_approved_at'],
            'info'  => $req['doctor_approved_at']
                ? '<span class="fw-semibold ' . ($req['doctor_result'] ? 'text-success' : 'text-danger') . '">' . ($req['doctor_result'] ? '✓ อนุมัติ' : '✗ ไม่อนุมัติ') . '</span>'
                : '',
            'icon'  => 'person-badge-fill',
        ],
    ];
} else {
    // deputy submitter
    $steps = [
        [
            'label' => 'ยื่นคำขอ',
            'done'  => true,
            'date'  => $req['created_at'],
            'info'  => '',
            'icon'  => 'file-earmark-plus',
        ],
        [
            'label' => 'HR ตรวจสอบ / รายงานต่อ',
            'done'  => in_array($status, ['doctor_review','approved','rejected']),
            'date'  => $req['hr_assigned_at'],
            'info'  => '',
            'icon'  => 'people',
        ],
        [
            'label' => 'นายแพทย์ฯ อนุมัติ',
            'done'  => in_array($status, ['approved','rejected']),
            'date'  => $req['doctor_approved_at'],
            'info'  => $req['doctor_approved_at']
                ? '<span class="fw-semibold ' . ($req['doctor_result'] ? 'text-success' : 'text-danger') . '">' . ($req['doctor_result'] ? '✓ อนุมัติ' : '✗ ไม่อนุมัติ') . '</span>'
                : '',
            'icon'  => 'person-badge-fill',
        ],
    ];
}

$pageTitle = 'รายละเอียดคำขอ WFH';
include __DIR__ . '/includes/header.php';
?>

<?php if ($new): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle-fill me-2"></i>
    <?php if ($requester_role === 'staff'): ?>
    ส่งคำขอเรียบร้อยแล้ว รอการอนุมัติจากหัวหน้ากลุ่มงาน
    <?php else: ?>
    ส่งคำขอเรียบร้อยแล้ว รอ HR ตรวจสอบและรายงานต่อ
    <?php endif; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (isset($_GET['edited'])): ?>
<div class="alert alert-info alert-dismissible fade show">
    <i class="bi bi-pencil me-2"></i>แก้ไขคำขอเรียบร้อยแล้ว
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex align-items-center mb-4 gap-2 flex-wrap">
    <a href="/dashboard.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h4 class="page-title mb-0">
        <i class="bi bi-file-earmark-text me-2 text-primary"></i>รายละเอียดคำขอ WFH #<?= $req['id'] ?>
    </h4>
    <div class="ms-auto d-flex align-items-center gap-2 flex-wrap">
        <?= statusBadge($req['status']) ?>
        <a href="/pdf_view.php?id=<?= $req['id'] ?>" target="_blank"
           class="btn btn-sm btn-outline-danger">
            <i class="bi bi-file-earmark-pdf me-1"></i>ดู PDF
        </a>
    </div>
</div>

<div class="row g-4">
<div class="col-lg-8">

<!-- Official Form Card -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-file-earmark-text me-2 text-primary"></i>บันทึกข้อความ
    </div>
    <div class="card-body p-4" style="font-family: 'Sarabun', 'TH Sarabun New', serif; font-size: 17px; line-height: 2;">

        <div class="d-flex justify-content-between mb-1">
            <span></span>
            <div class="text-muted" style="font-size:15px">
                เขียนที่ <u><?= htmlspecialchars($req['written_at']) ?></u>
                &nbsp;&nbsp; วันที่ <u><?= thaiDateFull($req['written_date']) ?></u>
            </div>
        </div>

        <p class="text-center fw-bold mb-2" style="font-size:1.1rem; letter-spacing:.04em">บันทึกข้อความ</p>

        <table class="table table-borderless mb-2" style="font-size:16px">
            <tr>
                <td width="100" class="pb-0 pt-0"><strong>เรื่อง</strong></td>
                <td class="pb-0 pt-0">ขออนุญาตปฏิบัติงานนอกสถานที่ตั้ง</td>
            </tr>
            <tr>
                <td class="pt-0"><strong>เรียน</strong></td>
                <td class="pt-0">นายแพทย์สาธารณสุขจังหวัดนนทบุรี</td>
            </tr>
        </table>

        <div class="border-top pt-3">
            <p class="mb-1">
                &emsp;&emsp;ข้าพเจ้า <u><?= htmlspecialchars($req['requester_name']) ?></u>
                &nbsp; ตำแหน่ง <u><?= htmlspecialchars($req['requester_position']) ?></u>
            </p>
            <p class="mb-1">
                สังกัด <u><?= htmlspecialchars($req['department']) ?></u>
            </p>
            <p class="mb-1">มีความประสงค์ขออนุญาตปฏิบัติงานนอกสถานที่ตั้ง</p>
            <p class="mb-1">เนื่องจาก</p>
            <?php
            $reasons_list = [
                'วิกฤตฝุ่นละออง PM2.5 สูงเกินมาตรฐาน',
                'ภัยพิบัติทางธรรมชาติ',
                'การแพร่ระบาดของโรค COVID-19',
                'มีพฤติการณ์ที่จำเป็นและเห็นสมควร',
            ];
            foreach ($reasons_list as $rl): ?>
            <p class="mb-0 ms-4">
                <?= ($req['reason'] === $rl) ? '●' : '○' ?>
                <?= htmlspecialchars($rl) ?>
                <?php if ($rl === 'มีพฤติการณ์ที่จำเป็นและเห็นสมควร' && $req['reason'] === $rl && $req['custom_reason']): ?>
                    <u><?= htmlspecialchars($req['custom_reason']) ?></u>
                <?php endif; ?>
            </p>
            <?php endforeach; ?>
            <p class="mb-1 mt-2">
                ตั้งแต่วันที่ <u><?= thaiDateFull($req['from_date']) ?></u>
                ถึงวันที่ <u><?= thaiDateFull($req['to_date']) ?></u>
                มีกำหนด <u><?= $req['days_count'] ?></u> วัน
                (<u><?= $req['working_days'] ?? '-' ?></u> วันทำการ)
            </p>
            <p class="mb-1">ข้อมูลการติดต่อ</p>
            <p class="mb-0 ms-4">1. เบอร์โทร &nbsp;&nbsp;<u><?= htmlspecialchars($req['phone'] ?: '-') ?></u></p>
            <p class="mb-0 ms-4">2. Line &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<u><?= htmlspecialchars($req['line_id'] ?: '-') ?></u></p>
            <p class="mb-3 ms-4">3. Application อื่นๆ &nbsp;&nbsp;<u><?= htmlspecialchars($req['other_app'] ?: '-') ?></u></p>

            <p class="mb-1">จึงเรียนมาเพื่อโปรดพิจารณา จะเป็นพระคุณยิ่ง</p>

            <div class="d-flex justify-content-end mt-4">
                <div class="text-center" style="min-width:200px">
                    <div style="height:50px"></div>
                    <div>(<?= htmlspecialchars($req['requester_name']) ?>)</div>
                    <div style="font-size:15px"><?= htmlspecialchars($req['requester_position']) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

</div><!-- /col-lg-8 -->

<!-- Right sidebar: Timeline + Notes + Actions -->
<div class="col-lg-4">

    <!-- Approval Timeline -->
    <div class="card mb-3">
        <div class="card-header">
            <i class="bi bi-diagram-3 me-2 text-primary"></i>ขั้นตอนการอนุมัติ
        </div>
        <div class="card-body pt-3 pb-2">
            <ul class="status-timeline">
                <?php
                $totalSteps = count($steps);
                foreach ($steps as $idx => $step):
                    // Determine if this is the "current active" step
                    $isCurrent = !$step['done'] && ($idx === 0 || $steps[$idx-1]['done']);
                    $cls = $step['done'] ? 'done' : ($isCurrent ? 'current' : '');
                ?>
                <li class="<?= $cls ?>">
                    <strong><?= $step['label'] ?></strong>
                    <?php if ($step['date']): ?>
                    <div class="small text-muted"><?= thaiDateFull($step['date']) ?></div>
                    <?php endif; ?>
                    <?php if ($step['info']): ?>
                    <div class="small mt-1"><?= $step['info'] ?></div>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- Final result banner -->
    <?php if ($status === 'approved'): ?>
    <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <strong>อนุมัติแล้ว</strong>
    </div>
    <?php elseif ($status === 'rejected'): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-x-circle-fill fs-5"></i>
        <strong>ไม่อนุมัติ</strong>
    </div>
    <?php endif; ?>

    <!-- Notes cards -->
    <?php if ($req['head_note']): ?>
    <div class="card mb-3" style="border-left: 4px solid #0e8fa8;">
        <div class="card-header" style="background:#e0f5f9; color:#0b6477;">
            <i class="bi bi-chat-left-text me-2"></i>หมายเหตุหัวหน้า
        </div>
        <div class="card-body py-2"><?= htmlspecialchars($req['head_note']) ?></div>
    </div>
    <?php endif; ?>

    <?php if ($req['hr_note']): ?>
    <div class="card mb-3" style="border-left: 4px solid #1a6cb5;">
        <div class="card-header" style="background:#e8f1fb; color:#1a4a7e;">
            <i class="bi bi-chat-left-text me-2"></i>หมายเหตุ HR
        </div>
        <div class="card-body py-2"><?= htmlspecialchars($req['hr_note']) ?></div>
    </div>
    <?php endif; ?>

    <?php if ($req['deputy_note']): ?>
    <div class="card mb-3" style="border-left: 4px solid #d4900a;">
        <div class="card-header" style="background:#fef5e0; color:#7a5700;">
            <i class="bi bi-chat-left-text me-2"></i>หมายเหตุรองนายแพทย์ฯ
        </div>
        <div class="card-body py-2"><?= htmlspecialchars($req['deputy_note']) ?></div>
    </div>
    <?php endif; ?>

    <?php if ($req['doctor_note']): ?>
    <div class="card mb-3" style="border-left: 4px solid #1a9e5f;">
        <div class="card-header" style="background:#e6f7ef; color:#1a5c3a;">
            <i class="bi bi-chat-left-text me-2"></i>หมายเหตุนายแพทย์ฯ
        </div>
        <div class="card-body py-2"><?= htmlspecialchars($req['doctor_note']) ?></div>
    </div>
    <?php endif; ?>

    <!-- Edit / Cancel for the request owner -->
    <?php
    $ownEditStatus = editableStatus($user['role']);
    if ($ownEditStatus && $req['user_id'] == $user['id'] && $status === $ownEditStatus):
    ?>
    <hr class="my-2">
    <a href="/request_edit.php?id=<?= $req['id'] ?>" class="btn btn-outline-warning w-100 mb-2">
        <i class="bi bi-pencil me-2"></i>แก้ไขคำขอ
    </a>
    <a href="/request_cancel.php?id=<?= $req['id'] ?>" class="btn btn-outline-danger w-100 mb-2"
       onclick="return confirm('ยืนยันการยกเลิกคำขอ #<?= $req['id'] ?>?')">
        <i class="bi bi-x-circle me-2"></i>ยกเลิกคำขอ
    </a>
    <?php endif; ?>

    <!-- Action buttons for current role -->
    <?php if ($user['role'] === 'head' && $status === 'pending'): ?>
    <hr class="my-2">
    <a href="/head_approve.php?id=<?= $req['id'] ?>" class="btn btn-success w-100 mb-2">
        <i class="bi bi-check-circle me-2"></i>อนุมัติในฐานะหัวหน้า
    </a>
    <?php endif; ?>

    <?php if ($user['role'] === 'hr' && $status === 'hr_review'): ?>
    <hr class="my-2">
    <a href="/hr_edit.php?id=<?= $req['id'] ?>" class="btn btn-outline-secondary w-100 mb-2">
        <i class="bi bi-pencil me-2"></i>แก้ไขข้อมูลคำขอ (HR)
    </a>
    <a href="/hr_assign.php?id=<?= $req['id'] ?>" class="btn btn-warning text-dark w-100 mb-2">
        <i class="bi bi-send me-2"></i>รายงานต่อในฐานะ HR
    </a>
    <a href="/hr_cancel.php?id=<?= $req['id'] ?>" class="btn btn-outline-danger w-100 mb-2"
       onclick="return confirm('ยืนยันการยกเลิกคำขอ #<?= $req['id'] ?>?')">
        <i class="bi bi-x-circle me-2"></i>ยกเลิกคำขอ (HR)
    </a>
    <?php endif; ?>

    <?php if ($user['role'] === 'deputy' && $status === 'deputy_review' && $req['assigned_deputy_id'] == $user['id']): ?>
    <a href="/deputy_approve.php?id=<?= $req['id'] ?>" class="btn btn-primary w-100 mb-2">
        <i class="bi bi-check-circle me-2"></i>พิจารณาในฐานะรองนายแพทย์ฯ
    </a>
    <?php endif; ?>

    <?php if ($user['role'] === 'doctor' && $status === 'doctor_review' && $req['doctor_user_id'] == $user['id']): ?>
    <a href="/doctor_approve.php?id=<?= $req['id'] ?>" class="btn btn-success w-100 mb-2">
        <i class="bi bi-check-circle me-2"></i>พิจารณาในฐานะนายแพทย์ฯ
    </a>
    <?php endif; ?>

</div><!-- /col-lg-4 -->
</div><!-- /row -->

<?php include __DIR__ . '/includes/footer.php'; ?>
