<?php

spl_autoload_register(function (string $ten_lop): void {
    foreach (['nen', 'dulieu', 'dieukhien'] as $thu_muc) {
        $tep = __DIR__ . '/' . $thu_muc . '/' . $ten_lop . '.php';
        if (is_file($tep)) {
            require_once $tep;
            return;
        }
    }
});

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

set_exception_handler(function (Throwable $loi): void {
    error_log((string)$loi);
    http_response_code(500);
    echo 'Hệ thống đang gặp lỗi, vui lòng thử lại sau.';
});
