<?php
declare(strict_types=1);

// ---------- Configuration ----------
const DB_HOST = '127.0.0.1';
const DB_NAME = 'saluangac_Mou';
const DB_USER = 'saluangac_saluangac';
const DB_PASS = 'wun426655';
const SCHOOL_NAME = 'โรงเรียนสระหลวงพิทยาคม';
const SCHOOL_PROVINCE = 'อำเภอเมืองพิจิตร จังหวัดพิจิตร';

// ---------- Session ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// ---------- PDO ----------
$dbDriver = 'mysql';
$pdo = null;

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 1,
        ]
    );
} catch (Throwable $e) {
    // If MySQL is not running or database does not exist, use local SQLite for instant testing
    $dbDriver = 'sqlite';
    $sqliteFile = __DIR__ . '/slp_mou.sqlite';
    $isNew = !file_exists($sqliteFile);
    $pdo = new PDO('sqlite:' . $sqliteFile, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->sqliteCreateFunction('NOW', fn() => date('Y-m-d H:i:s'));
    $pdo->sqliteCreateFunction('IF', fn($c, $a, $b) => $c ? $a : $b);

    if ($isNew || filesize($sqliteFile) === 0) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              username VARCHAR(50) NOT NULL UNIQUE,
              password_hash VARCHAR(255) NOT NULL,
              fullname VARCHAR(150) NOT NULL,
              position VARCHAR(150) NOT NULL DEFAULT '',
              role VARCHAR(50) NOT NULL DEFAULT 'teacher',
              signature_data TEXT NULL,
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS mou_records (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              academic_year VARCHAR(4) NOT NULL,
              student_code VARCHAR(20) NOT NULL,
              student_title VARCHAR(20) NOT NULL DEFAULT '',
              student_name VARCHAR(150) NOT NULL,
              class_room VARCHAR(30) NOT NULL,
              student_no VARCHAR(10) NOT NULL DEFAULT '',
              parent_title VARCHAR(20) NOT NULL DEFAULT '',
              parent_name VARCHAR(150) NOT NULL,
              parent_phone VARCHAR(20) NOT NULL,
              form_data TEXT NULL,
              student_sig TEXT NULL,
              parent_sig TEXT NULL,
              teacher_id INTEGER NOT NULL,
              advisor2_id INTEGER NULL,
              grade_head_id INTEGER NULL,
              head_discipline_id INTEGER NULL,
              head_affairs_id INTEGER NULL,
              deputy_director_id INTEGER NULL,
              director_id INTEGER NULL,
              status VARCHAR(30) NOT NULL DEFAULT 'pending_parent',
              approved_at DATETIME NULL,
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS pk_records (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              pk_type VARCHAR(10) NOT NULL,
              doc_number VARCHAR(50) NOT NULL,
              student_code VARCHAR(20) NOT NULL,
              student_title VARCHAR(20) NOT NULL DEFAULT '',
              student_name VARCHAR(150) NOT NULL,
              class_room VARCHAR(30) NOT NULL,
              student_no VARCHAR(10) NOT NULL DEFAULT '',
              form_data TEXT NULL,
              student_sig TEXT NULL,
              parent_sig TEXT NULL,
              recorder_id INTEGER NOT NULL,
              advisor2_id INTEGER NULL,
              grade_head_id INTEGER NULL,
              head_discipline_id INTEGER NULL,
              head_affairs_id INTEGER NULL,
              deputy_director_id INTEGER NULL,
              director_id INTEGER NULL,
              head_approved_at DATETIME NULL,
              director_approved_at DATETIME NULL,
              status VARCHAR(30) NOT NULL DEFAULT 'draft',
              created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
    }
}
define('DATABASE_DRIVER', $dbDriver);

// ---------- Helpers ----------
const ROLE_LABELS = [
    'admin' => 'ผู้ดูแลระบบ',
    'teacher' => 'ครู / ครูที่ปรึกษา',
    'grade_head' => 'หัวหน้าระดับชั้น',
    'head_discipline' => 'หัวหน้างานวินัยและแก้ไขพฤติกรรม',
    'head_affairs' => 'หัวหน้ากลุ่มบริหารกิจการนักเรียน',
    'deputy_director' => 'รองผู้อำนวยการกลุ่มบริหารกิจการนักเรียน',
    'director' => 'ผู้อำนวยการโรงเรียน',
];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(array $roles = []): array
{
    $u = current_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    }
    return $u;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf'] ?? '', $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Accept only PNG data URLs (<= ~1.5MB); return null when empty/invalid. */
function valid_sig(?string $s): ?string
{
    if (!$s) return null;
    if (strlen($s) > 1_500_000) return null;
    return preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $s) ? $s : null;
}

function get_user(PDO $pdo, ?int $id): ?array
{
    if (!$id) return null;
    $st = $pdo->prepare('SELECT id, fullname, position, role, signature_data FROM users WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function thai_date(?string $d, bool $withTime = false): string
{
    if (!$d) return '-';
    $ts = strtotime($d);
    if (!$ts) return '-';
    $m = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    $s = (int)date('j', $ts) . ' ' . $m[(int)date('n', $ts)] . ' ' . ((int)date('Y', $ts) + 543);
    return $withTime ? $s . ' เวลา ' . date('H:i', $ts) . ' น.' : $s;
}

const MOU_STATUS = [
    'pending_parent'   => ['รอลายเซ็นนักเรียน/ผู้ปกครอง', 'bg-amber-50 text-amber-700 border border-amber-200'],
    'pending_director' => ['รอผู้บริหารอนุมัติ', 'bg-sky-50 text-sky-700 border border-sky-200'],
    'approved'         => ['อนุมัติสมบูรณ์', 'bg-emerald-50 text-emerald-700 border border-emerald-200'],
];
const PK_STATUS = [
    'draft'            => ['ฉบับร่าง', 'bg-slate-100 text-slate-600 border border-slate-200'],
    'pending_head'     => ['รอหัวหน้าฝ่ายปกครอง', 'bg-amber-50 text-amber-700 border border-amber-200'],
    'pending_director' => ['รอผู้บริหารอนุมัติ', 'bg-sky-50 text-sky-700 border border-sky-200'],
    'approved'         => ['อนุมัติสมบูรณ์', 'bg-emerald-50 text-emerald-700 border border-emerald-200'],
];

function status_badge(array $map, string $status): string
{
    [$label, $cls] = $map[$status] ?? [$status, 'bg-slate-100 text-slate-600'];
    return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold shadow-sm ' . $cls . '"><span class="w-1.5 h-1.5 rounded-full bg-current"></span>' . e($label) . '</span>';
}

