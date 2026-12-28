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
$page_title = 'Receipt';
$ref = $_GET['ref'] ?? ''; $id = (int)substr($ref, 1);
$sql = substr($ref, 0, 1) === 'T'
 ? "SELECT 'transfer' AS type, sender_id AS from_id, receiver_id AS to_id, amount, 'done' AS status, NULL AS payout, NULL AS method, created_at FROM transfers WHERE id = ? AND (sender_id = ? OR receiver_id = ?)"
 : "SELECT type, from_id, to_id, amount, status, payout, method, created_at FROM wallet_tx WHERE id = ? AND (from_id = ? OR to_id = ?)";
$t = q($conn, $sql, 'iii', $id, $uid, $uid)->get_result()->fetch_assoc();
if (!$t) { header('Location: history.php'); exit; }
$name = ['transfer' => 'Money Transfer', 'bill' => 'Bill Payment', 'topup' => 'Mobile Top-up', 'withdraw' => 'Withdrawal', 'deposit' => 'Deposit', 'credit' => 'Agent Credit'][$t['type']];
[$icon, $color, $word] = ['done' => ['fa-check', '#005c4b', 'Success'], 'pending' => ['fa-clock', '#e69500', 'In Process'], 'rejected' => ['fa-times', '#c62828', 'Rejected']][$t['status']];
$to = $t['payout'] ?: ($t['to_id'] ? accountNumber($t['to_id']) : '-');
if ($t['type'] === 'withdraw') $to = $t['method'] === 'Bank' ? $t['payout'] : 'Cash' . ($t['to_id'] ? ' from agent ' . accountNumber($t['to_id']) : ' from Barq Express');
$trx = 'TRX-' . $ref;
include '../includes/page_top.php'; ?>
<div style="max-width:520px;margin:auto;text-align:center">
<a href="dashboard.php" style="float:left;font-size:1.6rem">✕</a>
<div style="width:90px;height:90px;line-height:90px;margin:20px auto;border-radius:50%;background:<?= $color ?>;color:#fff;font-size:2.5rem"><i class="fas <?= $icon ?>"></i></div>
<h2 style="color:<?= $color ?>"><?= "$name $word" ?></h2>
<p><?= date('M j, Y \a\t g:i A', strtotime($t['created_at'])) ?><br>Transaction ID: <?= htmlspecialchars($trx) ?></p>
<?php if ($t['status'] === 'pending'): ?><p><b>Your transaction is in process.</b></p><p>سيتم تنفيذ طلبك خلال ساعة إلى ساعتين بعد الموافقة. <?= $t['type'] === 'deposit' ? 'لم يُضف المبلغ بعد.' : 'لم يُخصم المبلغ بعد.' ?></p><?php endif; ?>
<div class="card" id="rc" style="text-align:left">
<?php foreach (['Sent to' => "$name: $to", 'Sent from' => $t['from_id'] ? 'PKR Current Account ' . accountNumber($t['from_id']) : '-', 'Amount' => 'PKR ' . number_format($t['amount'], 2), 'Total Amount' => 'PKR ' . number_format($t['amount'], 2)] as $k => $v): ?>
<div style="border-bottom:1px solid #ddd;padding:10px 0"><small><?= $k ?></small><br><b><?= htmlspecialchars($v) ?></b></div>
<?php endforeach; ?>
</div>
<button class="btn btn-primary btn-block" onclick="share()"><i class="fas fa-share-alt"></i> Share Receipt</button>
</div></main></div>
<script>
function share() {
    var text = <?= json_encode("$name $word\n$trx\nPKR " . number_format($t['amount'], 2)) ?>;
    if (navigator.share) navigator.share({text: text}).catch(function () {});
    else if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () { alert('Receipt copied'); });
    else window.print();
}
</script></body></html>
