<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
requireLogin();
requireVerification($conn);
$uid = (int)$_SESSION['user_id'];
$user_name = $_SESSION['name'];
$unread_count = getUnreadCount($conn, $uid);
$profile_pic = $conn->query("SELECT profile_pic FROM users WHERE id = $uid")->fetch_assoc()['profile_pic'];
require('../includes/wallet_lib.php');
require_once '../includes/email_helper.php';
// Call with the user row locked when money is involved
function loanData($conn, $uid) {
    $rows = q($conn, "SELECT l.*, l.amount - COALESCE((SELECT SUM(amount) FROM repayments r WHERE r.loan_id = l.id AND r.status = 'verified'), 0) AS remaining FROM loans l WHERE user_id = ? AND status IN ('pending','approved') ORDER BY id DESC", 'i', $uid)->get_result()->fetch_all(MYSQLI_ASSOC);
    return array_values(array_filter($rows, fn($l) => $l['remaining'] > 0));
}
$page_title = 'Loans';
$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = trim($_POST['amount'] ?? '');
    try {
        $conn->begin_transaction();
        $u = q($conn, "SELECT balance, loan_limit, role FROM users WHERE id = ? FOR UPDATE", 'i', $uid)->get_result()->fetch_assoc();
        if ($u['role'] !== 'user' || !validAmount($amount)) throw new Exception('Check your details');
        $loans = loanData($conn, $uid);
        if (isset($_POST['repay'])) {
            $mine = array_values(array_filter($loans, fn($l) => $l['id'] == $_POST['repay'] && $l['status'] === 'approved'));
            if (!$mine || $amount > $mine[0]['remaining']) throw new Exception('Check your details');
            moveMoney($conn, $uid, null, $amount);
            q($conn, "INSERT INTO repayments (loan_id, user_id, amount, payment_date, method, status) VALUES (?, ?, ?, CURDATE(), 'Wallet', 'verified')", 'iis', $mine[0]['id'], $uid, $amount);
            $note = "You repaid PKR $amount for loan LN-{$mine[0]['id']}.";
        } else {
            if ($amount < 500 || $amount > $u['loan_limit'] - array_sum(array_column($loans, 'remaining'))) throw new Exception('Amount is above your available limit (minimum PKR 500)');
            $purpose = substr(trim($_POST['purpose'] ?? ''), 0, 200);
            q($conn, "INSERT INTO loans (user_id, amount, purpose, duration, status) VALUES (?, ?, ?, 1, 'pending')", 'iss', $uid, $amount, $purpose);
            $note = "Your loan request of PKR $amount was sent to the admin.";
        }
        q($conn, "INSERT INTO notifications (user_id, message) VALUES (?, ?)", 'is', $uid, $note);
        $conn->commit();
        emailUser($conn, $uid, $note);
        $_SESSION['flash'] = 'Success';
        header('Location: loans.php'); exit;
    } catch (Exception $e) { $conn->rollback(); $msg = $e->getMessage(); }
}
$loans = loanData($conn, $uid);
$limit = (float)q($conn, "SELECT loan_limit FROM users WHERE id = ?", 'i', $uid)->get_result()->fetch_row()[0];
$used = array_sum(array_column($loans, 'remaining'));
$free = max(0, $limit - $used);
include '../includes/page_top.php'; ?>
<div class="account">
  <div>0% Interest-Free Loans</div>
  <h2>PKR <?= number_format($free, 2) ?></h2><div>Available to borrow</div>
  <progress max="<?= max(1, $limit) ?>" value="<?= $used ?>" style="width:100%"></progress>
  <div>Used: PKR <?= number_format($used, 2) ?> · Limit: PKR <?= number_format($limit, 2) ?></div>
  <div>Payback: 30 days</div>
</div>
<?php if ($msg): ?><p><strong><?= htmlspecialchars($msg) ?></strong></p><?php endif; ?>
<?php if ($free >= 500): ?>
<div class="card"><h3>Get a loan</h3><form method="POST">
<div class="input-group"><label>Amount (PKR)</label><input type="number" inputmode="decimal" name="amount" min="500" max="<?= $free ?>" step="0.01" required></div>
<div class="input-group"><label>Purpose (optional)</label><input name="purpose" maxlength="200"></div>
<button class="btn btn-primary btn-block">Request loan</button></form></div>
<?php else: ?><p>You have no available limit. Repay a loan, or ask the admin for a higher limit.</p><?php endif; ?>
<h3>Active &amp; Pending Loans (<?= count($loans) ?>)</h3>
<?php foreach ($loans as $l): ?>
<div class="card"><h3>LN-<?= $l['id'] ?> · <?= $l['status'] === 'approved' ? 'ACTIVE' : 'PENDING' ?></h3>
<p>Loan: PKR <?= number_format($l['amount'], 2) ?> (Fee: PKR 0.00)</p>
<p><strong>Remaining: PKR <?= number_format($l['remaining'], 2) ?></strong></p>
<?php if ($l['status'] === 'approved'): ?>
<p>Due date: <?= $l['due_date'] ? date('d/m/Y', strtotime($l['due_date'])) : '-' ?></p>
<form method="POST" onsubmit="return confirm('Repay from your wallet?')"><input type="hidden" name="repay" value="<?= $l['id'] ?>">
<div class="input-group"><input type="number" inputmode="decimal" name="amount" min="1" step="0.01" max="<?= $l['remaining'] ?>" value="<?= $l['remaining'] ?>" required></div>
<button class="btn btn-primary btn-block">Repay now from wallet</button></form>
<?php endif; ?></div>
<?php endforeach; ?>
<p><a href="loan_history.php">Loan history</a></p>
</main></div></body></html>
