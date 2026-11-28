<?php
// Cổng vào phía khách. Địa chỉ dạng: index.php?trang=chi_tiet_phim&id=3
require __DIR__ . '/ma_nguon/khoidong.php';
(new DieuKhienKhach())->chay();
