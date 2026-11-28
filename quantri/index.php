<?php
// Cổng vào trang quản trị. Địa chỉ dạng: quantri/index.php?trang=phim
require __DIR__ . '/../ma_nguon/khoidong.php';
(new DieuKhienQuanTri())->chay();
