<?php
if (isset($_GET['lang'])) $_SESSION['lang'] = $_GET['lang'] === 'ar' ? 'ar' : 'en';
function t($s) {
    static $ar = ['Wallet'=>'المحفظة','History'=>'السجل','Balance'=>'الرصيد','Account number'=>'رقم الحساب',
    'Deposit'=>'إيداع','Withdraw'=>'سحب','Agent'=>'الوكيل','Amount'=>'المبلغ','Send request'=>'إرسال الطلب',
    'Bill payment'=>'دفع فاتورة','Mobile top-up'=>'شحن رصيد','Bill or phone number'=>'رقم الفاتورة أو الهاتف','Pay'=>'ادفع',
    'Requests to approve'=>'طلبات بانتظار الموافقة','Approve'=>'موافقة','Reject'=>'رفض','Receipt'=>'إيصال','Type'=>'النوع',
    'Status'=>'الحالة','Date'=>'التاريخ','From'=>'من','To'=>'إلى','Reference'=>'المرجع','done'=>'تم','pending'=>'قيد الانتظار',
    'rejected'=>'مرفوض','deposit'=>'إيداع','withdraw'=>'سحب','bill'=>'فاتورة','topup'=>'شحن','credit'=>'رصيد وكيل','transfer'=>'تحويل',
    'Success'=>'تمت العملية','Not enough balance'=>'الرصيد غير كاف','Check your details'=>'تحقق من البيانات',
    'Dashboard'=>'الرئيسية','Home'=>'الرئيسية','My QR'=>'رمزي QR','Scan QR'=>'مسح QR','Main'=>'القائمة','Loans'=>'القروض','Account'=>'الحساب','My Profile'=>'ملفي الشخصي','Deposit and Withdraw'=>'إيداع وسحب','Send Money'=>'إرسال المال','Loan History'=>'سجل القروض','Profile'=>'الملف الشخصي',
    'Notifications'=>'الإشعارات','Logout'=>'تسجيل الخروج','Loan Status'=>'حالة القرض','Apply for Loan'=>'طلب قرض',
    'Repayments'=>'السداد','Calculator'=>'الحاسبة'];
    return ($_SESSION['lang'] ?? 'en') === 'ar' ? ($ar[$s] ?? $s) : $s;
}
function translatePage($html) {
    if (($_SESSION['lang'] ?? 'en') !== 'ar') return $html;
    $html = preg_replace('/<html lang="en"/', '<html lang="ar" dir="rtl"', $html);
    return preg_replace_callback('#<span>([^<]+)</span>#', function ($m) { return '<span>' . t(trim($m[1])) . '</span>'; }, $html);
}
