<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/config/db.php';

$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

// ดึงข้อมูลคำขอ
$stmt = $conn->prepare("SELECT * FROM wfh_requests WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$req) {
    http_response_code(404);
    die('ไม่พบข้อมูลคำขอ');
}

// Access control
if ($user['role'] === 'staff' && $req['user_id'] != $user['id']) {
    http_response_code(403);
    die('ไม่มีสิทธิ์เข้าถึงข้อมูลนี้');
}

$outDir  = __DIR__ . '/files/generated';
$outFile = $outDir . '/request_' . $id . '.pdf';

// ใช้ cache เฉพาะเมื่อ PDF ถูกสร้างหลังจากการอนุมัติล่าสุด
$needsRegen = true;
if (file_exists($outFile)) {
    $fileTime = filemtime($outFile);
    // หาเวลาอนุมัติล่าสุดจากทุกขั้นตอน
    $lastApproval = max(
        strtotime($req['doctor_approved_at'] ?? '0'),
        strtotime($req['deputy_approved_at'] ?? '0'),
        strtotime($req['hr_assigned_at']     ?? '0'),
        strtotime($req['head_approved_at']   ?? '0'),
        strtotime($req['created_at']         ?? '0')
    );
    // cache ใช้ได้ถ้า PDF ถูกสร้างหลังการอนุมัติล่าสุด
    if ($fileTime > $lastApproval) {
        $needsRegen = false;
    }
}

if ($needsRegen) {
    // เตรียมข้อมูลส่งให้ Python
    $data = [
        'id'                 => $req['id'],
        'requester_role'     => $req['requester_role']     ?? 'staff',
        'written_at'         => $req['written_at']         ?? '',
        'written_date'       => $req['written_date']       ?? '',
        'requester_name'     => $req['requester_name']     ?? '',
        'requester_position' => $req['requester_position'] ?? '',
        'department'         => $req['department']         ?? '',
        'reason'             => $req['reason']             ?? '',
        'custom_reason'      => $req['custom_reason']      ?? '',
        'from_date'          => $req['from_date']          ?? '',
        'to_date'            => $req['to_date']            ?? '',
        'days_count'         => (int)($req['days_count']   ?? 0),
        'working_days'       => (int)($req['working_days'] ?? 0),
        'phone'              => $req['phone']              ?? '',
        'line_id'            => $req['line_id']            ?? '',
        'other_app'          => $req['other_app']          ?? '',
        // หัวหน้า
        'head_approved'      => !empty($req['head_approved_at']),
        'head_name'          => $req['head_name']          ?? '',
        'head_position'      => $req['head_position']      ?? '',
        'head_approved_at'   => $req['head_approved_at'] ? substr($req['head_approved_at'], 0, 10) : '',
        'head_note'          => $req['head_note']          ?? '',
        // รอง
        'deputy_result'      => isset($req['deputy_result']) ? (int)$req['deputy_result'] : null,
        'deputy_name'        => $req['deputy_name']        ?? '',
        'deputy_position'    => $req['deputy_position']    ?? '',
        'deputy_approved_at' => $req['deputy_approved_at'] ? substr($req['deputy_approved_at'], 0, 10) : '',
        'deputy_note'        => $req['deputy_note']        ?? '',
        // นายแพทย์ฯ
        'doctor_result'      => isset($req['doctor_result']) ? (int)$req['doctor_result'] : null,
        'doctor_name'        => $req['doctor_name']        ?? '',
        'doctor_position'    => $req['doctor_position']    ?? '',
        'doctor_approved_at' => $req['doctor_approved_at'] ? substr($req['doctor_approved_at'], 0, 10) : '',
        'doctor_note'        => $req['doctor_note']        ?? '',
    ];

    if (!is_dir($outDir)) {
        mkdir($outDir, 0755, true);
    }

    $jsonInput  = json_encode($data, JSON_UNESCAPED_UNICODE);
    $scriptPath = __DIR__ . '/files/generate_pdf.py';
    $cmd        = 'echo ' . escapeshellarg($jsonInput) . ' | python3 ' . escapeshellarg($scriptPath) . ' 2>&1';
    $result     = shell_exec($cmd);

    if (!file_exists($outFile)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        die("เกิดข้อผิดพลาดในการสร้าง PDF:\n" . $result);
    }
}

// Serve PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="wfh_request_' . $id . '.pdf"');
header('Content-Length: ' . filesize($outFile));
header('Cache-Control: no-cache');
readfile($outFile);
exit;
