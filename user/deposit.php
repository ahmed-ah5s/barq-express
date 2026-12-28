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
$page_title = 'Deposit';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = trim($_POST['amount'] ?? ''); $agent = (int)($_POST['agent'] ?? 0);
    $ok = q($conn, "SELECT id FROM users WHERE id = ? AND is_agent = 1 AND role = 'user'", 'i', $agent)->get_result()->num_rows;
    if ($me['role'] !== 'user' || !$ok || $agent === $uid || !validAmount($amount)) $msg = 'تحقق من البيانات';
    else {
        q($conn, "INSERT INTO wallet_tx (type, from_id, to_id, amount, status) VALUES ('deposit', ?, ?, ?, 'pending')", 'iis', $agent, $uid, $amount);
        header("Location: receipt.php?ref=W{$conn->insert_id}"); exit;
    }
}
$agents = q($conn, "SELECT id, name FROM users WHERE is_agent = 1 AND role = 'user' AND id <> ?", 'i', $uid)->get_result()->fetch_all(MYSQLI_ASSOC);
include '../includes/page_top.php'; ?>
<style>.pick{display:block;border:2px solid #ddd;border-radius:16px;padding:14px;margin:8px 0}.pick:has(:checked){border-color:#005c4b;background:#eef4f2;color:#111}</style>
<div style="max-width:520px"><h2>Deposit Money</h2>
<div class="row"><span>Account Number</span><b><?= accountNumber($uid) ?></b></div>
<?php if ($msg): ?><p><strong><?= $msg ?></strong></p><?php endif; ?>
<form method="POST">
<p>Enter Amount (PKR)</p><input type="number" inputmode="decimal" name="amount" min="1" step="0.01" required style="font-size:2.2rem;width:100%;text-align:center">
<h3>Select an Agent (<?= count($agents) ?> available)</h3>
<?php foreach ($agents as $i => $a): ?><label class="pick"><input type="radio" name="agent" value="<?= $a['id'] ?>" required <?= $i ? '' : 'checked' ?>> <b><?= htmlspecialchars($a['name']) ?></b><br><small>Verified agent · Free</small></label><?php endforeach; ?>
<p>Give the cash to the agent. The money is added after the agent approves.</p>
<button class="btn btn-primary btn-block">Confirm Deposit</button></form></div>
</main></div></body></html>
