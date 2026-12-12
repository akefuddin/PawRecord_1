<?php
// ---------- Clinic settings (change here) ----------
define('TIMEZONE', 'Asia/Kolkata');
define('DB_TIMEZONE', '+05:30');   // must match TIMEZONE so booking times and "now" agree
define('CURRENCY', '₹ ');
define('UPI_ID', '9209278695@kotakbank');
define('UPI_NAME', 'SHAIKH AKEFUDDIN AREFUDDIN');
define('OPEN_TIME', '09:00');
define('CLOSE_TIME', '17:00');
define('LUNCH_START', '13:00');
define('LUNCH_END', '14:00');
define('CLOSED_DAYS', [0]);        // 0 = Sunday
define('SLOT_STEP', 15);           // minutes between possible start times
define('LEAD_MINUTES', 60);        // patients must book at least this far ahead
define('HOLD_MINUTES', 15);        // unpaid bookings release their slot after this long

date_default_timezone_set(TIMEZONE);
session_start();

// URL of this folder, detected automatically (works whatever the folder is called)
$_root = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$_app = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
define('BASE', ($_root !== '' && stripos($_app, $_root) === 0) ? rtrim(substr($_app, strlen($_root)), '/') . '/' : '/pawrecord/');

$pdo = new PDO('mysql:host=localhost;dbname=pawrecord;charset=utf8mb4', 'root', '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("SET time_zone = '" . DB_TIMEZONE . "'");

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }
function go($page) { header('Location: ' . BASE . $page); exit; }
function require_login() { if (empty($_SESSION['uid'])) go('login.php'); }
function is_admin() { return ($_SESSION['role'] ?? '') === 'admin'; }
function require_admin() { if (empty($_SESSION['uid'])) go('admin/login.php'); if (!is_admin()) go('dashboard.php'); }
function money($n) { return CURRENCY . number_format($n, 2); }
function badge($s) { return '<span class="badge b-' . h($s) . '">' . ucfirst(h($s)) . '</span>'; }
function ref_no($id) { return 'PR-' . str_pad($id, 5, '0', STR_PAD_LEFT); }
function pet_emoji($s) { return ['Dog' => '🐶', 'Cat' => '🐱', 'Rabbit' => '🐰', 'Bird' => '🐦'][$s] ?? '🐾'; }

// Returns a pet only if it belongs to the logged-in user (or the user is admin)
function get_pet($id) {
    global $pdo;
    $q = $pdo->prepare('SELECT p.*, u.name AS owner FROM pets p JOIN users u ON u.id = p.owner_id WHERE p.id = ?');
    $q->execute([$id]);
    $pet = $q->fetch();
    if (!$pet || (!is_admin() && $pet['owner_id'] != $_SESSION['uid'])) go('dashboard.php');
    return $pet;
}

// Unpaid bookings free their slot after HOLD_MINUTES
function expire_pending() {
    global $pdo;
    $pdo->exec("UPDATE appointments SET status = 'cancelled' WHERE status = 'pending' AND payment_status = 'unpaid'
        AND created_at < (NOW() - INTERVAL " . HOLD_MINUTES . " MINUTE)");
}

// Appointment, only if it belongs to the logged-in user (or the user is admin)
function get_appt($id) {
    global $pdo;
    $q = $pdo->prepare('SELECT a.*, s.name AS service, p.name AS pet, p.owner_id, u.name AS owner FROM appointments a
        JOIN services s ON s.id = a.service_id JOIN pets p ON p.id = a.pet_id JOIN users u ON u.id = p.owner_id WHERE a.id = ?');
    $q->execute([$id]);
    $a = $q->fetch();
    if (!$a || (!is_admin() && $a['owner_id'] != $_SESSION['uid'])) go(is_admin() ? 'admin/bookings.php' : 'book/list.php');
    return $a;
}

// SCHEDULER: free start times for a visit of $minutes. One doctor = one queue.
// Skips closed days, the lunch break, past times and anything overlapping another active booking.
function free_slots($date, $minutes, $exclude = 0, $lead = true) {
    global $pdo;
    expire_pending();
    if (in_array((int)date('w', strtotime($date)), CLOSED_DAYS)) return [];
    $q = $pdo->prepare("SELECT start_time, end_time FROM appointments WHERE appt_date = ? AND status <> 'cancelled' AND id <> ?");
    $q->execute([$date, $exclude]);
    $busy = $q->fetchAll();
    $busy[] = ['start_time' => LUNCH_START . ':00', 'end_time' => LUNCH_END . ':00'];
    $slots = [];
    $close = strtotime("$date " . CLOSE_TIME);
    for ($t = strtotime("$date " . OPEN_TIME); $t + $minutes * 60 <= $close; $t += SLOT_STEP * 60) {
        if ($lead && $t <= time() + LEAD_MINUTES * 60) continue;
        $end = $t + $minutes * 60; $ok = true;
        foreach ($busy as $b) {
            if (strtotime("$date {$b['start_time']}") < $end && strtotime("$date {$b['end_time']}") > $t) { $ok = false; break; }
        }
        if ($ok) $slots[] = date('H:i:s', $t);
    }
    return $slots;
}

// REFUND POLICY: 24+ hours before = 100%, less = 50%. Only paid bookings have anything to refund.
function refund_amount($a) {
    if ($a['payment_status'] !== 'paid') return 0;
    $hours = (strtotime($a['appt_date'] . ' ' . $a['start_time']) - time()) / 3600;
    return $hours >= 24 ? $a['fee'] : round($a['fee'] * 0.5, 2);
}

// Cancel a booking and queue the refund (the admin sends it by UPI, then marks it sent)
function cancel_appt($a, $refund) {
    global $pdo;
    if ($refund > 0) {
        $pdo->prepare("INSERT INTO payments (appointment_id, type, method, amount, reference, status) VALUES (?, 'refund', 'original', ?, ?, 'pending')")
            ->execute([$a['id'], $refund, 'RFD' . strtoupper(uniqid())]);
        $pdo->prepare("UPDATE appointments SET payment_status = 'refunded' WHERE id = ?")->execute([$a['id']]);
    }
    $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?")->execute([$a['id']]);
}
