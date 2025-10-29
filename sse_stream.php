<?php
require 'db_connect.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

// منع انتهاء المهلة والسماح بالعمل الطويل
ignore_user_abort(true);
set_time_limit(0);
@ini_set('output_buffering', 'off');
@ini_set('zlib.output_compression', 0);

// تفعيل الـ flush
ob_implicit_flush(true);
@ob_end_flush();

while (true) {
    // فحص ما إذا كان العميل لا يزال متصلًا
    if (connection_aborted()) break;

    try {
        $stmt = $pdo->query("SELECT ID, Name, Mobile FROM contacts ORDER BY ID ASC");
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "data: " . json_encode($contacts) . "\n\n";
    } catch (Exception $e) {
        echo "data: " . json_encode(['error' => $e->getMessage()]) . "\n\n";
    }

    // إرسال البيانات
    if (ob_get_level()) ob_flush();
    flush();

    sleep(2); // كل 2 ثانية
}
?>