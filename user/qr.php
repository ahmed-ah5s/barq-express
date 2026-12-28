<?php
require('../includes/db_connect.php');
require('../includes/auth_session.php');
requireLogin();
requireVerification($conn);
$uid = (int)$_SESSION['user_id'];
$user_name = $_SESSION['name'];
$unread_count = getUnreadCount($conn, $uid);
$profile_pic = $conn->query("SELECT profile_pic FROM users WHERE id = $uid")->fetch_assoc()['profile_pic'];
$page_title = 'My QR';
include '../includes/page_top.php'; ?>
<div class="card" style="text-align:center">
  <h2><span>My QR</span></h2>
  <div id="qr" style="display:inline-block;background:#fff;padding:16px"></div>
  <p><strong><?= accountNumber($uid) ?></strong></p>
  <p><?= htmlspecialchars($user_name) ?></p>
</div>
</main></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>new QRCode(document.getElementById('qr'), {text: '<?= accountNumber($uid) ?>', width: 240, height: 240});</script>
</body></html>
