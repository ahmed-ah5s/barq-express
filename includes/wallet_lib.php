<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
function q($conn, $sql, $types = '', ...$args) {
    $s = $conn->prepare($sql);
    if ($types) $s->bind_param($types, ...$args);
    $s->execute();
    return $s;
}
// Call inside a transaction. NULL means money enters or leaves the system.
function moveMoney($conn, $from, $to, $amount) {
    if ($from && q($conn, "UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ? AND role = 'user'", 'sis', $amount, $from, $amount)->affected_rows !== 1)
        throw new Exception('Not enough balance');
    if ($to) q($conn, "UPDATE users SET balance = balance + ? WHERE id = ?", 'si', $amount, $to);
}
function validAmount($a) { return preg_match('/^\d{1,9}(\.\d{1,2})?$/', $a) && $a > 0; }
