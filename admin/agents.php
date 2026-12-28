<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
require('../includes/wallet_lib.php');
requireSuperAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)substr(strtoupper(trim($_POST['account'])), 2);
    $amount = trim($_POST['amount']);
    $conn->begin_transaction();
    $ok = q($conn, "SELECT id FROM users WHERE id = ? AND verification_status = 'verified'", 'i', $id)->get_result()->num_rows;
    if ($ok) {
        q($conn, "UPDATE users SET is_agent = ? WHERE id = ?", 'ii', isset($_POST['remove']) ? 0 : 1, $id);
        if (!isset($_POST['remove']) && validAmount($amount)) {
            moveMoney($conn, null, $id, $amount);
            q($conn, "INSERT INTO wallet_tx (type, to_id, amount, status) VALUES ('credit', ?, ?, 'done')", 'is', $id, $amount);
        }
    }
    $conn->commit();
}
$agents = $conn->query("SELECT id, name, balance FROM users WHERE is_agent = 1");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Agents</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="user-page-body"><div class="dashboard-container"><?php include('../includes/sidebar_admin.php'); ?>
<main class="main-content"><div class="card"><h2>Agents</h2>
<form method="POST"><div class="input-group"><label>Account number</label><input name="account" placeholder="BE00000002" required></div>
<div class="input-group"><label>Add credit (PKR, optional)</label><input name="amount" type="number" min="0" step="0.01"></div>
<button class="btn btn-primary">Make agent / add credit</button> <button class="btn btn-outline" name="remove">Remove agent</button></form></div>
<div class="card"><?php while ($a = $agents->fetch_assoc()): ?><p><?= accountNumber($a['id']) ?> · <?= htmlspecialchars($a['name']) ?> · PKR <?= number_format($a['balance'], 2) ?></p><?php endwhile; ?></div>
</main></div></body></html>
