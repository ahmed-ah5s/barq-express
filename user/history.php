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
$page_title = 'History';
$rows = q($conn, "SELECT * FROM (
 SELECT CONCAT('W', id) ref, type, from_id, to_id, amount, status, note, created_at FROM wallet_tx WHERE from_id = ? OR to_id = ?
 UNION ALL SELECT CONCAT('T', id), 'transfer', sender_id, receiver_id, amount, 'done', NULL, created_at FROM transfers WHERE sender_id = ? OR receiver_id = ?
) x ORDER BY created_at DESC LIMIT 200", 'iiii', $uid, $uid, $uid, $uid)->get_result()->fetch_all(MYSQLI_ASSOC);
include '../includes/page_top.php';
$one = $_GET['ref'] ?? '';
foreach ($rows as $r):
    if ($one && $r['ref'] !== $one) continue; ?>
<div class="card">
<p><strong><?= t($r['type']) ?></strong> · PKR <?= number_format($r['amount'], 2) ?> · <?= t($r['status']) ?></p>
<p><?= t('Date') ?>: <?= $r['created_at'] ?></p>
<?php if ($one): ?>
<p><?= t('Reference') ?>: <?= htmlspecialchars($r['ref']) ?></p>
<?php if ($r['from_id']): ?><p><?= t('From') ?>: <?= accountNumber($r['from_id']) ?></p><?php endif; ?>
<p><?= t('To') ?>: <?= $r['to_id'] ? accountNumber($r['to_id']) : htmlspecialchars($r['note']) ?></p>
<button class="btn btn-outline" onclick="window.print()">PDF</button>
<?php else: ?><a href="receipt.php?ref=<?= $r['ref'] ?>"><?= t('Receipt') ?></a><?php endif; ?>
</div>
<?php endforeach; ?>
</main></div></body></html>
