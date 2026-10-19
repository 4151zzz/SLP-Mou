<?php
require __DIR__ . '/config/db.php';

$user = current_user();
if (!$user) json_out(['ok' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'message' => 'Method not allowed'], 405);
if (!csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_out(['ok' => false, 'message' => 'โทเค็นไม่ถูกต้อง'], 403);

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$type = $in['type'] ?? '';
$id = (int)($in['id'] ?? 0);

// Approver must have a stored signature
$me = get_user($pdo, $user['id']);
if (!$me || !valid_sig($me['signature_data'])) {
    json_out(['ok' => false, 'message' => 'ยังไม่มีลายเซ็นในโปรไฟล์ กรุณาบันทึกลายเซ็นที่หน้า "ผู้ใช้/ลายเซ็น" ก่อน'], 422);
}

try {
    $pdo->beginTransaction();
    $role = $me['role'];

    if ($type === 'mou') {
        if (in_array($role, ['director', 'admin'], true)) {
            $st = $pdo->prepare("UPDATE mou_records SET director_id=?, approved_at=NOW(), status='approved' WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'deputy_director') {
            $st = $pdo->prepare("UPDATE mou_records SET deputy_director_id=? WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'head_affairs') {
            $st = $pdo->prepare("UPDATE mou_records SET head_affairs_id=? WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'head_discipline') {
            $st = $pdo->prepare("UPDATE mou_records SET head_discipline_id=? WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'grade_head') {
            $st = $pdo->prepare("UPDATE mou_records SET grade_head_id=? WHERE id=?");
            $st->execute([$me['id'], $id]);
        } else {
            json_out(['ok' => false, 'message' => 'คุณไม่มีสิทธิ์อนุมัติ MOU'], 403);
        }
    } elseif ($type === 'pk') {
        if (in_array($role, ['director', 'admin'], true)) {
            $st = $pdo->prepare("UPDATE pk_records SET director_id=?, director_approved_at=NOW(), status='approved' WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'deputy_director') {
            $st = $pdo->prepare("UPDATE pk_records SET deputy_director_id=? WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'head_affairs') {
            $st = $pdo->prepare("UPDATE pk_records SET head_affairs_id=? WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'head_discipline') {
            $st = $pdo->prepare("UPDATE pk_records SET head_discipline_id=?, head_approved_at=NOW(), status=IF(status='approved','approved','pending_director') WHERE id=?");
            $st->execute([$me['id'], $id]);
        } elseif ($role === 'grade_head') {
            $st = $pdo->prepare("UPDATE pk_records SET grade_head_id=? WHERE id=?");
            $st->execute([$me['id'], $id]);
        } else {
            json_out(['ok' => false, 'message' => 'คุณไม่มีสิทธิ์อนุมัติเอกสารนี้'], 403);
        }
    } else {
        json_out(['ok' => false, 'message' => 'ประเภทเอกสารไม่ถูกต้อง'], 400);
    }

    if ($st->rowCount() < 1) {
        $pdo->rollBack();
        json_out(['ok' => false, 'message' => 'ไม่พบเอกสาร หรือเอกสารนี้ได้รับการบันทึกข้อมูลเรียบร้อยแล้ว'], 409);
    }
    $pdo->commit();
    json_out(['ok' => true, 'message' => 'ลงนาม/อนุมัติเอกสารเรียบร้อย']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok' => false, 'message' => 'เกิดข้อผิดพลาดในระบบ: ' . $e->getMessage()], 500);
}
