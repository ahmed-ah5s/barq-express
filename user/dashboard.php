<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
requireLogin();
requireVerification($conn);
$uid = (int)$_SESSION['user_id'];
$user_name = $_SESSION['name'];
$unread_count = getUnreadCount($conn, $uid);
$profile_pic = $conn->query("SELECT profile_pic FROM users WHERE id = $uid")->fetch_assoc()['profile_pic'];
$page_title = 'Home';
$me = $conn->query("SELECT balance FROM users WHERE id = $uid")->fetch_assoc();
$recent = $conn->query("SELECT * FROM (SELECT type, from_id, to_id, amount, status, created_at FROM wallet_tx WHERE from_id = $uid OR to_id = $uid
 UNION ALL SELECT 'transfer', sender_id, receiver_id, amount, 'done', created_at FROM transfers WHERE sender_id = $uid OR receiver_id = $uid) x ORDER BY created_at DESC LIMIT 5");
include '../includes/page_top.php'; ?>
<p class="hello"><small>Welcome,</small><?= htmlspecialchars($user_name) ?></p>
<div class="account">
  <div>Current Account · <?= accountNumber($uid) ?></div>
  <h2>PKR <span id="bal" data-v="<?= number_format($me['balance'], 2) ?>">••••••</span>
  <i class="fas fa-eye" style="cursor:pointer;font-size:1.2rem" onclick="var b=document.getElementById('bal');b.textContent=b.textContent==b.dataset.v?'••••••':b.dataset.v"></i></h2>
  <div class="acts"><a href="deposit.php">+<br>Deposit</a><a href="withdraw.php">↓<br>Withdraw</a><a href="transfer.php">↑<br>Transfer</a></div>
</div>
<h3>Quick Actions</h3>
<div class="grid4">
<?php foreach ([['bills.php','fa-bolt','Bills'],['topup.php','fa-mobile-alt','Top-up'],['transfer.php?scan=1','fa-expand','Scan'],['qr.php','fa-qrcode','My QR'],['loans.php','fa-hand-holding-heart','Loans'],['history.php','fa-receipt','History']] as [$u,$i,$l]): ?>
<a href="<?= $u ?>"><i class="fas <?= $i ?>"></i><?= t($l) ?></a>
<?php endforeach; ?>
</div>
<h3>Recent Transactions <a href="history.php" style="font-size:.9rem">See All</a></h3>
<?php if (!$recent->num_rows): ?><p>No transactions yet.</p><?php endif; ?>
<?php while ($r = $recent->fetch_assoc()): $in = $r['to_id'] == $uid; ?>
<div class="row"><i class="fas <?= $in ? 'fa-arrow-down' : 'fa-arrow-up' ?>"></i><span><?= ucfirst($r['type']) ?> (<?= $r['status'] ?>)<br><small><?= $r['created_at'] ?></small></span><b><?= $in ? '+' : '-' ?> PKR <?= number_format($r['amount'], 2) ?></b></div>
<?php endwhile; ?>
</main></div></body></html>
