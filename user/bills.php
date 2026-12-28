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
$page_title = 'Bill Payment';
$options = ['BTCL / PTCL', 'Electricity - LESCO', 'Electricity - K-Electric', 'Gas - SNGPL', 'Water - WASA', 'Internet - StormFiber', 'Internet - Nayatel', 'UMT Fee'];
$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service = $_POST['service'] ?? ''; $ref = trim($_POST['ref'] ?? ''); $amount = trim($_POST['amount'] ?? '');
    if ($me['role'] !== 'user' || !in_array($service, $options, true) || !preg_match('/^[0-9A-Za-z+\- ]{4,30}$/', $ref) || !validAmount($amount)) $_SESSION['flash'] = 'تحقق من البيانات';
    elseif ($amount > $me['balance']) $_SESSION['flash'] = 'الرصيد غير كافٍ';
    else {
        q($conn, "INSERT INTO wallet_tx (type, from_id, amount, status, payout) VALUES ('bill', ?, ?, 'pending', ?)", 'iss', $uid, $amount, "$service: $ref");
        header("Location: receipt.php?ref=W{$conn->insert_id}"); exit;
        $_SESSION['flash'] = 'تم استلام طلبك. سيتم تنفيذه خلال ساعة إلى ساعتين بعد موافقة الإدارة. لم يُخصم المبلغ بعد.';
    }
    header('Location: ' . basename(__FILE__)); exit;
}
include '../includes/page_top.php'; ?>
<div style="max-width:520px"><h2>Bill Payment</h2>
<p>Balance: PKR <?= number_format($me['balance'], 2) ?></p>
<?php if ($msg): ?><div class="card"><strong><?= htmlspecialchars($msg) ?></strong></div><?php endif; ?>
<form method="POST" class="card">
<div class="input-group"><label>Choose service</label><select name="service" required>
<?php foreach ($options as $o): ?><option><?= htmlspecialchars($o) ?></option><?php endforeach; ?></select></div>
<div class="input-group"><label>Consumer / account / student number</label><input name="ref" required></div>
<div class="input-group"><label>Amount (PKR)</label><input id="amt" type="number" inputmode="decimal" name="amount" min="1" step="0.01" required></div>
<button class="btn btn-primary btn-block">Send request</button></form></div>
</main></div></body></html>
