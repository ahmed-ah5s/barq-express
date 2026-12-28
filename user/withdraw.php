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
$page_title = 'Withdraw';
$msg = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = function ($k, $max = 100) { return (preg_match('/^.{0,' . $max . '}/us', trim((string)($_POST[$k] ?? '')), $m) ? $m[0] : ''); };
    if (($_POST['do'] ?? '') === 'add') {
        if ($p('provider') && $p('title') && preg_match('/^[0-9+\- ]{6,30}$/', $p('number'))) {
            q($conn, "INSERT INTO payout_accounts (user_id, nickname, provider, title, number, iban) VALUES (?, ?, ?, ?, ?, ?)", 'isssss', $uid, $p('nickname', 50), $p('provider', 50), $p('title'), $p('number', 30), $p('iban', 34));
            $_SESSION['flash'] = 'Account saved. Now choose Bank Transfer.';
        } else $_SESSION['flash'] = 'Check the bank, name and number.';
    } else {
        $has = q($conn, "SELECT id FROM users WHERE is_agent = 1 AND role = 'user' AND id <> ?", 'i', $uid)->get_result()->num_rows;
        $amount = $p('amount', 15); $agent = (int)($_POST['agent'] ?? 0); $method = 'Cash'; $payout = null;
        $ok = q($conn, "SELECT id FROM users WHERE id = ? AND is_agent = 1 AND role = 'user'", 'i', $agent)->get_result()->num_rows;
        if (($_POST['method'] ?? '') === 'Bank') {
            $method = 'Bank';
            $a = q($conn, "SELECT * FROM payout_accounts WHERE id = ? AND user_id = ?", 'ii', (int)($_POST['account'] ?? 0), $uid)->get_result()->fetch_assoc();
            if ($a) $payout = "{$a['provider']}, {$a['title']}, {$a['number']} {$a['iban']}";
        }
        if ($me['role'] !== 'user' || ($has && (!$ok || $agent === $uid)) || !validAmount($amount) || ($method === 'Bank' && !$payout)) $_SESSION['flash'] = 'Check your details';
        elseif ($amount > $me['balance']) $_SESSION['flash'] = 'Not enough balance';
        else {
            q($conn, "INSERT INTO wallet_tx (type, from_id, to_id, amount, status, method, payout, agent_note) VALUES ('withdraw', ?, ?, ?, 'pending', ?, ?, ?)", 'iissss', $uid, $ok ? $agent : null, $amount, $method, $payout, $p('note'));
            header("Location: receipt.php?ref=W{$conn->insert_id}"); exit;
            $_SESSION['flash'] = 'تم استلام طلبك. سيتم تنفيذه خلال ساعة إلى ساعتين بعد موافقة الإدارة. لم يُخصم المبلغ بعد.';
        }
    }
    header('Location: withdraw.php'); exit;
}
$agents = q($conn, "SELECT id, name FROM users WHERE is_agent = 1 AND role = 'user' AND id <> ?", 'i', $uid)->get_result()->fetch_all(MYSQLI_ASSOC);
$accounts = q($conn, "SELECT * FROM payout_accounts WHERE user_id = ?", 'i', $uid)->get_result()->fetch_all(MYSQLI_ASSOC);
include '../includes/page_top.php'; ?>
<style>.wd{max-width:520px}.wd .card{padding:16px}.pick{display:block;border:2px solid #ddd;border-radius:16px;padding:14px;margin:8px 0;cursor:pointer}.pick:has(:checked){border-color:#ff5252;background:#fff0f0;color:#111}.big{font-size:2.5rem!important;text-align:center;font-weight:800;width:100%}.red{background:#ff5252!important}</style>
<div class="wd">
<h2>Withdraw Money</h2>
<div class="row"><span>Account Number</span><b><?= accountNumber($uid) ?></b></div>
<p>Balance: PKR <?= number_format($me['balance'], 2) ?></p>
<?php if ($msg): ?><p><strong><?= htmlspecialchars($msg) ?></strong></p><?php endif; ?>
<form method="POST" id="wf" onsubmit="return confirm('Confirm withdrawal of PKR ' + this.amount.value + ' by ' + (this.method.value === 'Bank' ? 'Bank Transfer' : 'Cash') + '?')">
<p>Enter Amount (PKR)</p><input class="big" type="number" inputmode="decimal" name="amount" min="1" step="0.01" required>
<h3>Select an Agent (<?= count($agents) ?> available)</h3>
<?php if (!$agents): ?><p>No agent yet. The Barq Express admin will handle your request.</p><?php endif; ?>
<?php foreach ($agents as $i => $a): ?><label class="pick"><input type="radio" name="agent" value="<?= $a['id'] ?>" required <?= $i ? '' : 'checked' ?>> <b><?= htmlspecialchars($a['name']) ?></b><br><small>Verified agent · Free</small></label><?php endforeach; ?>
<h3>How do you want to receive the money?</h3>
<label class="pick"><input type="radio" name="method" value="Cash" checked> Cash</label>
<label class="pick"><input type="radio" name="method" value="Bank"> Bank Transfer</label>
<select name="account" style="width:100%"><option value="">Select your bank account</option>
<?php foreach ($accounts as $a): ?><option value="<?= $a['id'] ?>"><?= htmlspecialchars(($a['nickname'] ?: $a['title']) . ' (' . $a['number'] . ')') ?></option><?php endforeach; ?></select>
<div class="input-group"><input name="note" maxlength="100" placeholder="Optional note for agent"></div>
<div class="card"><h3>Withdrawal Summary</h3><p>Amount: PKR <span class="sum">0.00</span></p><p>Agent fee: PKR 0.00</p><p>Platform fee: Free</p><p><b>Total deducted: PKR <span class="sum">0.00</span></b></p></div>
<button class="btn btn-primary btn-block red">Confirm Withdrawal</button>
</form>
<details class="card"><summary>+ Add New Bank / Wallet Account</summary><form method="POST"><input type="hidden" name="do" value="add">
<?php foreach (['nickname' => 'Account nickname', 'provider' => 'Bank / Wallet provider', 'title' => 'Account title (full name)', 'number' => 'Account / mobile number', 'iban' => 'IBAN (optional)'] as $n => $l): ?>
<div class="input-group"><input name="<?= $n ?>" placeholder="<?= $l ?>" <?= in_array($n, ['nickname', 'iban']) ? '' : 'required' ?>></div>
<?php endforeach; ?><button class="btn btn-primary">Save Account</button></form></details>
</div></main></div>
<script>document.querySelector('#wf [name=amount]').oninput = function () { document.querySelectorAll('.sum').forEach(e => e.textContent = (+this.value || 0).toFixed(2)); };</script>
</body></html>
