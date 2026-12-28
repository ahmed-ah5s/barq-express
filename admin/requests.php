<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
require('../includes/wallet_lib.php');
require_once '../includes/email_helper.php';
requireAdmin();
$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $approve = ($_POST['do'] ?? '') === 'approve';
    try {
        $conn->begin_transaction();
        $t = q($conn, "SELECT * FROM wallet_tx WHERE id = ? AND status = 'pending' AND type IN ('withdraw','bill','topup') FOR UPDATE", 'i', $id)->get_result()->fetch_assoc();
        if (!$t) throw new Exception('This request was already handled.');
        if ($approve) moveMoney($conn, $t['from_id'], $t['to_id'], $t['amount']);
        q($conn, "UPDATE wallet_tx SET status = ? WHERE id = ?", 'si', $approve ? 'done' : 'rejected', $id);
        $note = "Your {$t['type']} request of PKR {$t['amount']} (transaction W$id) was " . ($approve ? 'approved. The money was deducted from your account.' : 'rejected. No money was deducted.') . ($t['payout'] ? " Details: {$t['payout']}" : '');
        q($conn, "INSERT INTO notifications (user_id, message) VALUES (?, ?)", 'is', $t['from_id'], $note);
        $conn->commit();
        emailUser($conn, $t['from_id'], $note . (defined('APP_URL') ? ' Receipt: ' . APP_URL . "/user/receipt.php?ref=W$id" : ''));
        $_SESSION['flash'] = 'Saved.';
    } catch (Exception $e) { $conn->rollback(); $_SESSION['flash'] = $e->getMessage(); }
    header('Location: requests.php'); exit;
}
$rows = $conn->query("SELECT t.*, u.name, u.balance, a.name AS agent FROM wallet_tx t JOIN users u ON u.id = t.from_id LEFT JOIN users a ON a.id = t.to_id WHERE t.status = 'pending' AND t.type IN ('withdraw','bill','topup') ORDER BY t.id");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Money Requests</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="user-page-body"><div class="dashboard-container"><?php include('../includes/sidebar_admin.php'); ?>
<main class="main-content"><h2>Money Requests (<?= $rows->num_rows ?>)</h2><p><?= htmlspecialchars($msg) ?></p>
<?php while ($r = $rows->fetch_assoc()): ?>
<form method="POST" class="card"><input type="hidden" name="id" value="<?= $r['id'] ?>">
<p><b>W<?= $r['id'] ?> · <?= ucfirst($r['type']) ?> · PKR <?= number_format($r['amount'], 2) ?></b></p>
<p><?= htmlspecialchars($r['name']) ?> (<?= accountNumber($r['from_id']) ?>), balance PKR <?= number_format($r['balance'], 2) ?></p>
<p><?= htmlspecialchars(trim(($r['agent'] ? "Agent: {$r['agent']}. " : '') . "{$r['method']} {$r['payout']} {$r['agent_note']}")) ?></p>
<button class="btn btn-primary" name="do" value="approve">Approve</button> <button class="btn btn-outline" name="do" value="reject">Reject</button></form>
<?php endwhile; ?></main></div></body></html>
