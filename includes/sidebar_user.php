<?php
$current_page = basename($_SERVER['PHP_SELF']);
$menu = [
 'Main' => [['dashboard','fa-home','Home'],['transfer','fa-paper-plane','Send Money'],['qr','fa-qrcode','My QR'],['wallet','fa-wallet','Wallet'],['history','fa-receipt','History']],
 'Loans' => [['loans','fa-hand-holding-heart','Loans'],['loan_history','fa-history','Loan History']],
 'Account' => [['notifications','fa-bell','Notifications'],['menu','fa-user','Profile']],
];
?>
<aside class="sidebar">
  <div style="text-align:center;padding:0 24px 16px;color:white;font-size:1.35rem;font-weight:800;">Barq Express</div>
  <ul>
  <?php foreach ($menu as $group => $items): ?>
    <li style="padding:12px 24px 4px;color:rgba(255,255,255,.5);font-size:.75rem;"><span><?= $group ?></span></li>
    <?php foreach ($items as [$page, $icon, $label]): ?>
    <li><a href="<?= $page ?>.php" class="<?= $current_page === "$page.php" ? 'active' : '' ?>"><i class="fas <?= $icon ?>"></i> <span><?= $label ?></span><?php if ($page === 'notifications' && !empty($unread_count)): ?> <b><?= (int)$unread_count ?></b><?php endif; ?></a></li>
    <?php endforeach; ?>
  <?php endforeach; ?>
    <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
  </ul>
</aside>
<style>
.quickbar{display:none}
.tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;margin:16px 0}
.tiles a{background:#fff;color:#1e293b;border-radius:14px;padding:18px;text-align:center;text-decoration:none;box-shadow:0 4px 10px rgba(0,0,0,.08)}
.tiles i{display:block;font-size:1.8rem;margin-bottom:8px;color:#4f46e5}
@media(max-width:900px){
 .sidebar{display:none!important} .dashboard-container{display:block!important}
 .main-content{margin:0!important;padding:14px!important;width:100%!important;box-sizing:border-box;overflow-x:auto}
 input,select,button{font-size:16px!important;min-height:44px} .account,.card,.row,.grid4{max-width:100%!important;box-sizing:border-box}

 .quickbar{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:999;background:#fff;border-top:1px solid #ddd;justify-content:space-around;padding:8px 0}
 .quickbar a{text-align:center;font-size:.75rem;color:#1e293b;text-decoration:none} .quickbar i{display:block;font-size:1.3rem}
 body{padding-bottom:70px}
}
</style>
<nav class="quickbar">
<?php foreach ([['dashboard','fa-home','Home'],['transfer','fa-paper-plane','Send Money'],['loans','fa-hand-holding-heart','Loans'],['history','fa-receipt','History'],['menu','fa-user','Profile']] as [$page, $icon, $label]): ?><a href="<?= $page ?>.php"><i class="fas <?= $icon ?>"></i><span><?= $label ?></span></a><?php endforeach; ?>
</nav>
