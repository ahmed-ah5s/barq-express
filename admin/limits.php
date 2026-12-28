<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
requireAdmin();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $limit = trim($_POST['limit'] ?? '');
    if (preg_match('/^\d{1,7}(\.\d{1,2})?$/', $limit)) {
        $s = $conn->prepare("UPDATE users SET loan_limit = ? WHERE id = ?"); $s->bind_param("si", $limit, $id); $s->execute();
        $msg = 'Limit saved.';
    } else $msg = 'Enter a valid amount.';
}
$users = $conn->query("SELECT id, name, email, loan_limit FROM users WHERE verification_status = 'verified' ORDER BY name");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Loan Limits</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="user-page-body"><div class="dashboard-container"><?php include('../includes/sidebar_admin.php'); ?>
<main class="main-content"><h2>Loan Limits</h2><p><?= $msg ?></p>
<?php while ($u = $users->fetch_assoc()): ?>
<form method="POST" class="card"><strong><?= htmlspecialchars($u['name']) ?></strong> (<?= htmlspecialchars($u['email']) ?>)
<input type="hidden" name="id" value="<?= $u['id'] ?>">
<input type="number" name="limit" min="0" step="0.01" value="<?= $u['loan_limit'] ?>"> <button class="btn btn-primary">Save limit</button></form>
<?php endwhile; ?></main></div></body></html>
