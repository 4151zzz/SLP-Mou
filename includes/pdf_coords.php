<?php
declare(strict_types=1);

/**
 * พิกัดการวางข้อความและลายเซ็นบนไฟล์ PDF ต้นฉบับจริง (คาลิเบรตระดับ Sub-millimeter จาก PDF Content Stream):
 * ไฟล์: "1.1.1.แบบบันทึก ปค สมภพ นำเสนอ   แก้ไข 22 7 69 (1).pdf" (15 หน้า, ขนาด 595.32 x 841.92 pt)
 *
 * หมายเหตุ:
 * - ค่า 'y' ของข้อความทุกจุดในไฟล์นี้ คือพิกัด Baseline (y_base%) ของเส้นประใน PDF ต้นฉบับ
 * - ใน print_view.php จะจัดวางด้วย transform: translateY(-82%) เพื่อให้ฐานตัวอักษรวางทับบนเส้นประพอดี 100%
 * - ค่า 'sz' คือขนาดฟอนต์ TH SarabunPSK ใน PDF ต้นฉบับ (16 = 16pt, 14 = 14pt)
 */

function split_thai_date_parts(?string $dateStr): array
{
    if (!$dateStr) return ['', '', ''];
    $ts = strtotime($dateStr);
    if (!$ts) return ['', '', ''];
    $months = [1=>'มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    $d = (string)(int)date('j', $ts);
    $m = $months[(int)date('n', $ts)] ?? '';
    $y = (string)((int)date('Y', $ts) + 543);
    return [$d, $m, $y];
}

function format_short_thai(?string $dateStr): string
{
    if (!$dateStr) return '';
    $ts = strtotime($dateStr);
    if (!$ts) return $dateStr;
    $d = (int)date('j', $ts);
    $m = (int)date('n', $ts);
    $y = (int)date('Y', $ts) + 543;
    return "{$d}/{$m}/{$y}";
}

function build_pdf_layout(string $type, array $doc, array $data, array $signers): array
{
    $docDate = $data['doc_date'] ?? substr($doc['created_at'] ?? date('Y-m-d'), 0, 10);
    [$dDay, $dMonth, $dYear] = split_thai_date_parts($docDate);
    $shortDate = ($dDay && $dMonth && $dYear) ? "{$dDay}/{$dMonth}/{$dYear}" : '';

    $studentFull = trim(($doc['student_title'] ?? '') . ' ' . ($doc['student_name'] ?? ''));
    $parentFull = trim(($doc['parent_title'] ?? ($data['parent_title'] ?? '')) . ' ' . ($doc['parent_name'] ?? ($data['parent_name'] ?? '')));
    $classRoom = (string)($doc['class_room'] ?? '');
    $studentNo = (string)($doc['student_no'] ?? '');
    $studentCode = (string)($doc['student_code'] ?? '');

    // แยกชั้น ม. และ ห้อง เช่น "3/1" -> grade="3", room="1"
    $grade = $data['grade_level'] ?? '';
    $room = $data['room_no'] ?? '';
    if ($grade === '' && $classRoom !== '') {
        if (str_contains($classRoom, '/')) {
            [$gPart, $rPart] = explode('/', $classRoom, 2);
            $grade = preg_replace('/[^0-9]/', '', $gPart);
            $room = trim($rPart);
        } else {
            $grade = preg_replace('/[^0-9]/', '', $classRoom);
            $room = $classRoom;
        }
    }

    // Helper ดึงข้อมูลผู้ลงนามแต่ละช่อง
    $getSig = function (string $slot, string $defaultName = '') use ($signers, $data, $shortDate): array {
        $override = $data['slot_sigs'][$slot] ?? null;
        $base = $signers[$slot] ?? ['sig' => null, 'name' => $defaultName, 'position' => '', 'date' => $shortDate];
        return [
            'sig' => $override['sig'] ?? $base['sig'] ?? null,
            'name' => $override['name'] ?? ($base['name'] !== '' ? $base['name'] : $defaultName),
            'position' => $override['position'] ?? ($base['position'] ?? ''),
            'date' => !empty($override['date']) ? format_short_thai($override['date']) : ($base['date'] ?? $shortDate),
        ];
    };

    // ==================== บันทึกข้อตกลง MOU (หน้า 1 - 4) ====================
    if ($type === 'mou') {
        return [
            'pages' => [1, 2, 3, 4],
            'texts' => [
                // หน้า 1 (sz=16)
                ['id' => 'p1_parent',  'page' => 1, 'x' => 33.60, 'y' => 21.08, 'w' => 54.0, 'sz' => 16, 'text' => $parentFull, 'label' => 'ชื่อผู้ปกครอง'],
                ['id' => 'p1_student', 'page' => 1, 'x' => 36.10, 'y' => 23.58, 'w' => 22.5, 'sz' => 16, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                ['id' => 'p1_grade',   'page' => 1, 'x' => 71.67, 'y' => 23.58, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => $grade, 'label' => 'ชั้น ม.'],
                ['id' => 'p1_room',    'page' => 1, 'x' => 76.60, 'y' => 23.58, 'w' => 3.9,  'sz' => 16, 'align' => 'center', 'text' => $room, 'label' => 'ห้อง'],
                ['id' => 'p1_no',      'page' => 1, 'x' => 83.80, 'y' => 23.58, 'w' => 4.2,  'sz' => 16, 'align' => 'center', 'text' => $studentNo, 'label' => 'เลขที่'],

                // หน้า 4: ณ วันที่ ... เดือน ... พ.ศ. ... (y_base=10.18, sz=16)
                ['id' => 'p4_day',     'page' => 4, 'x' => 23.30, 'y' => 10.18, 'w' => 7.8,  'sz' => 16, 'align' => 'center', 'text' => $dDay, 'label' => 'ณ วันที่'],
                ['id' => 'p4_month',   'page' => 4, 'x' => 34.80, 'y' => 10.18, 'w' => 14.5, 'sz' => 16, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                ['id' => 'p4_year',    'page' => 4, 'x' => 53.00, 'y' => 10.18, 'w' => 8.5,  'sz' => 16, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
            ],
            'signatures' => [
                // แถวที่ 1 (หน้า 4)
                array_merge(['slot' => 'student',         'label' => 'นักเรียน',                       'page' => 4, 'x' => 12.60, 'y' => 10.80, 'w' => 19.0, 'h' => 2.7, 'name_x' => 10.80, 'name_y' => 15.84, 'name_w' => 21.8, 'date_x' => 14.50, 'date_y' => 20.83, 'date_w' => 14.5, 'sz' => 16], $getSig('student', $studentFull)),
                array_merge(['slot' => 'parent',          'label' => 'ผู้ปกครองนักเรียน',              'page' => 4, 'x' => 39.60, 'y' => 11.15, 'w' => 19.0, 'h' => 2.7, 'name_x' => 36.92, 'name_y' => 16.21, 'name_w' => 23.5, 'date_x' => 41.51, 'date_y' => 21.18, 'date_w' => 14.5, 'sz' => 16], $getSig('parent', $parentFull)),
                array_merge(['slot' => 'advisor1',        'label' => 'ครูที่ปรึกษา (1)',               'page' => 4, 'x' => 69.40, 'y' => 11.45, 'w' => 19.0, 'h' => 2.7, 'name_x' => 66.91, 'name_y' => 16.52, 'name_w' => 24.4, 'date_x' => 71.35, 'date_y' => 21.50, 'date_w' => 14.5, 'sz' => 16], $getSig('advisor1')),

                // แถวที่ 2 (หน้า 4)
                array_merge(['slot' => 'advisor2',        'label' => 'ครูที่ปรึกษา (2)',               'page' => 4, 'x' => 11.60, 'y' => 21.70, 'w' => 19.0, 'h' => 2.7, 'name_x' => 9.80,  'name_y' => 26.78, 'name_w' => 20.8, 'date_x' => 13.49, 'date_y' => 31.76, 'date_w' => 14.5, 'sz' => 16], $getSig('advisor2')),
                array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',               'page' => 4, 'x' => 39.30, 'y' => 21.65, 'w' => 19.0, 'h' => 2.7, 'name_x' => 37.50, 'name_y' => 26.73, 'name_w' => 20.8, 'date_x' => 41.19, 'date_y' => 31.70, 'date_w' => 14.5, 'sz' => 16], $getSig('grade_head')),
                array_merge(['slot' => 'head_discipline', 'label' => 'หัวหน้างานวินัยฯ',               'page' => 4, 'x' => 68.00, 'y' => 21.70, 'w' => 19.0, 'h' => 2.7, 'name_x' => 65.70, 'name_y' => 26.76, 'name_w' => 24.0, 'date_x' => 69.94, 'date_y' => 31.73, 'date_w' => 14.5, 'sz' => 16], $getSig('head_discipline')),

                // แถวที่ 3 (หน้า 4)
                array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารกิจการนักเรียน', 'page' => 4, 'x' => 10.40, 'y' => 32.00, 'w' => 19.0, 'h' => 2.7, 'name_x' => 10.22, 'name_y' => 37.05, 'name_w' => 18.5, 'date_x' => 12.28, 'date_y' => 42.04, 'date_w' => 14.5, 'sz' => 16], $getSig('head_affairs')),
                array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',                'page' => 4, 'x' => 39.60, 'y' => 32.20, 'w' => 19.0, 'h' => 2.7, 'name_x' => 38.00, 'name_y' => 37.28, 'name_w' => 21.5, 'date_x' => 41.57, 'date_y' => 42.25, 'date_w' => 14.5, 'sz' => 16], $getSig('deputy_director')),
                array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน',             'page' => 4, 'x' => 71.60, 'y' => 32.25, 'w' => 19.0, 'h' => 2.7, 'name_x' => 70.76, 'name_y' => 37.31, 'name_w' => 21.0, 'date_x' => 73.53, 'date_y' => 42.28, 'date_w' => 14.5, 'sz' => 16], $getSig('director')),
            ],
        ];
    }

    // ==================== แบบ ปค.1 - ปค.11 ====================
    $pkType = $doc['pk_type'] ?? 'pk1';

    switch ($pkType) {
        case 'pk1': // หน้า 5 (sz=16)
            return [
                'pages' => [5],
                'texts' => [
                    ['id' => 'doc_no',       'page' => 5, 'x' => 15.20, 'y' => 17.53, 'w' => 36.0, 'sz' => 15, 'text' => $doc['doc_number'], 'label' => 'ที่'],
                    ['id' => 'doc_date',     'page' => 5, 'x' => 59.60, 'y' => 17.53, 'w' => 28.0, 'sz' => 15, 'text' => "{$dDay} {$dMonth} {$dYear}", 'label' => 'วันที่'],
                    ['id' => 'stu_name',     'page' => 5, 'x' => 45.90, 'y' => 27.87, 'w' => 24.8, 'sz' => 16, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                    ['id' => 'room',         'page' => 5, 'x' => 77.60, 'y' => 27.87, 'w' => 4.5,  'sz' => 16, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น'],
                    ['id' => 'no',           'page' => 5, 'x' => 85.40, 'y' => 27.87, 'w' => 3.5,  'sz' => 16, 'align' => 'center', 'text' => $studentNo, 'label' => 'เลขที่'],
                    ['id' => 'chk_unwanted', 'page' => 5, 'x' => 23.95, 'y' => 31.93, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => ($data['behavior_type'] ?? '') === 'ที่ไม่พึงประสงค์' ? '✓' : '', 'label' => 'ติ๊ก ไม่พึงประสงค์'],
                    ['id' => 'chk_other_b',  'page' => 5, 'x' => 39.00, 'y' => 31.93, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => ($data['behavior_type'] ?? '') === 'อื่น ๆ' ? '✓' : '', 'label' => 'ติ๊ก อื่นๆ'],
                    ['id' => 'other_b_txt',  'page' => 5, 'x' => 46.00, 'y' => 31.93, 'w' => 41.0, 'sz' => 16, 'text' => $data['behavior_type_other'] ?? '', 'label' => 'พฤติกรรมอื่นๆ'],
                    ['id' => 'b_detail',     'page' => 5, 'x' => 15.80, 'y' => 34.41, 'w' => 72.0, 'sz' => 16, 'text' => $data['behavior_detail'] ?? '', 'label' => 'ดังนี้'],
                    ['id' => 'cause',        'page' => 5, 'x' => 43.60, 'y' => 36.91, 'w' => 44.0, 'sz' => 16, 'text' => $data['incident_cause'] ?? '', 'label' => 'สาเหตุ'],
                    ['id' => 'chk_act1',     'page' => 5, 'x' => 18.30, 'y' => 46.10, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => !empty($data['action_help']) ? '✓' : '', 'label' => 'ติ๊ก ช่วยเหลือ'],
                    ['id' => 'act1_txt',     'page' => 5, 'x' => 54.70, 'y' => 46.10, 'w' => 33.0, 'sz' => 16, 'text' => $data['action_help'] ?? '', 'label' => 'ช่วยเหลือเบื้องต้น'],
                    ['id' => 'chk_act2',     'page' => 5, 'x' => 18.30, 'y' => 49.61, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => !empty($data['action_warning_count']) ? '✓' : '', 'label' => 'ติ๊ก ตักเตือน'],
                    ['id' => 'act2_cnt',     'page' => 5, 'x' => 50.50, 'y' => 49.61, 'w' => 5.5,  'sz' => 16, 'align' => 'center', 'text' => $data['action_warning_count'] ?? '', 'label' => 'ครั้งที่'],
                    ['id' => 'chk_act3',     'page' => 5, 'x' => 18.30, 'y' => 53.13, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => str_contains($data['action_notify_parent'] ?? '', 'แจ้ง') ? '✓' : '', 'label' => 'ติ๊ก แจ้งผู้ปกครอง'],
                    ['id' => 'chk_act4',     'page' => 5, 'x' => 18.30, 'y' => 56.64, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => !empty($data['action_other']) ? '✓' : '', 'label' => 'ติ๊ก อื่นๆ'],
                    ['id' => 'act4_txt',     'page' => 5, 'x' => 29.30, 'y' => 56.64, 'w' => 58.0, 'sz' => 16, 'text' => $data['action_other'] ?? '', 'label' => 'การดำเนินการอื่นๆ'],
                    ['id' => 'rec_pos',      'page' => 5, 'x' => 58.00, 'y' => 70.25, 'w' => 23.0, 'sz' => 16, 'align' => 'center', 'text' => $signers['recorder']['position'] ?? '', 'label' => 'ตำแหน่งผู้แจ้ง'],
                    ['id' => 'stu_ack_yes',  'page' => 5, 'x' => 12.25, 'y' => 75.85, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => ($data['student_ack'] ?? 'รับทราบ') === 'รับทราบ' ? '✓' : '', 'label' => 'นักเรียนรับทราบ'],
                    ['id' => 'stu_ack_no',   'page' => 5, 'x' => 12.25, 'y' => 78.95, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => ($data['student_ack'] ?? '') === 'ไม่รับทราบ' ? '✓' : '', 'label' => 'นักเรียนไม่รับทราบ'],
                    ['id' => 'adv_ack_chk',  'page' => 5, 'x' => 12.25, 'y' => 84.55, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => !empty($signers['advisor1']['sig']) ? '✓' : '', 'label' => 'ติ๊ก ครูที่ปรึกษา'],
                    ['id' => 'gh_ack_chk',   'page' => 5, 'x' => 12.25, 'y' => 87.64, 'w' => 2.2,  'sz' => 16, 'align' => 'center', 'text' => !empty($signers['grade_head']['sig']) ? '✓' : '', 'label' => 'ติ๊ก หัวหน้าระดับชั้น'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'recorder',        'label' => 'ครูผู้แจ้ง/ครูผู้บันทึก',        'page' => 5, 'x' => 57.80, 'y' => 62.70, 'w' => 16.0, 'h' => 2.7, 'name_x' => 55.30, 'name_y' => 67.77, 'name_w' => 23.0, 'date_y' => 0,     'sz' => 16], $getSig('recorder')),
                    array_merge(['slot' => 'student',         'label' => 'นักเรียน',                       'page' => 5, 'x' => 28.00, 'y' => 73.30, 'w' => 20.0, 'h' => 2.6, 'name_y' => 0,     'date_y' => 0,     'sz' => 16], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'advisor1',        'label' => 'ครูที่ปรึกษา 1',                 'page' => 5, 'x' => 41.20, 'y' => 82.10, 'w' => 11.5, 'h' => 2.5, 'name_y' => 0,     'date_y' => 0,     'sz' => 16], $getSig('advisor1')),
                    array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',               'page' => 5, 'x' => 41.20, 'y' => 85.20, 'w' => 11.5, 'h' => 2.5, 'name_y' => 0,     'date_y' => 0,     'sz' => 16], $getSig('grade_head')),
                    array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารกิจการนักเรียน', 'page' => 5, 'x' => 10.20, 'y' => 88.90, 'w' => 18.0, 'h' => 2.6, 'name_x' => 10.40, 'name_y' => 93.97, 'name_w' => 17.5, 'date_x' => 12.10, 'date_y' => 98.95, 'date_w' => 14.5, 'sz' => 16], $getSig('head_affairs')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',                'page' => 5, 'x' => 39.50, 'y' => 89.30, 'w' => 18.0, 'h' => 2.6, 'name_x' => 38.80, 'name_y' => 94.41, 'name_w' => 19.5, 'date_x' => 41.53, 'date_y' => 99.39, 'date_w' => 14.5, 'sz' => 16], $getSig('deputy_director')),
                    array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน',             'page' => 5, 'x' => 70.00, 'y' => 89.60, 'w' => 18.0, 'h' => 2.6, 'name_x' => 69.30, 'name_y' => 94.66, 'name_w' => 20.8, 'date_x' => 72.07, 'date_y' => 99.63, 'date_w' => 14.5, 'sz' => 16], $getSig('director')),
                ],
            ];

        case 'pk2': // หน้า 6 (sz=16)
            return [
                'pages' => [6],
                'texts' => [
                    ['id' => 'doc_no',     'page' => 6, 'x' => 15.20, 'y' => 17.56, 'w' => 33.0, 'sz' => 15, 'text' => $doc['doc_number'], 'label' => 'ที่'],
                    ['id' => 'doc_date',   'page' => 6, 'x' => 56.90, 'y' => 17.56, 'w' => 30.0, 'sz' => 15, 'text' => "{$dDay} {$dMonth} {$dYear}", 'label' => 'วันที่'],
                    ['id' => 'stu_name',   'page' => 6, 'x' => 25.80, 'y' => 27.82, 'w' => 38.5, 'sz' => 16, 'text' => $studentFull, 'label' => 'ข้าพเจ้าชื่อ'],
                    ['id' => 'room',       'page' => 6, 'x' => 68.00, 'y' => 27.82, 'w' => 7.2,  'sz' => 16, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น'],
                    ['id' => 'no',         'page' => 6, 'x' => 80.20, 'y' => 27.82, 'w' => 6.0,  'sz' => 16, 'align' => 'center', 'text' => $studentNo, 'label' => 'เลขที่'],
                    ['id' => 'stu_code',   'page' => 6, 'x' => 21.80, 'y' => 30.32, 'w' => 13.5, 'sz' => 16, 'align' => 'center', 'text' => $studentCode, 'label' => 'เลขประจำตัว'],
                    ['id' => 'to_teacher', 'page' => 6, 'x' => 50.50, 'y' => 30.32, 'w' => 36.5, 'sz' => 16, 'text' => $data['statement_to_teacher'] ?? ($signers['recorder']['name'] ?? ''), 'label' => 'ขอให้ถ้อยคำต่อคุณครู'],
                    ['id' => 'stmt_txt',   'page' => 6, 'x' => 23.20, 'y' => 32.80, 'w' => 64.5, 'sz' => 16, 'text' => $data['statement_text'] ?? '', 'label' => 'ด้วยความจริงว่า'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'student',         'label' => 'นักเรียนผู้ให้ถ้อยคำ',            'page' => 6, 'x' => 69.00, 'y' => 62.60, 'w' => 18.5, 'h' => 2.7, 'name_x' => 67.25, 'name_y' => 67.68, 'name_w' => 21.0, 'date_x' => 70.97, 'date_y' => 72.66, 'date_w' => 14.5, 'sz' => 16], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'recorder',        'label' => 'ครูที่ปรึกษา',                   'page' => 6, 'x' => 11.90, 'y' => 73.70, 'w' => 18.5, 'h' => 2.7, 'name_x' => 10.18, 'name_y' => 78.77, 'name_w' => 21.0, 'date_x' => 13.89, 'date_y' => 83.76, 'date_w' => 14.5, 'sz' => 16], $getSig('recorder')),
                    array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น/หัวหน้างาน',     'page' => 6, 'x' => 40.00, 'y' => 74.05, 'w' => 18.5, 'h' => 2.7, 'name_x' => 38.26, 'name_y' => 79.15, 'name_w' => 21.0, 'date_x' => 42.00, 'date_y' => 84.12, 'date_w' => 14.5, 'sz' => 16], $getSig('grade_head')),
                    array_merge(['slot' => 'head_discipline', 'label' => 'หัวหน้างานวินัยฯ',               'page' => 6, 'x' => 69.50, 'y' => 74.35, 'w' => 18.5, 'h' => 2.7, 'name_x' => 67.80, 'name_y' => 79.46, 'name_w' => 21.0, 'date_x' => 71.53, 'date_y' => 84.43, 'date_w' => 14.5, 'sz' => 16], $getSig('head_discipline')),
                    array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารกิจการนักเรียน', 'page' => 6, 'x' => 11.90, 'y' => 84.10, 'w' => 18.5, 'h' => 2.7, 'name_x' => 10.54, 'name_y' => 89.18, 'name_w' => 20.8, 'date_x' => 13.89, 'date_y' => 94.17, 'date_w' => 14.5, 'sz' => 16], $getSig('head_affairs')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',                'page' => 6, 'x' => 39.50, 'y' => 84.45, 'w' => 18.5, 'h' => 2.7, 'name_x' => 37.68, 'name_y' => 89.55, 'name_w' => 21.8, 'date_x' => 41.45, 'date_y' => 94.53, 'date_w' => 14.5, 'sz' => 16], $getSig('deputy_director')),
                    array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน',             'page' => 6, 'x' => 70.00, 'y' => 84.75, 'w' => 18.5, 'h' => 2.7, 'name_x' => 68.76, 'name_y' => 89.86, 'name_w' => 21.8, 'date_x' => 71.95, 'date_y' => 94.84, 'date_w' => 14.5, 'sz' => 16], $getSig('director')),
                ],
            ];

        case 'pk3': // หน้า 7 (sz=14)
            return [
                'pages' => [7],
                'texts' => [
                    ['id' => 'd_day',     'page' => 7, 'x' => 57.80, 'y' => 20.27, 'w' => 5.2,  'sz' => 14, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'],
                    ['id' => 'd_month',   'page' => 7, 'x' => 66.20, 'y' => 20.27, 'w' => 10.5, 'sz' => 14, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                    ['id' => 'd_year',    'page' => 7, 'x' => 79.60, 'y' => 20.27, 'w' => 7.5,  'sz' => 14, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
                    ['id' => 'par_name',  'page' => 7, 'x' => 37.80, 'y' => 23.39, 'w' => 40.5, 'sz' => 14, 'text' => $parentFull, 'label' => 'ชื่อผู้ปกครอง'],
                    ['id' => 'stu_name',  'page' => 7, 'x' => 30.80, 'y' => 25.57, 'w' => 24.0, 'sz' => 14, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                    ['id' => 'room',      'page' => 7, 'x' => 61.30, 'y' => 25.57, 'w' => 3.6,  'sz' => 14, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น'],
                    ['id' => 'no',        'page' => 7, 'x' => 68.00, 'y' => 25.57, 'w' => 3.0,  'sz' => 14, 'align' => 'center', 'text' => $studentNo, 'label' => 'เลขที่'],
                    ['id' => 'rel',       'page' => 7, 'x' => 29.80, 'y' => 27.75, 'w' => 10.0, 'sz' => 14, 'align' => 'center', 'text' => $data['parent_relation'] ?? '', 'label' => 'เกี่ยวข้องเป็น'],
                    ['id' => 'b_detail',  'page' => 7, 'x' => 12.30, 'y' => 32.12, 'w' => 75.0, 'sz' => 14, 'text' => $data['behavior_detail'] ?? '', 'label' => 'พฤติกรรม'],
                    ['id' => 'chk_p1',    'page' => 7, 'x' => 18.14, 'y' => 37.26, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['punishment_action'] ?? '') === 'ว่ากล่าวตักเตือน' ? '✓' : '', 'label' => 'ว่ากล่าวตักเตือน'],
                    ['id' => 'chk_p2',    'page' => 7, 'x' => 18.14, 'y' => 39.59, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['punishment_action'] ?? '') === 'ทำทัณฑ์บน' ? '✓' : '', 'label' => 'ทำทัณฑ์บน'],
                    ['id' => 'chk_p3',    'page' => 7, 'x' => 18.14, 'y' => 41.91, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['punishment_action'] ?? '') === 'ตัดคะแนนความประพฤติ' ? '✓' : '', 'label' => 'ตัดคะแนน'],
                    ['id' => 'score',     'page' => 7, 'x' => 39.50, 'y' => 41.91, 'w' => 6.0,  'sz' => 14, 'align' => 'center', 'text' => $data['deduct_score'] ?? '', 'label' => 'คะแนน'],
                    ['id' => 'chk_p4',    'page' => 7, 'x' => 18.14, 'y' => 44.25, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['punishment_action'] ?? '') === 'ทำกิจกรรมเพื่อปรับเปลี่ยนพฤติกรรม' ? '✓' : '', 'label' => 'ทำกิจกรรม'],
                    ['id' => 'chk_p5',    'page' => 7, 'x' => 18.14, 'y' => 46.57, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['punishment_action'] ?? '') === 'อื่น ๆ' ? '✓' : '', 'label' => 'อื่นๆ'],
                    ['id' => 'p_other',   'page' => 7, 'x' => 27.80, 'y' => 46.57, 'w' => 48.0, 'sz' => 14, 'text' => $data['punishment_other'] ?? '', 'label' => 'ระบุอื่นๆ'],
                    ['id' => 'feedback',  'page' => 7, 'x' => 41.50, 'y' => 55.28, 'w' => 45.0, 'sz' => 14, 'text' => $data['parent_feedback'] ?? '', 'label' => 'ความเห็นผู้ปกครอง'],
                    ['id' => 'par_phone', 'page' => 7, 'x' => 45.00, 'y' => 63.99, 'w' => 28.0, 'sz' => 14, 'text' => $data['parent_phone'] ?? '', 'label' => 'โทรผู้ปกครอง'],
                    ['id' => 'stu_ack',   'page' => 7, 'x' => 12.10, 'y' => 61.17, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['student_ack'] ?? 'รับทราบ') === 'รับทราบ' ? '✓' : '', 'label' => 'รับทราบ'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'parent',          'label' => 'ผู้ปกครองนักเรียน', 'page' => 7, 'x' => 45.80, 'y' => 57.30, 'w' => 21.0, 'h' => 2.5, 'name_x' => 43.00, 'name_y' => 61.82, 'name_w' => 30.0, 'date_y' => 0, 'sz' => 14], $getSig('parent', $parentFull)),
                    array_merge(['slot' => 'student',         'label' => 'นักเรียน',          'page' => 7, 'x' => 12.00, 'y' => 61.00, 'w' => 17.0, 'h' => 2.5, 'name_x' => 10.20, 'name_y' => 65.52, 'name_w' => 20.0, 'date_y' => 0, 'sz' => 14], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'recorder',        'label' => 'ครูที่ปรึกษา',      'page' => 7, 'x' => 45.50, 'y' => 67.50, 'w' => 13.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('recorder')),
                    array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',  'page' => 7, 'x' => 45.50, 'y' => 71.10, 'w' => 13.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('grade_head')),
                    array_merge(['slot' => 'head_discipline', 'label' => 'หัวหน้างานวินัยฯ',  'page' => 7, 'x' => 45.50, 'y' => 74.70, 'w' => 13.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_discipline')),
                    array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารฯ','page' => 7, 'x' => 45.50, 'y' => 78.30, 'w' => 12.5, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_affairs')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',   'page' => 7, 'x' => 45.50, 'y' => 81.90, 'w' => 12.5, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('deputy_director')),
                    array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน','page' => 7, 'x' => 45.50, 'y' => 85.50, 'w' => 12.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('director')),
                ],
            ];

        case 'pk4': // หน้า 8 (หนังสือทัณฑ์บน, sz=14)
            return [
                'pages' => [8],
                'texts' => [
                    ['id' => 'd_day',     'page' => 8, 'x' => 57.80, 'y' => 17.93, 'w' => 5.2,  'sz' => 14, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'],
                    ['id' => 'd_month',   'page' => 8, 'x' => 66.20, 'y' => 17.93, 'w' => 10.5, 'sz' => 14, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                    ['id' => 'd_year',    'page' => 8, 'x' => 79.60, 'y' => 17.93, 'w' => 7.5,  'sz' => 14, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
                    ['id' => 'par_name',  'page' => 8, 'x' => 28.00, 'y' => 21.05, 'w' => 26.5, 'sz' => 14, 'text' => $data['parent_name'] ?? '', 'label' => 'ชื่อผู้ปกครอง'],
                    ['id' => 'addr_no',   'page' => 8, 'x' => 62.50, 'y' => 21.05, 'w' => 6.0,  'sz' => 14, 'align' => 'center', 'text' => $data['parent_address_no'] ?? '', 'label' => 'บ้านเลขที่'],
                    ['id' => 'moo',       'page' => 8, 'x' => 72.00, 'y' => 21.05, 'w' => 5.0,  'sz' => 14, 'align' => 'center', 'text' => $data['parent_moo'] ?? '', 'label' => 'หมู่ที่'],
                    ['id' => 'road',      'page' => 8, 'x' => 15.20, 'y' => 23.23, 'w' => 9.0,  'sz' => 14, 'text' => $data['parent_road'] ?? '-', 'label' => 'ถนน'],
                    ['id' => 'soi',       'page' => 8, 'x' => 27.20, 'y' => 23.23, 'w' => 8.0,  'sz' => 14, 'text' => $data['parent_soi'] ?? '-', 'label' => 'ซอย'],
                    ['id' => 'subd',      'page' => 8, 'x' => 38.80, 'y' => 23.23, 'w' => 8.5,  'sz' => 14, 'text' => $data['parent_subdistrict'] ?? '', 'label' => 'ตำบล'],
                    ['id' => 'dist',      'page' => 8, 'x' => 50.80, 'y' => 23.23, 'w' => 13.5, 'sz' => 14, 'text' => $data['parent_district'] ?? '', 'label' => 'อำเภอ'],
                    ['id' => 'prov',      'page' => 8, 'x' => 68.80, 'y' => 23.23, 'w' => 9.5,  'sz' => 14, 'text' => $data['parent_province'] ?? '', 'label' => 'จังหวัด'],
                    ['id' => 'phone',     'page' => 8, 'x' => 17.50, 'y' => 25.42, 'w' => 15.0, 'sz' => 14, 'text' => $data['parent_phone'] ?? '', 'label' => 'โทรศัพท์'],
                    ['id' => 'stu_name1', 'page' => 8, 'x' => 51.00, 'y' => 25.42, 'w' => 19.5, 'sz' => 14, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                    ['id' => 'room',      'page' => 8, 'x' => 72.50, 'y' => 25.42, 'w' => 5.5,  'sz' => 14, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น'],
                    ['id' => 'rel',       'page' => 8, 'x' => 29.50, 'y' => 27.60, 'w' => 15.0, 'sz' => 14, 'align' => 'center', 'text' => $data['parent_relation'] ?? '', 'label' => 'เกี่ยวข้องเป็น'],
                    ['id' => 'b_detail',  'page' => 8, 'x' => 12.30, 'y' => 31.95, 'w' => 75.0, 'sz' => 14, 'text' => $data['behavior_detail'] ?? '', 'label' => 'พฤติกรรม'],
                    ['id' => 'stu_name2', 'page' => 8, 'x' => 26.20, 'y' => 36.96, 'w' => 28.0, 'sz' => 14, 'text' => $studentFull, 'label' => 'จึงสมควรให้นักเรียนชื่อ'],
                    ['id' => 'chk_1',     'page' => 8, 'x' => 18.14, 'y' => 44.62, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => !empty($data['deduct_score']) ? '✓' : '', 'label' => 'ตัดคะแนน'],
                    ['id' => 'score',     'page' => 8, 'x' => 39.50, 'y' => 44.62, 'w' => 6.0,  'sz' => 14, 'align' => 'center', 'text' => $data['deduct_score'] ?? '', 'label' => 'จำนวนคะแนน'],
                    ['id' => 'chk_2',     'page' => 8, 'x' => 18.14, 'y' => 46.94, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => !empty($data['activity_hours']) ? '✓' : '', 'label' => 'ทำกิจกรรม'],
                    ['id' => 'hours',     'page' => 8, 'x' => 47.00, 'y' => 46.94, 'w' => 5.5,  'sz' => 14, 'align' => 'center', 'text' => $data['activity_hours'] ?? '', 'label' => 'ชั่วโมง'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'parent',          'label' => 'ผู้ปกครองนักเรียน', 'page' => 8, 'x' => 39.50, 'y' => 49.10, 'w' => 16.0, 'h' => 2.5, 'name_x' => 36.80, 'name_y' => 53.63, 'name_w' => 26.0, 'date_y' => 0, 'sz' => 14], $getSig('parent', $data['parent_name'] ?? '')),
                    array_merge(['slot' => 'student',         'label' => 'นักเรียน',          'page' => 8, 'x' => 39.50, 'y' => 61.40, 'w' => 16.5, 'h' => 2.5, 'name_x' => 36.80, 'name_y' => 65.94, 'name_w' => 27.5, 'date_y' => 0, 'sz' => 14], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'recorder',        'label' => 'ครูที่ปรึกษา',      'page' => 8, 'x' => 39.50, 'y' => 67.20, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('recorder')),
                    array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',  'page' => 8, 'x' => 39.50, 'y' => 70.80, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('grade_head')),
                    array_merge(['slot' => 'head_discipline', 'label' => 'หัวหน้างานวินัยฯ',  'page' => 8, 'x' => 39.50, 'y' => 74.40, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_discipline')),
                    array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารฯ','page' => 8, 'x' => 39.50, 'y' => 78.00, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_affairs')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',   'page' => 8, 'x' => 39.50, 'y' => 81.60, 'w' => 14.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('deputy_director')),
                    array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน','page' => 8, 'x' => 39.50, 'y' => 85.20, 'w' => 14.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('director')),
                ],
            ];

        case 'pk5': // หน้า 9 (2 ส่วนในหน้าเดียว, sz=14 สำหรับเนื้อหา และ sz=16 สำหรับช่องลงนามล่าง)
            $texts = [];
            $sigs = [];
            foreach ([0.0, 44.83] as $idx => $offsetY) {
                $sfx = $idx === 0 ? 's1' : 's2';
                $texts[] = ['id' => "{$sfx}_day",    'page' => 9, 'x' => 57.80, 'y' => 11.72 + $offsetY, 'w' => 5.0,  'sz' => 14, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'];
                $texts[] = ['id' => "{$sfx}_month",  'page' => 9, 'x' => 66.20, 'y' => 11.72 + $offsetY, 'w' => 10.0, 'sz' => 14, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'];
                $texts[] = ['id' => "{$sfx}_year",   'page' => 9, 'x' => 79.60, 'y' => 11.72 + $offsetY, 'w' => 7.0,  'sz' => 14, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'];
                $texts[] = ['id' => "{$sfx}_stu",    'page' => 9, 'x' => 41.20, 'y' => 13.90 + $offsetY, 'w' => 26.0, 'sz' => 14, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'];
                $texts[] = ['id' => "{$sfx}_room",   'page' => 9, 'x' => 74.50, 'y' => 13.90 + $offsetY, 'w' => 5.0,  'sz' => 14, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น'];
                $texts[] = ['id' => "{$sfx}_chk_r1", 'page' => 9, 'x' => 23.08, 'y' => 16.22 + $offsetY, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['request_type'] ?? 'ขอออกนอกสถานศึกษา') === 'ขอออกนอกสถานศึกษา' ? '✓' : '', 'label' => 'ติ๊ก ออกนอกสถานศึกษา'];
                $texts[] = ['id' => "{$sfx}_chk_r2", 'page' => 9, 'x' => 41.47, 'y' => 16.22 + $offsetY, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['request_type'] ?? '') === 'กลับบ้านก่อนเวลาเลิกเรียน' ? '✓' : '', 'label' => 'ติ๊ก กลับบ้านก่อนเวลา'];
                $texts[] = ['id' => "{$sfx}_tstart", 'page' => 9, 'x' => 67.50, 'y' => 16.22 + $offsetY, 'w' => 5.0,  'sz' => 14, 'align' => 'center', 'text' => $data['time_start'] ?? '', 'label' => 'ตั้งแต่เวลา'];
                $texts[] = ['id' => "{$sfx}_tend",   'page' => 9, 'x' => 16.50, 'y' => 18.40 + $offsetY, 'w' => 10.0, 'sz' => 14, 'align' => 'center', 'text' => $data['time_end'] ?? '', 'label' => 'ถึงเวลา'];
                $texts[] = ['id' => "{$sfx}_reason", 'page' => 9, 'x' => 34.50, 'y' => 18.40 + $offsetY, 'w' => 44.0, 'sz' => 14, 'text' => $data['reason'] ?? '', 'label' => 'เนื่องจาก'];
                $texts[] = ['id' => "{$sfx}_chk_m1", 'page' => 9, 'x' => 15.48, 'y' => 20.73 + $offsetY, 'w' => 1.8,  'sz' => 14, 'align' => 'center', 'text' => ($data['travel_mode'] ?? 'มีผู้ปกครองมารับ') === 'มีผู้ปกครองมารับ' ? '✓' : '', 'label' => 'ติ๊ก ผู้ปกครองมารับ'];
                $texts[] = ['id' => "{$sfx}_par",    'page' => 9, 'x' => 41.00, 'y' => 20.73 + $offsetY, 'w' => 16.0, 'sz' => 14, 'text' => $data['pickup_parent_name'] ?? '', 'label' => 'ผู้ปกครองที่มารับ'];
                $texts[] = ['id' => "{$sfx}_rel",    'page' => 9, 'x' => 64.50, 'y' => 20.73 + $offsetY, 'w' => 4.2,  'sz' => 14, 'align' => 'center', 'text' => $data['pickup_relation'] ?? '', 'label' => 'เกี่ยวข้องเป็น'];
                $texts[] = ['id' => "{$sfx}_tel",    'page' => 9, 'x' => 71.20, 'y' => 20.73 + $offsetY, 'w' => 8.0,  'sz' => 14, 'text' => $data['pickup_phone'] ?? '', 'label' => 'โทร'];

                $sigs[] = array_merge(['slot' => 'student',         'label' => 'นักเรียนผู้ขออนุญาต', 'page' => 9, 'x' => 45.50, 'y' => 27.20 + $offsetY, 'w' => 19.0, 'h' => 2.4, 'name_x' => 43.00, 'name_y' => 31.76 + $offsetY, 'name_w' => 32.0, 'date_y' => 0, 'sz' => 14], $getSig('student', $studentFull));
                $sigs[] = array_merge(['slot' => 'recorder',        'label' => 'ครูที่ปรึกษา',        'page' => 9, 'x' => 21.50, 'y' => 35.60 + $offsetY, 'w' => 19.0, 'h' => 2.5, 'name_x' => 18.50, 'name_y' => 40.58 + $offsetY, 'name_w' => 27.0, 'date_y' => 0, 'sz' => 16], $getSig('recorder'));
                $sigs[] = array_merge(['slot' => 'parent',          'label' => 'ผู้ปกครองที่มารับ',   'page' => 9, 'x' => 60.80, 'y' => 35.45 + $offsetY, 'w' => 19.0, 'h' => 2.5, 'name_x' => 57.70, 'name_y' => 40.41 + $offsetY, 'name_w' => 27.0, 'date_y' => 0, 'sz' => 16], $getSig('parent', $data['pickup_parent_name'] ?? ''));
                $sigs[] = array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',    'page' => 9, 'x' => 13.80, 'y' => 44.10 + $offsetY, 'w' => 19.0, 'h' => 2.5, 'name_x' => 11.80, 'name_y' => 49.09 + $offsetY, 'name_w' => 27.0, 'date_y' => 0, 'sz' => 16], $getSig('grade_head'));
                $sigs[] = array_merge(['slot' => 'deputy_director', 'label' => 'รอง/ผู้ช่วย ผอ.',     'page' => 9, 'x' => 56.20, 'y' => 44.10 + $offsetY, 'w' => 19.0, 'h' => 2.5, 'name_x' => 55.00, 'name_y' => 49.11 + $offsetY, 'name_w' => 27.0, 'date_y' => 0, 'sz' => 16], $getSig('deputy_director'));
            }
            return ['pages' => [9], 'texts' => $texts, 'signatures' => $sigs];

        case 'pk6': // หน้า 10 (sz=14)
            return [
                'pages' => [10],
                'texts' => [
                    ['id' => 'd_day',     'page' => 10, 'x' => 57.80, 'y' => 20.94, 'w' => 5.2,  'sz' => 14, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'],
                    ['id' => 'd_month',   'page' => 10, 'x' => 66.20, 'y' => 20.94, 'w' => 10.5, 'sz' => 14, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                    ['id' => 'd_year',    'page' => 10, 'x' => 79.60, 'y' => 20.94, 'w' => 7.5,  'sz' => 14, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
                    ['id' => 'stu_name',  'page' => 10, 'x' => 36.40, 'y' => 24.06, 'w' => 28.5, 'sz' => 14, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                    ['id' => 'room',      'page' => 10, 'x' => 72.80, 'y' => 24.06, 'w' => 6.0,  'sz' => 14, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น'],
                    ['id' => 'par_name',  'page' => 10, 'x' => 30.80, 'y' => 32.93, 'w' => 45.0, 'sz' => 14, 'text' => $data['parent_name'] ?? '', 'label' => 'ชื่อผู้ปกครอง'],
                    ['id' => 'addr_no',   'page' => 10, 'x' => 19.80, 'y' => 35.11, 'w' => 5.8,  'sz' => 14, 'align' => 'center', 'text' => $data['parent_address_no'] ?? '', 'label' => 'บ้านเลขที่'],
                    ['id' => 'moo',       'page' => 10, 'x' => 29.20, 'y' => 35.11, 'w' => 6.0,  'sz' => 14, 'align' => 'center', 'text' => $data['parent_moo'] ?? '', 'label' => 'หมู่ที่'],
                    ['id' => 'subd',      'page' => 10, 'x' => 62.50, 'y' => 35.11, 'w' => 15.0, 'sz' => 14, 'text' => $data['parent_subdistrict'] ?? '', 'label' => 'ตำบล'],
                    ['id' => 'dist',      'page' => 10, 'x' => 16.20, 'y' => 37.29, 'w' => 11.5, 'sz' => 14, 'text' => $data['parent_district'] ?? '', 'label' => 'อำเภอ'],
                    ['id' => 'prov',      'page' => 10, 'x' => 33.20, 'y' => 37.29, 'w' => 11.0, 'sz' => 14, 'text' => $data['parent_province'] ?? '', 'label' => 'จังหวัด'],
                    ['id' => 'phone',     'page' => 10, 'x' => 50.00, 'y' => 37.29, 'w' => 25.0, 'sz' => 14, 'text' => $data['parent_phone'] ?? '', 'label' => 'โทรศัพท์'],
                    ['id' => 'stu_name2', 'page' => 10, 'x' => 30.80, 'y' => 39.46, 'w' => 38.0, 'sz' => 14, 'text' => $studentFull, 'label' => 'นักเรียนชื่อ'],
                    ['id' => 'rel',       'page' => 10, 'x' => 29.50, 'y' => 41.64, 'w' => 15.0, 'sz' => 14, 'align' => 'center', 'text' => $data['parent_relation'] ?? '', 'label' => 'เกี่ยวข้องเป็น'],
                    ['id' => 'rules',     'page' => 10, 'x' => 12.30, 'y' => 46.00, 'w' => 75.0, 'sz' => 14, 'text' => $data['hair_rules'] ?? '', 'label' => 'ข้อตกลงทรงผม'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'parent',          'label' => 'ผู้ปกครอง',          'page' => 10, 'x' => 39.50, 'y' => 50.10, 'w' => 18.0, 'h' => 2.5, 'name_x' => 36.80, 'name_y' => 54.71, 'name_w' => 30.0, 'date_y' => 0, 'sz' => 14], $getSig('parent', $data['parent_name'] ?? '')),
                    array_merge(['slot' => 'student',         'label' => 'นักเรียน',           'page' => 10, 'x' => 39.50, 'y' => 61.70, 'w' => 18.0, 'h' => 2.5, 'name_x' => 36.80, 'name_y' => 66.29, 'name_w' => 22.0, 'date_y' => 0, 'sz' => 14], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'recorder',        'label' => 'ครูที่ปรึกษา',       'page' => 10, 'x' => 39.50, 'y' => 67.50, 'w' => 18.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('recorder')),
                    array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',   'page' => 10, 'x' => 39.50, 'y' => 71.10, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('grade_head')),
                    array_merge(['slot' => 'head_discipline', 'label' => 'หัวหน้างานวินัยฯ',   'page' => 10, 'x' => 39.50, 'y' => 74.70, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_discipline')),
                    array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารฯ', 'page' => 10, 'x' => 39.50, 'y' => 78.30, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_affairs')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',    'page' => 10, 'x' => 39.50, 'y' => 81.90, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('deputy_director')),
                    array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน', 'page' => 10, 'x' => 26.80, 'y' => 89.60, 'w' => 19.0, 'h' => 2.6, 'name_x' => 26.90, 'name_y' => 94.63, 'name_w' => 19.8, 'date_y' => 0, 'sz' => 16], $getSig('director')),
                ],
            ];

        case 'pk7': // หน้า 11 (sz=14 สำหรับเนื้อหา, sz=16 สำหรับลายเซ็นท้ายหน้า)
            return [
                'pages' => [11],
                'texts' => [
                    ['id' => 'adv_name',  'page' => 11, 'x' => 35.50, 'y' => 17.36, 'w' => 21.0, 'sz' => 14, 'text' => $signers['recorder']['name'] ?? '', 'label' => 'ครูที่ปรึกษา'],
                    ['id' => 'room1',     'page' => 11, 'x' => 71.50, 'y' => 17.36, 'w' => 6.5,  'sz' => 14, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น'],
                    ['id' => 'stu_name',  'page' => 11, 'x' => 32.00, 'y' => 19.54, 'w' => 45.0, 'sz' => 14, 'text' => $studentFull, 'label' => 'ติดตามการขาดเรียนของ'],
                    ['id' => 'room2',     'page' => 11, 'x' => 28.50, 'y' => 21.72, 'w' => 10.0, 'sz' => 14, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น ม.'],
                    ['id' => 'code',      'page' => 11, 'x' => 48.00, 'y' => 21.72, 'w' => 8.5,  'sz' => 14, 'align' => 'center', 'text' => $studentCode, 'label' => 'เลขประจำตัว'],
                    ['id' => 'days',      'page' => 11, 'x' => 72.50, 'y' => 21.72, 'w' => 4.0,  'sz' => 14, 'align' => 'center', 'text' => $data['absent_days'] ?? '', 'label' => 'จำนวนวันขาด'],
                    ['id' => 't1_info',   'page' => 11, 'x' => 24.00, 'y' => 27.51, 'w' => 52.0, 'sz' => 14, 'text' => ($data['t1_dates'] ?? '') . (!empty($data['t1_days']) ? ' (' . $data['t1_days'] . ' วัน)' : ''), 'label' => 'ครั้งที่ 1 วันที่'],
                    ['id' => 't1_res',    'page' => 11, 'x' => 34.00, 'y' => 34.04, 'w' => 45.0, 'sz' => 14, 'text' => trim(($data['t1_cause'] ?? '') . ' ' . ($data['t1_cause_detail'] ?? '')), 'label' => 'ผลครั้งที่ 1'],
                    ['id' => 't2_info',   'page' => 11, 'x' => 24.00, 'y' => 44.19, 'w' => 52.0, 'sz' => 14, 'text' => ($data['t2_dates'] ?? '') . (!empty($data['t2_days']) ? ' (' . $data['t2_days'] . ' วัน)' : ''), 'label' => 'ครั้งที่ 2 วันที่'],
                    ['id' => 't2_res',    'page' => 11, 'x' => 34.00, 'y' => 50.72, 'w' => 45.0, 'sz' => 14, 'text' => trim(($data['t2_cause'] ?? '') . ' ' . ($data['t2_cause_detail'] ?? '')), 'label' => 'ผลครั้งที่ 2'],
                    ['id' => 't3_info',   'page' => 11, 'x' => 24.00, 'y' => 61.61, 'w' => 52.0, 'sz' => 14, 'text' => ($data['t3_dates'] ?? '') . (!empty($data['t3_days']) ? ' (' . $data['t3_days'] . ' วัน)' : ''), 'label' => 'ครั้งที่ 3 วันที่'],
                    ['id' => 't3_res',    'page' => 11, 'x' => 34.00, 'y' => 68.15, 'w' => 45.0, 'sz' => 14, 'text' => trim(($data['t3_cause'] ?? '') . ' ' . ($data['t3_cause_detail'] ?? '')), 'label' => 'ผลครั้งที่ 3'],
                    ['id' => 'tot_cnt',   'page' => 11, 'x' => 26.00, 'y' => 79.05, 'w' => 6.0,  'sz' => 14, 'align' => 'center', 'text' => $data['total_follow_ups'] ?? '', 'label' => 'รวมครั้ง'],
                    ['id' => 'stu_name2', 'page' => 11, 'x' => 43.50, 'y' => 79.05, 'w' => 16.5, 'sz' => 14, 'text' => $studentFull, 'label' => 'ของนักเรียน'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'student',    'label' => 'นักเรียน (รับทราบ)', 'page' => 11, 'x' => 60.00, 'y' => 36.00, 'w' => 16.0, 'h' => 2.5, 'name_x' => 62.40, 'name_y' => 40.58, 'name_w' => 20.0, 'date_y' => 0, 'sz' => 14], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'recorder',   'label' => 'ครูที่ปรึกษา (1)',   'page' => 11, 'x' => 10.50, 'y' => 88.30, 'w' => 19.0, 'h' => 2.7, 'name_x' => 8.60,  'name_y' => 93.42, 'name_w' => 20.8, 'date_y' => 0, 'sz' => 16], $getSig('recorder')),
                    array_merge(['slot' => 'advisor2',   'label' => 'ครูที่ปรึกษา (2)',   'page' => 11, 'x' => 40.30, 'y' => 88.10, 'w' => 19.0, 'h' => 2.7, 'name_x' => 38.50, 'name_y' => 93.17, 'name_w' => 20.8, 'date_y' => 0, 'sz' => 16], $getSig('advisor2')),
                    array_merge(['slot' => 'grade_head', 'label' => 'หัวหน้าระดับชั้น',   'page' => 11, 'x' => 70.60, 'y' => 88.10, 'w' => 19.0, 'h' => 2.7, 'name_x' => 68.80, 'name_y' => 93.19, 'name_w' => 20.8, 'date_y' => 0, 'sz' => 16], $getSig('grade_head')),
                ],
            ];

        case 'pk8': // หน้า 12 (ภาพกิจกรรม 2 ช่อง, sz=14 เนื้อหา, sz=16 ลายเซ็น)
            return [
                'pages' => [12],
                'texts' => [
                    ['id' => 'd_day',    'page' => 12, 'x' => 57.80, 'y' => 19.00, 'w' => 5.2,  'sz' => 14, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'],
                    ['id' => 'd_month',  'page' => 12, 'x' => 66.20, 'y' => 19.00, 'w' => 10.5, 'sz' => 14, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                    ['id' => 'd_year',   'page' => 12, 'x' => 79.60, 'y' => 19.00, 'w' => 7.5,  'sz' => 14, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
                    ['id' => 'stu_name', 'page' => 12, 'x' => 33.80, 'y' => 22.12, 'w' => 29.0, 'sz' => 14, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                    ['id' => 'grade',    'page' => 12, 'x' => 70.80, 'y' => 22.12, 'w' => 3.0,  'sz' => 14, 'align' => 'center', 'text' => $grade, 'label' => 'ชั้น ม.'],
                    ['id' => 'room',     'page' => 12, 'x' => 75.80, 'y' => 22.12, 'w' => 3.5,  'sz' => 14, 'align' => 'center', 'text' => $room, 'label' => 'ห้อง'],
                    ['id' => 'desc',     'page' => 12, 'x' => 12.30, 'y' => 77.83, 'w' => 75.0, 'sz' => 14, 'text' => $data['description'] ?? '', 'label' => 'คำอธิบายภาพ'],
                ],
                'images' => [
                    ['id' => 'photo1', 'page' => 12, 'x' => 20.0, 'y' => 26.5, 'w' => 60.0, 'h' => 20.5, 'src' => $data['photo1'] ?? ''],
                    ['id' => 'photo2', 'page' => 12, 'x' => 20.0, 'y' => 49.5, 'w' => 60.0, 'h' => 20.5, 'src' => $data['photo2'] ?? ''],
                ],
                'signatures' => [
                    array_merge(['slot' => 'recorder',   'label' => 'ครูผู้บันทึก',   'page' => 12, 'x' => 13.50, 'y' => 83.40, 'w' => 18.5, 'h' => 2.7, 'name_x' => 12.12, 'name_y' => 88.47, 'name_w' => 20.9, 'date_x' => 15.40, 'date_y' => 93.44, 'date_w' => 14.5, 'sz' => 16], $getSig('recorder')),
                    array_merge(['slot' => 'advisor2',   'label' => 'ครูที่ปรึกษา',   'page' => 12, 'x' => 40.50, 'y' => 83.75, 'w' => 18.5, 'h' => 2.7, 'name_x' => 38.49, 'name_y' => 88.84, 'name_w' => 22.2, 'date_x' => 42.42, 'date_y' => 93.81, 'date_w' => 14.5, 'sz' => 16], $getSig('advisor2')),
                    array_merge(['slot' => 'grade_head', 'label' => 'หัวหน้าระดับชั้น', 'page' => 12, 'x' => 70.30, 'y' => 84.05, 'w' => 18.5, 'h' => 2.7, 'name_x' => 69.11, 'name_y' => 89.14, 'name_w' => 21.8, 'date_x' => 72.26, 'date_y' => 94.13, 'date_w' => 14.5, 'sz' => 16], $getSig('grade_head')),
                ],
            ];

        case 'pk9': // หน้า 13 (sz=14)
            return [
                'pages' => [13],
                'texts' => [
                    ['id' => 'd_day',    'page' => 13, 'x' => 57.80, 'y' => 24.02, 'w' => 5.2,  'sz' => 14, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'],
                    ['id' => 'd_month',  'page' => 13, 'x' => 66.20, 'y' => 24.02, 'w' => 10.5, 'sz' => 14, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                    ['id' => 'd_year',   'page' => 13, 'x' => 79.60, 'y' => 24.02, 'w' => 7.5,  'sz' => 14, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
                    ['id' => 'stu_name', 'page' => 13, 'x' => 37.50, 'y' => 27.14, 'w' => 25.0, 'sz' => 14, 'text' => $studentFull, 'label' => 'ข้าพเจ้าชื่อ'],
                    ['id' => 'grade',    'page' => 13, 'x' => 69.80, 'y' => 27.14, 'w' => 3.0,  'sz' => 14, 'align' => 'center', 'text' => $grade, 'label' => 'ระดับชั้น ม.'],
                    ['id' => 'room',     'page' => 13, 'x' => 74.80, 'y' => 27.14, 'w' => 3.5,  'sz' => 14, 'align' => 'center', 'text' => $room, 'label' => 'ห้อง'],
                    ['id' => 'b_case',   'page' => 13, 'x' => 12.30, 'y' => 33.69, 'w' => 54.0, 'sz' => 14, 'text' => $data['behavior_case'] ?? '', 'label' => 'กรณีความผิด'],
                    ['id' => 'act_plan', 'page' => 13, 'x' => 18.20, 'y' => 38.03, 'w' => 69.0, 'sz' => 14, 'text' => $data['activity_plan'] ?? '', 'label' => 'กิจกรรมที่ขอทำ'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'student',         'label' => 'นักเรียนผู้ขอทำกิจกรรม', 'page' => 13, 'x' => 39.50, 'y' => 48.70, 'w' => 17.0, 'h' => 2.5, 'name_x' => 38.00, 'name_y' => 53.29, 'name_w' => 26.0, 'date_y' => 0, 'sz' => 14], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'parent',          'label' => 'ผู้ปกครอง',              'page' => 13, 'x' => 39.50, 'y' => 55.20, 'w' => 17.0, 'h' => 2.5, 'name_x' => 38.00, 'name_y' => 59.83, 'name_w' => 26.0, 'date_y' => 0, 'sz' => 14], $getSig('parent', $parentFull)),
                    array_merge(['slot' => 'recorder',        'label' => 'ครูที่ปรึกษา',           'page' => 13, 'x' => 39.50, 'y' => 61.00, 'w' => 17.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('recorder')),
                    array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',       'page' => 13, 'x' => 39.50, 'y' => 64.60, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('grade_head')),
                    array_merge(['slot' => 'head_discipline', 'label' => 'หัวหน้างานวินัยฯ',       'page' => 13, 'x' => 39.50, 'y' => 68.20, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_discipline')),
                    array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารฯ',     'page' => 13, 'x' => 39.50, 'y' => 71.80, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('head_affairs')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',        'page' => 13, 'x' => 39.50, 'y' => 75.40, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('deputy_director')),
                    array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน',     'page' => 13, 'x' => 39.50, 'y' => 79.00, 'w' => 16.0, 'h' => 2.4, 'name_y' => 0, 'date_y' => 0, 'sz' => 14], $getSig('director')),
                ],
            ];

        case 'pk10': // หน้า 14 (ตารางบันทึกกิจกรรมปรับพฤติกรรม, sz=14 ตาราง, sz=16 ลายเซ็น)
            $texts = [
                ['id' => 'stu_name', 'page' => 14, 'x' => 25.00, 'y' => 17.01, 'w' => 26.5, 'sz' => 14, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                ['id' => 'grade',    'page' => 14, 'x' => 56.50, 'y' => 17.01, 'w' => 5.5,  'sz' => 14, 'align' => 'center', 'text' => $grade, 'label' => 'ระดับชั้น'],
                ['id' => 'room',     'page' => 14, 'x' => 64.50, 'y' => 17.01, 'w' => 5.0,  'sz' => 14, 'align' => 'center', 'text' => $room, 'label' => 'ห้อง'],
                ['id' => 'no',       'page' => 14, 'x' => 73.50, 'y' => 17.01, 'w' => 6.0,  'sz' => 14, 'align' => 'center', 'text' => $studentNo, 'label' => 'เลขที่'],
                ['id' => 'stu_ack',  'page' => 14, 'x' => 9.84,  'y' => 70.46, 'w' => 2.0,  'sz' => 16, 'align' => 'center', 'text' => '✓', 'label' => 'รับทราบ'],
            ];
            for ($i = 1; $i <= 5; $i++) {
                $rowY = 26.80 + ($i - 1) * 4.50;
                if (!empty($data["act{$i}_date"]) || !empty($data["act{$i}_name"])) {
                    $texts[] = ['id' => "r{$i}_d", 'page' => 14, 'x' => 5.50,  'y' => $rowY, 'w' => 9.0,  'sz' => 13, 'align' => 'center', 'text' => format_short_thai($data["act{$i}_date"] ?? ''), 'label' => "วันที่ แถว {$i}"];
                    $texts[] = ['id' => "r{$i}_n", 'page' => 14, 'x' => 15.50, 'y' => $rowY, 'w' => 26.0, 'sz' => 13, 'text' => $data["act{$i}_name"] ?? '', 'label' => "กิจกรรม แถว {$i}"];
                    $texts[] = ['id' => "r{$i}_t", 'page' => 14, 'x' => 43.00, 'y' => $rowY, 'w' => 25.0, 'sz' => 13, 'text' => $data["act{$i}_teacher"] ?? '', 'label' => "ครูผู้รับผิดชอบ แถว {$i}"];
                    $texts[] = ['id' => "r{$i}_s", 'page' => 14, 'x' => 72.00, 'y' => $rowY, 'w' => 20.0, 'sz' => 13, 'align' => 'center', 'text' => $data["act{$i}_score"] ?? '', 'label' => "คะแนน แถว {$i}"];
                }
            }
            return [
                'pages' => [14],
                'texts' => $texts,
                'signatures' => [
                    array_merge(['slot' => 'student',         'label' => 'นักเรียนทำกิจกรรม', 'page' => 14, 'x' => 8.50,  'y' => 70.40, 'w' => 19.0, 'h' => 2.6, 'name_x' => 8.40,  'name_y' => 75.44, 'name_w' => 20.0, 'date_y' => 0,     'sz' => 16], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'recorder',        'label' => 'ครูที่ปรึกษา (1)',  'page' => 14, 'x' => 48.80, 'y' => 67.70, 'w' => 18.5, 'h' => 2.7, 'name_x' => 47.00, 'name_y' => 72.77, 'name_w' => 20.8, 'date_x' => 50.70, 'date_y' => 77.75, 'date_w' => 14.5, 'sz' => 16], $getSig('recorder')),
                    array_merge(['slot' => 'advisor2',        'label' => 'ครูที่ปรึกษา (2)',  'page' => 14, 'x' => 76.50, 'y' => 68.05, 'w' => 18.5, 'h' => 2.7, 'name_x' => 74.60, 'name_y' => 73.14, 'name_w' => 20.8, 'date_x' => 78.39, 'date_y' => 78.12, 'date_w' => 14.5, 'sz' => 16], $getSig('advisor2')),
                    array_merge(['slot' => 'grade_head',      'label' => 'หัวหน้าระดับชั้น',  'page' => 14, 'x' => 10.50, 'y' => 82.30, 'w' => 18.5, 'h' => 2.7, 'name_x' => 8.70,  'name_y' => 87.36, 'name_w' => 20.8, 'date_x' => 12.46, 'date_y' => 92.33, 'date_w' => 14.5, 'sz' => 16], $getSig('grade_head')),
                    array_merge(['slot' => 'head_discipline', 'label' => 'หัวหน้างานวินัยฯ',  'page' => 14, 'x' => 39.00, 'y' => 82.65, 'w' => 18.5, 'h' => 2.7, 'name_x' => 37.20, 'name_y' => 87.73, 'name_w' => 20.8, 'date_x' => 40.99, 'date_y' => 92.70, 'date_w' => 14.5, 'sz' => 16], $getSig('head_discipline')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',   'page' => 14, 'x' => 71.30, 'y' => 82.95, 'w' => 18.5, 'h' => 2.7, 'name_x' => 70.60, 'name_y' => 88.02, 'name_w' => 20.8, 'date_x' => 73.22, 'date_y' => 93.02, 'date_w' => 14.5, 'sz' => 16], $getSig('deputy_director')),
                ],
            ];

        case 'pk12': // แบบคำร้องขออนุญาตมาโรงเรียนสาย (2 หน้า, sz=16)
            return [
                'pages' => [1, 2],
                'texts' => [
                    // หน้า 1
                    ['id' => 'd_day',          'page' => 1, 'x' => 52.80, 'y' => 22.66, 'w' => 5.5,  'sz' => 16, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'],
                    ['id' => 'd_month',        'page' => 1, 'x' => 62.50, 'y' => 22.66, 'w' => 15.0, 'sz' => 16, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                    ['id' => 'd_year',         'page' => 1, 'x' => 82.50, 'y' => 22.66, 'w' => 7.5,  'sz' => 16, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
                    ['id' => 'par_name',       'page' => 1, 'x' => 31.00, 'y' => 33.39, 'w' => 30.0, 'sz' => 16, 'text' => $parentFull, 'label' => 'ชื่อผู้ปกครอง'],
                    ['id' => 'stu_name',       'page' => 1, 'x' => 74.50, 'y' => 33.39, 'w' => 23.0, 'sz' => 16, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน'],
                    ['id' => 'stu_code',       'page' => 1, 'x' => 23.50, 'y' => 35.54, 'w' => 14.5, 'sz' => 16, 'align' => 'center', 'text' => $studentCode, 'label' => 'เลขประจำตัว'],
                    ['id' => 'class_room',     'page' => 1, 'x' => 44.50, 'y' => 35.54, 'w' => 11.5, 'sz' => 16, 'align' => 'center', 'text' => $classRoom, 'label' => 'ชั้น ม.'],
                    ['id' => 'late_time',      'page' => 1, 'x' => 34.50, 'y' => 37.68, 'w' => 3.8,  'sz' => 16, 'align' => 'center', 'text' => $data['late_time'] ?? '', 'label' => 'สายไม่เกินเวลา'],
                    ['id' => 'late_reason',    'page' => 1, 'x' => 49.50, 'y' => 37.68, 'w' => 41.5, 'sz' => 16, 'text' => $data['late_reason'] ?? '', 'label' => 'ด้วยเหตุผล'],
                    ['id' => 'adv_class',      'page' => 1, 'x' => 62.00, 'y' => 72.73, 'w' => 15.0, 'sz' => 16, 'text' => $classRoom, 'label' => 'ชั้นของนักเรียน'],
                    ['id' => 'chk_adv_know',   'page' => 1, 'x' => 12.09, 'y' => 74.88, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['advisor_ack'] ?? '') === 'ทราบ' ? '✓' : '', 'label' => 'ครูประจำชั้น ทราบ', 'is_check' => true],
                    ['id' => 'chk_adv_allow',  'page' => 1, 'x' => 23.68, 'y' => 74.88, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['advisor_ack'] ?? '') === 'อนุญาต' ? '✓' : '', 'label' => 'ครูประจำชั้น อนุญาต', 'is_check' => true],
                    ['id' => 'adv_comment',    'page' => 1, 'x' => 12.09, 'y' => 77.19, 'w' => 78.0, 'sz' => 16, 'text' => $data['advisor_comment'] ?? '', 'label' => 'ความเห็นครูประจำชั้น'],
                    ['id' => 'adv_pos',        'page' => 1, 'x' => 76.00, 'y' => 87.55, 'w' => 14.0, 'sz' => 16, 'text' => $classRoom, 'label' => 'ชั้น ม.'],

                    // หน้า 2
                    ['id' => 'chk_ha_know',    'page' => 2, 'x' => 12.09, 'y' => 12.39, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['head_affairs_ack'] ?? '') === 'ทราบ' ? '✓' : '', 'label' => 'หัวหน้ากลุ่มฯ ทราบ', 'is_check' => true],
                    ['id' => 'chk_ha_allow',   'page' => 2, 'x' => 23.68, 'y' => 12.39, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['head_affairs_ack'] ?? '') === 'อนุญาต' ? '✓' : '', 'label' => 'หัวหน้ากลุ่มฯ อนุญาต', 'is_check' => true],
                    ['id' => 'ha_comment',     'page' => 2, 'x' => 12.09, 'y' => 14.69, 'w' => 78.0, 'sz' => 16, 'text' => $data['head_affairs_comment'] ?? '', 'label' => 'ความเห็นหัวหน้ากลุ่มฯ'],

                    ['id' => 'chk_dd_know',    'page' => 2, 'x' => 12.09, 'y' => 30.78, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['deputy_director_ack'] ?? '') === 'ทราบ' ? '✓' : '', 'label' => 'รอง ผอ. ทราบ', 'is_check' => true],
                    ['id' => 'chk_dd_allow',   'page' => 2, 'x' => 23.68, 'y' => 30.78, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['deputy_director_ack'] ?? '') === 'อนุญาต' ? '✓' : '', 'label' => 'รอง ผอ. อนุญาต', 'is_check' => true],
                    ['id' => 'dd_comment',     'page' => 2, 'x' => 12.09, 'y' => 33.11, 'w' => 78.0, 'sz' => 16, 'text' => $data['deputy_director_comment'] ?? '', 'label' => 'ความเห็นรอง ผอ.'],

                    ['id' => 'chk_dir_know',   'page' => 2, 'x' => 12.09, 'y' => 51.31, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['director_ack'] ?? '') === 'ทราบ' ? '✓' : '', 'label' => 'ผอ. ทราบ', 'is_check' => true],
                    ['id' => 'chk_dir_allow',  'page' => 2, 'x' => 23.68, 'y' => 51.31, 'w' => 2.5,  'sz' => 16, 'align' => 'center', 'text' => ($data['director_ack'] ?? '') === 'อนุญาต' ? '✓' : '', 'label' => 'ผอ. อนุญาต', 'is_check' => true],
                    ['id' => 'dir_comment',    'page' => 2, 'x' => 12.09, 'y' => 53.64, 'w' => 78.0, 'sz' => 16, 'text' => $data['director_comment'] ?? '', 'label' => 'ความเห็น ผอ.'],
                ],
                'signatures' => [
                    // หน้า 1
                    array_merge(['slot' => 'student',         'label' => 'นักเรียน',                      'page' => 1, 'x' => 45.00, 'y' => 52.00, 'w' => 18.0, 'h' => 2.7, 'name_x' => 42.88, 'name_y' => 56.99, 'name_w' => 25.0, 'date_y' => 0, 'sz' => 16], $getSig('student', $studentFull)),
                    array_merge(['slot' => 'parent',          'label' => 'ผู้ปกครองนักเรียน',             'page' => 1, 'x' => 45.00, 'y' => 60.00, 'w' => 18.0, 'h' => 2.7, 'name_x' => 42.92, 'name_y' => 64.85, 'name_w' => 25.0, 'date_y' => 0, 'sz' => 16], $getSig('parent', $parentFull)),
                    array_merge(['slot' => 'advisor1',        'label' => 'ครูประจำชั้น',                 'page' => 1, 'x' => 56.00, 'y' => 80.50, 'w' => 18.0, 'h' => 2.7, 'name_x' => 55.03, 'name_y' => 85.40, 'name_w' => 25.0, 'date_y' => 0, 'sz' => 16], $getSig('advisor1')),
                    // หน้า 2
                    array_merge(['slot' => 'head_affairs',    'label' => 'หัวหน้ากลุ่มบริหารกิจการนักเรียน', 'page' => 2, 'x' => 56.00, 'y' => 17.80, 'w' => 18.0, 'h' => 2.7, 'name_x' => 55.03, 'name_y' => 22.90, 'name_w' => 25.0, 'date_y' => 0, 'sz' => 16], $getSig('head_affairs', 'นายสมภพ วัดพาน')),
                    array_merge(['slot' => 'deputy_director', 'label' => 'รองผู้อำนวยการฯ',               'page' => 2, 'x' => 56.00, 'y' => 36.20, 'w' => 18.0, 'h' => 2.7, 'name_x' => 55.03, 'name_y' => 41.30, 'name_w' => 25.0, 'date_y' => 0, 'sz' => 16], $getSig('deputy_director', 'นายชิณ สละสุ่ม')),
                    array_merge(['slot' => 'director',        'label' => 'ผู้อำนวยการโรงเรียน',            'page' => 2, 'x' => 56.00, 'y' => 56.80, 'w' => 18.0, 'h' => 2.7, 'name_x' => 55.03, 'name_y' => 61.84, 'name_w' => 25.0, 'date_y' => 0, 'sz' => 16], $getSig('director', 'นางนิกูล ทองหน้าศาล')),
                ],
            ];

        case 'pk11': // หน้า 15 (หนังสือยินยอม PDPA, sz=16)
        default:
            return [
                'pages' => [15],
                'texts' => [
                    ['id' => 'd_day',     'page' => 15, 'x' => 57.50, 'y' => 25.93, 'w' => 4.0,  'sz' => 16, 'align' => 'center', 'text' => $dDay, 'label' => 'วันที่'],
                    ['id' => 'd_month',   'page' => 15, 'x' => 65.50, 'y' => 25.93, 'w' => 11.0, 'sz' => 16, 'align' => 'center', 'text' => $dMonth, 'label' => 'เดือน'],
                    ['id' => 'd_year',    'page' => 15, 'x' => 80.50, 'y' => 25.93, 'w' => 7.0,  'sz' => 16, 'align' => 'center', 'text' => $dYear, 'label' => 'พ.ศ.'],
                    ['id' => 'par_name',  'page' => 15, 'x' => 38.80, 'y' => 29.38, 'w' => 35.5, 'sz' => 16, 'text' => $data['parent_name'] ?? '', 'label' => 'ชื่อผู้ปกครอง'],
                    ['id' => 'par_age',   'page' => 15, 'x' => 78.20, 'y' => 29.38, 'w' => 6.0,  'sz' => 16, 'align' => 'center', 'text' => $data['parent_age'] ?? '', 'label' => 'อายุ'],
                    ['id' => 'par_id',    'page' => 15, 'x' => 34.00, 'y' => 31.88, 'w' => 31.0, 'sz' => 16, 'align' => 'center', 'text' => $data['parent_idcard'] ?? '', 'label' => 'เลขบัตรประชาชน'],
                    ['id' => 'stu_name1', 'page' => 15, 'x' => 43.00, 'y' => 34.36, 'w' => 35.0, 'sz' => 16, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน (1)'],
                    ['id' => 'stu_code',  'page' => 15, 'x' => 49.00, 'y' => 36.85, 'w' => 18.0, 'sz' => 16, 'align' => 'center', 'text' => $studentCode, 'label' => 'เลขประจำตัว'],
                    ['id' => 'grade',     'page' => 15, 'x' => 75.50, 'y' => 36.85, 'w' => 4.2,  'sz' => 16, 'align' => 'center', 'text' => $grade, 'label' => 'ระดับชั้น'],
                    ['id' => 'room',      'page' => 15, 'x' => 83.60, 'y' => 36.85, 'w' => 4.2,  'sz' => 16, 'align' => 'center', 'text' => $room, 'label' => 'ห้อง'],
                    ['id' => 'stu_name2', 'page' => 15, 'x' => 38.50, 'y' => 41.82, 'w' => 46.0, 'sz' => 16, 'text' => $studentFull, 'label' => 'ชื่อนักเรียน (2)'],
                ],
                'signatures' => [
                    array_merge(['slot' => 'parent', 'label' => 'ผู้ให้ความยินยอม (ผู้ปกครอง)', 'page' => 15, 'x' => 46.80, 'y' => 63.80, 'w' => 24.5, 'h' => 2.8, 'name_x' => 46.80, 'name_y' => 68.99, 'name_w' => 25.0, 'date_y' => 0, 'sz' => 16], $getSig('parent', $data['parent_name'] ?? '')),
                ],
            ];
    }
}
