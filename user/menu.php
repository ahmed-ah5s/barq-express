<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
requireLogin();
requireVerification($conn);
$uid = (int)$_SESSION['user_id'];
$user_name = $_SESSION['name'];
$unread_count = getUnreadCount($conn, $uid);
$profile_pic = $conn->query("SELECT profile_pic FROM users WHERE id = $uid")->fetch_assoc()['profile_pic'];
$page_title = 'Profile';
include '../includes/page_top.php'; ?>
<div style="text-align:center;max-width:520px"><i class="fas fa-user-circle" style="font-size:5rem;color:#005c4b"></i><h2><?= htmlspecialchars($user_name) ?></h2><p><?= accountNumber($uid) ?></p></div>
<?php foreach ([['profile.php','fa-id-card','My Details'],['qr.php','fa-qrcode','My QR'],['wallet.php','fa-wallet','Wallet'],['bills.php','fa-bolt','Bills'],['topup.php','fa-mobile-alt','Top-up'],['loans.php','fa-hand-holding-heart','Loans'],['notifications.php','fa-bell','Notifications'],['?lang=en','fa-globe','English'],['?lang=ar','fa-globe','العربية'],['../forgot_password.php','fa-shield-alt','Change Password'],['../logout.php','fa-sign-out-alt','Logout']] as [$u,$i,$l]): ?>
<a class="row" href="<?= $u ?>"><i class="fas <?= $i ?>"></i><span><?= t($l) ?></span>›</a>
<?php endforeach; ?>
<a class="row" href="#" onclick="localStorage.dark=localStorage.dark?'':'1';document.documentElement.classList.toggle('dark');return false"><i class="fas fa-moon"></i><span>Dark Mode</span>›</a>
<p>To become an agent, ask the admin.</p>
</main></div></body></html>
