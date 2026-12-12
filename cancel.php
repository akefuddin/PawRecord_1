<?php
require '../includes/db.php'; require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = get_appt($_POST['id'] ?? 0);
    $future = strtotime($a['appt_date'] . ' ' . $a['start_time']) > time();
    if (in_array($a['status'], ['pending', 'confirmed']) && $future && ($a['payment_status'] !== 'verifying' || is_admin())) {
        cancel_appt($a, refund_amount($a));
    }
}
go('book/list.php?cancelled=1');
