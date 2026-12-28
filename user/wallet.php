<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
require('../includes/wallet_lib.php');
requireLogin();
requireVerification($conn);
$uid = (int)$_SESSION['user_id'];
$user_name = $_SESSION['name'];
$unread_count = getUnreadCount($conn, $uid);
$me = q($conn, "SELECT balance, profile_pic, is_agent, role FROM users WHERE id = ?", 'i', $uid)->get_result()->fetch_assoc();
$profile_pic = $me['profile_pic'];
$page_title = 'Wallet';
$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';
    $amount = trim($_POST['amount'] ?? '');
    try {
        if ($me['role'] !== 'user') throw new Exception('Check your details');
        $conn->begin_transaction();
        if ($do === 'deposit' || $do === 'withdraw') {
            $agent = (int)($_POST['agent'] ?? 0);
            $ok = q($conn, "SELECT id FROM users WHERE id = ? AND is_agent = 1 AND role = 'user'", 'i', $agent)->get_result()->num_rows;
            if (!$ok || $agent === $uid || !validAmount($amount)) throw new Exception('Check your details');
            if ($do === 'withdraw' && $amount > $me['balance']) throw new Exception('Not enough balance');
            $from = $do === 'deposit' ? $agent : $uid;
            $to = $do === 'deposit' ? $uid : $agent;
            q($conn, "INSERT INTO wallet_tx (type, from_id, to_id, amount, status) VALUES (?, ?, ?, ?, 'pending')", 'siis', $do, $from, $to, $amount);
        } elseif (false) {
            $ref = trim($_POST['ref'] ?? '');
            if (!validAmount($amount) || !preg_match('/^[0-9A-Za-z+\- ]{4,30}$/', $ref)) throw new Exception('Check your details');
            moveMoney($conn, $uid, null, $amount);
            q($conn, "INSERT INTO wallet_tx (type, from_id, amount, note, status) VALUES (?, ?, ?, ?, 'done')", 'siss', $do, $uid, $amount, $ref);
        } elseif (($do === 'approve' || $do === 'reject') && $me['is_agent']) {
            $id = (int)$_POST['id'];
            $tx = q($conn, "SELECT * FROM wallet_tx WHERE id = ? AND status = 'pending' AND ((type = 'deposit' AND from_id = ?)) FOR UPDATE", 'ii', $id, $uid)->get_result()->fetch_assoc();
            if (!$tx) throw new Exception('Check your details');
            if ($do === 'approve') moveMoney($conn, $tx['from_id'], $tx['to_id'], $tx['amount']);
            q($conn, "UPDATE wallet_tx SET status = ? WHERE id = ?", 'si', $do === 'approve' ? 'done' : 'rejected', $id);
            $client = $tx['type'] === 'deposit' ? $tx['to_id'] : $tx['from_id'];
            q($conn, "INSERT INTO notifications (user_id, message) VALUES (?, ?)", 'is', $client, "Your {$tx['type']} of PKR {$tx['amount']} was " . ($do === 'approve' ? 'approved' : 'rejected'));
        } else throw new Exception('Check your details');
        $conn->commit();
        require_once __DIR__ . '/../includes/email_helper.php';
        if ($do === 'approve' || $do === 'reject') emailUser($conn, $client, "Your {$tx['type']} of PKR {$tx['amount']} was " . ($do === 'approve' ? 'approved' : 'rejected') . (defined('APP_URL') ? '. Receipt: ' . APP_URL . "/user/receipt.php?ref=W$id" : ''));
        elseif ($do === 'bill' || $do === 'topup') emailUser($conn, $uid, "Your payment of PKR $amount is complete (demo).");
        $_SESSION['flash'] = 'Success';
        header('Location: wallet.php'); exit;
    } catch (Exception $e) {
        $conn->rollback();
        $msg = in_array($e->getMessage(), ['Not enough balance', 'Check your details']) ? $e->getMessage() : 'Check your details';
    }
}
$agents = q($conn, "SELECT id, name FROM users WHERE is_agent = 1 AND role = 'user' AND id <> ?", 'i', $uid)->get_result()->fetch_all(MYSQLI_ASSOC);
include '../includes/page_top.php'; ?>
<div class="card"><p><?= t('Account number') ?>: <strong><?= accountNumber($uid) ?></strong></p>
<h2><?= t('Balance') ?>: PKR <?= number_format($me['balance'], 2) ?></h2><p><?= $msg ? t($msg) : '' ?></p></div>
<p><a class="btn btn-primary" href="deposit.php"><?= t('Deposit') ?></a> <a class="btn btn-primary" href="withdraw.php"><?= t('Withdraw') ?></a></p>
<?php
if ($me['is_agent']):
$pending = q($conn, "SELECT * FROM wallet_tx WHERE status = 'pending' AND ((type = 'deposit' AND from_id = ?))", 'i', $uid)->get_result(); ?>
<div class="card"><h3><?= t('Requests to approve') ?></h3>
<?php while ($p = $pending->fetch_assoc()): ?>
<form method="POST"><input type="hidden" name="id" value="<?= $p['id'] ?>">
<p><?= t($p['type']) ?>: <?= accountNumber($p['type'] === 'deposit' ? $p['to_id'] : $p['from_id']) ?>, PKR <?= number_format($p['amount'], 2) ?><br><?= htmlspecialchars(trim(($p['method'] ?? '') . ' ' . ($p['payout'] ?? '') . ' ' . ($p['agent_note'] ?? ''))) ?></p>
<button class="btn btn-primary" name="do" value="approve"><?= t('Approve') ?></button>
<button class="btn btn-outline" name="do" value="reject"><?= t('Reject') ?></button></form>
<?php endwhile; ?></div>
<?php endif; ?>
</main></div></body></html>
