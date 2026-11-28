<?php
// Cổng vào trang nhân viên bán vé. Địa chỉ dạng: nhanvien/index.php?trang=ban_ve
require __DIR__ . '/../ma_nguon/khoidong.php';
(new DieuKhienNhanVien())->chay();
