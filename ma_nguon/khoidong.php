<?php
// Khởi động chung. Mọi cổng vào (index.php) đều gọi file này đầu tiên.

// Tự nạp lớp: khi gặp "new Phim" thì tự tìm file Phim.php trong các thư mục dưới đây
spl_autoload_register(function (string $ten_lop): void {
    foreach (['nen', 'dulieu', 'dieukhien'] as $thu_muc) {
        $tep = __DIR__ . '/' . $thu_muc . '/' . $ten_lop . '.php';
        if (is_file($tep)) {
            require_once $tep;
            return;
        }
    }
});

// Các tiêu đề bảo mật gửi kèm mọi trang
header('X-Frame-Options: SAMEORIGIN');      // không cho website khác nhúng trang này vào khung
header('X-Content-Type-Options: nosniff');  // trình duyệt không tự đoán kiểu file
header('Referrer-Policy: same-origin');

// Lỗi không lường trước: ghi vào nhật ký của PHP, chỉ báo chung chung cho người dùng (không lộ chi tiết SQL / đường dẫn).
// Khi đang làm bài và muốn xem lỗi chi tiết thì tạm đặt dòng "set_exception_handler" này thành chú thích.
set_exception_handler(function (Throwable $loi): void {
    error_log((string)$loi);
    http_response_code(500);
    echo 'Hệ thống đang gặp lỗi, vui lòng thử lại sau.';
});
