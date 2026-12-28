<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
requireLogin();
requireVerification($conn);
$user_id = (int)$_SESSION['user_id'];
$user_name = $_SESSION['name'];
$unread_count = getUnreadCount($conn, $user_id);
$me = $conn->query("SELECT balance, profile_pic, role FROM users WHERE id = $user_id")->fetch_assoc();
$profile_pic = $me['profile_pic'];
$page_title = 'Send Money';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account = strtoupper(trim($_POST['account'] ?? ''));
    $amount = trim($_POST['amount'] ?? '');
    $to = preg_match('/^BE\d{8}$/', $account) ? (int)substr($account, 2) : 0;
    if ($me['role'] !== 'user') $msg = 'Your account is blocked.';
    elseif (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $amount) || $amount <= 0) $msg = 'Enter a valid amount.';
    elseif ($to === $user_id) $msg = 'You cannot send money to yourself.';
    else {
        $q = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'user' AND verification_status = 'verified'");
        $q->bind_param("i", $to); $q->execute();
        if (!$q->get_result()->num_rows) $msg = 'Account not found.';
        else {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                $conn->begin_transaction();
                $q = $conn->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?");
                $q->bind_param("sis", $amount, $user_id, $amount); $q->execute();
                if ($q->affected_rows !== 1) { $conn->rollback(); $msg = 'Not enough balance.'; }
                else {
                    $q = $conn->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                    $q->bind_param("si", $amount, $to); $q->execute();
                    $q = $conn->prepare("INSERT INTO transfers (sender_id, receiver_id, amount) VALUES (?, ?, ?)");
                    $q->bind_param("iis", $user_id, $to, $amount); $q->execute();
                    $tid = $conn->insert_id;
                    $note = "You received PKR $amount from " . accountNumber($user_id);
                    $q = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                    $q->bind_param("is", $to, $note); $q->execute();
                    $conn->commit();
                    require_once __DIR__ . '/../includes/email_helper.php';
                    emailUser($conn, $to, $note);
                    emailUser($conn, $user_id, "You sent PKR $amount to " . accountNumber($to));
                    header("Location: receipt.php?ref=T$tid"); exit;
                }
            } catch (Exception $e) { $conn->rollback(); $msg = 'Transfer failed. Try again.'; }
        }
    }
}
if (isset($_GET['sent'])) $msg = 'Money sent.';
$history = $conn->query("SELECT * FROM transfers WHERE sender_id = $user_id OR receiver_id = $user_id ORDER BY id DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Send Money</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></head>
<body class="user-page-body"><div class="dashboard-container">
<?php include('../includes/sidebar_user.php'); ?>
<main class="main-content">
<?php include('../includes/topbar.php'); ?>
<div class="card">
    <p>Your account number: <strong><?= accountNumber($user_id) ?></strong></p>
    <h2>Balance: PKR <?= number_format($me['balance'], 2) ?></h2>
    <p><?= htmlspecialchars($msg) ?></p>
    <form method="POST" onsubmit="return confirm('Send this money?')">
        <button type="button" class="btn btn-outline" id="scanBtn"><i class="fas fa-qrcode"></i> <span>Scan QR</span></button>
        <div id="reader" style="max-width:360px"></div>
        <div class="input-group"><label>Receiver account number</label><input id="account" value="<?= htmlspecialchars($_POST['account'] ?? '') ?>" name="account" placeholder="BE00000002" required></div>
        <div class="input-group"><label>Amount (PKR)</label><input type="number" name="amount" min="1" step="0.01" required></div>
        <button class="btn btn-primary">Send Money</button>
    </form>
</div>
<div class="card"><h3>Recent transfers</h3>
<?php while ($t = $history->fetch_assoc()): $out = $t['sender_id'] == $user_id; ?>
    <p><?= $t['created_at'] ?>: <?= $out ? 'Sent to ' : 'Received from ' ?><?= accountNumber($out ? $t['receiver_id'] : $t['sender_id']) ?>, PKR <?= number_format($t['amount'], 2) ?></p>
<?php endwhile; ?>
</div></main></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
let scanner;
function scan() {
    if (scanner) return;
    scanner = new Html5QrcodeScanner('reader', {fps: 10, qrbox: 220});
    scanner.render(function (text) {
        if (!/^BE\d{8}$/.test(text)) return;
        document.getElementById('account').value = text;
        scanner.clear(); scanner = null;
        document.querySelector('[name=amount]').focus();
    }, function () {});
}
document.getElementById('scanBtn').onclick = scan;
<?php if (isset($_GET['scan'])): ?>scan();<?php endif; ?>
</script></body></html>
