<?php
declare(strict_types=1);

require __DIR__ . '/config/db.php';
$user = current_user();
if (!$user) json_out(['ok' => false, 'message' => 'กรุณาเข้าสู่ระบบ'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'message' => 'Method not allowed'], 405);
if (!csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_out(['ok' => false, 'message' => 'โทเค็นไม่ถูกต้อง'], 403);

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$docType = $in['type'] ?? ''; // 'mou' or 'pk'
$id = (int)($in['id'] ?? 0);
$action = $in['action'] ?? ''; // 'sign_pad', 'stamp_profile', 'save_overlays'

$table = $docType === 'mou' ? 'mou_records' : ($docType === 'pk' ? 'pk_records' : '');
if (!$table || $id <= 0) {
    json_out(['ok' => false, 'message' => 'ข้อมูลเอกสารไม่ถูกต้อง'], 400);
}

$st = $pdo->prepare("SELECT * FROM {$table} WHERE id = ?");
$st->execute([$id]);
$doc = $st->fetch();
if (!$doc) {
    json_out(['ok' => false, 'message' => 'ไม่พบเอกสาร'], 404);
}

$formData = json_decode($doc['form_data'] ?? '{}', true) ?: [];

try {
    if ($action === 'sign_pad') {
        // Sign with live Signature Pad (student, parent, or custom slot)
        $slot = $in['slot'] ?? '';
        $sig = valid_sig($in['sig'] ?? '');
        $signerName = trim($in['signer_name'] ?? '');
        if (!$sig) {
            json_out(['ok' => false, 'message' => 'ลายเซ็นไม่ถูกต้อง'], 422);
        }

        if ($slot === 'student') {
            $pdo->prepare("UPDATE {$table} SET student_sig = ? WHERE id = ?")->execute([$sig, $id]);
        } elseif ($slot === 'parent') {
            $pdo->prepare("UPDATE {$table} SET parent_sig = ? WHERE id = ?")->execute([$sig, $id]);
        } else {
            // Store in form_data['slot_sigs'][$slot]
            $formData['slot_sigs'][$slot] = [
                'sig' => $sig,
                'name' => $signerName !== '' ? $signerName : ($user['role'] === 'admin' ? '' : $user['fullname']),
                'date' => date('Y-m-d'),
            ];
            $pdo->prepare("UPDATE {$table} SET form_data = ? WHERE id = ?")
                ->execute([json_encode($formData, JSON_UNESCAPED_UNICODE), $id]);
        }

        // Auto-advance MOU status if both student & parent signed
        if ($docType === 'mou') {
            $pdo->prepare("UPDATE mou_records SET status='pending_director' WHERE id=? AND student_sig IS NOT NULL AND parent_sig IS NOT NULL AND status='pending_parent'")
                ->execute([$id]);
        }

        json_out(['ok' => true, 'message' => 'บันทึกลายเซ็นลงในเอกสาร PDF เรียบร้อยแล้ว']);

    } elseif ($action === 'stamp_profile') {
        // Stamp logged-in user's saved profile signature into a slot
        $slot = $in['slot'] ?? '';
        $me = get_user($pdo, (int)$user['id']);
        if (!$me || !valid_sig($me['signature_data'])) {
            json_out(['ok' => false, 'message' => 'คุณยังไม่มีลายเซ็นในโปรไฟล์ กรุณาไปที่เมนู "ผู้ใช้/ลายเซ็น" เพื่อวาดหรืออัปโหลดลายเซ็นก่อน'], 422);
        }

        $colMap = [
            'recorder' => $docType === 'mou' ? 'teacher_id' : 'recorder_id',
            'advisor1' => $docType === 'mou' ? 'teacher_id' : 'recorder_id',
            'advisor2' => 'advisor2_id',
            'grade_head' => 'grade_head_id',
            'head_discipline' => 'head_discipline_id',
            'head_affairs' => 'head_affairs_id',
            'deputy_director' => 'deputy_director_id',
            'director' => 'director_id',
        ];

        if (isset($colMap[$slot])) {
            $col = $colMap[$slot];
            $pdo->prepare("UPDATE {$table} SET {$col} = ? WHERE id = ?")->execute([$me['id'], $id]);
            if ($slot === 'director') {
                if ($docType === 'mou') {
                    $pdo->prepare("UPDATE mou_records SET status='approved', approved_at=NOW() WHERE id=?")->execute([$id]);
                } else {
                    $pdo->prepare("UPDATE pk_records SET status='approved', director_approved_at=NOW() WHERE id=?")->execute([$id]);
                }
            } elseif ($slot === 'head_discipline' && $docType === 'pk') {
                $pdo->prepare("UPDATE pk_records SET head_approved_at=NOW(), status=IF(status='approved','approved','pending_director') WHERE id=?")->execute([$id]);
            }
        }

        // Also save in slot_sigs for instant rendering
        $formData['slot_sigs'][$slot] = [
            'sig' => $me['signature_data'],
            'name' => $me['fullname'],
            'position' => $me['position'],
            'date' => date('Y-m-d'),
        ];
        $pdo->prepare("UPDATE {$table} SET form_data = ? WHERE id = ?")
            ->execute([json_encode($formData, JSON_UNESCAPED_UNICODE), $id]);

        json_out(['ok' => true, 'message' => 'ประทับลายเซ็นของ ' . $me['fullname'] . ' ลงบน PDF เรียบร้อยแล้ว']);

    } elseif ($action === 'save_overlays') {
        // Save custom positioned / edited text & signature coordinates on the PDF
        $overlays = $in['overlays'] ?? [];
        $formData['pdf_overlays'] = $overlays;
        $pdo->prepare("UPDATE {$table} SET form_data = ? WHERE id = ?")
            ->execute([json_encode($formData, JSON_UNESCAPED_UNICODE), $id]);
        json_out(['ok' => true, 'message' => 'บันทึกข้อมูลและตำแหน่งบน PDF เรียบร้อยแล้ว']);
    }

    json_out(['ok' => false, 'message' => 'คำสั่งไม่ถูกต้อง'], 400);
} catch (Throwable $e) {
    json_out(['ok' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()], 500);
}

