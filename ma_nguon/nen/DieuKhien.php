<?php

// Lớp cha của 3 bộ điều khiển (khách / quản trị / nhân viên).
// Lo các việc chung: chọn trang theo ?trang=..., chống giả mạo form (CSRF), đọc GET/POST an toàn, hiển thị giao diện.
abstract class DieuKhien
{
    protected Phien $phien;
    protected MauHtml $mau;

    // Mỗi khu vực khai báo lại 4 thông tin này
    protected string $khu = '';                 // tên thư mục giao diện: khach | quantri | nhanvien
    protected string $khoa_csrf = '';           // tên khóa trong phiên để lưu mã bảo vệ form
    protected array $cac_trang = [];            // các trang được phép gọi bằng ?trang=...  (tên trang = tên hàm viết kiểu snake_case)
    protected string $trang_mac_dinh = 'trang_chu';

    public function __construct()
    {
        $this->phien = new Phien();
        $this->mau = new MauHtml(dirname(__DIR__) . '/giaodien');
    }

    // ===== Chọn trang =====

    // Cổng vào (index.php) gọi hàm này: đọc ?trang=ten_trang rồi chạy hàm tương ứng (vd: chi_tiet_phim -> chiTietPhim)
    public function chay(): void
    {
        $trang = $this->get('trang') ?: $this->trang_mac_dinh;
        if (!in_array($trang, $this->cac_trang, true)) {      // chỉ chạy các trang đã khai báo, không chạy tên hàm tùy ý
            http_response_code(404);
            exit('Không tìm thấy trang.');
        }
        $this->truocKhiChay($trang);                           // chốt chặn đăng nhập của từng khu vực
        if ($this->laPost()) {
            $this->kiemTraCsrf();                              // mọi form POST đều phải có mã bảo vệ hợp lệ
        }
        $ten_ham = lcfirst(str_replace('_', '', ucwords($trang, '_')));
        $this->$ten_ham();
    }

    // Chạy trước mọi trang. Lớp con ghi đè để bắt buộc đăng nhập (mặc định không làm gì)
    protected function truocKhiChay(string $trang): void
    {
    }

    // ===== Đọc dữ liệu gửi lên =====
    // Luôn ép về đúng kiểu (chuỗi / số / mảng số) để dữ liệu lạ không làm hỏng chương trình

    protected function laPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function get(string $khoa): string
    {
        return isset($_GET[$khoa]) && is_scalar($_GET[$khoa]) ? trim((string)$_GET[$khoa]) : '';
    }

    protected function getSo(string $khoa): int
    {
        return (int)$this->get($khoa);
    }

    protected function post(string $khoa): string
    {
        return isset($_POST[$khoa]) && is_scalar($_POST[$khoa]) ? trim((string)$_POST[$khoa]) : '';
    }

    // Giá trị gửi lên nhưng KHÔNG cắt khoảng trắng (dùng cho mật khẩu)
    protected function postNguyen(string $khoa): string
    {
        return isset($_POST[$khoa]) && is_scalar($_POST[$khoa]) ? (string)$_POST[$khoa] : '';
    }

    protected function postSo(string $khoa): int
    {
        return (int)$this->post($khoa);
    }

    // Mảng các số nguyên dương (ví dụ danh sách ghế đã tick)
    protected function postMang(string $khoa): array
    {
        $mang = isset($_POST[$khoa]) && is_array($_POST[$khoa]) ? $_POST[$khoa] : [];
        return array_values(array_unique(array_filter(array_map('intval', $mang), fn($so) => $so > 0)));
    }

    protected function coPost(string $khoa): bool
    {
        return isset($_POST[$khoa]);
    }

    protected function tepTai(string $khoa): ?array
    {
        return isset($_FILES[$khoa]) && is_array($_FILES[$khoa]) ? $_FILES[$khoa] : null;
    }

    // ===== Chống giả mạo form (CSRF) =====

    protected function maCsrf(): string
    {
        if (!$this->phien->co($this->khoa_csrf)) {
            $this->phien->dat($this->khoa_csrf, bin2hex(random_bytes(16)));
        }
        return $this->phien->lay($this->khoa_csrf);
    }

    private function kiemTraCsrf(): void
    {
        if (!hash_equals($this->maCsrf(), $this->post('csrf'))) {
            http_response_code(403);
            exit('Yêu cầu không hợp lệ (sai mã bảo vệ). Hãy quay lại, tải lại trang rồi thử lại.');
        }
    }

    // ===== Chống dò mật khẩu: sai 5 lần thì khóa đăng nhập 5 phút (tính theo phiên làm việc) =====

    protected function biKhoaDangNhap(): bool
    {
        $sai = $this->phien->lay('dang_nhap_sai');
        return $sai && $sai['so_lan'] >= 5 && time() - $sai['luc'] < 300;
    }

    protected function ghiNhanDangNhapSai(): void
    {
        $sai = $this->phien->lay('dang_nhap_sai');
        if (!$sai || time() - $sai['luc'] >= 300) {
            $sai = ['so_lan' => 0, 'luc' => time()];
        }
        $sai['so_lan']++;
        $sai['luc'] = time();
        $this->phien->dat('dang_nhap_sai', $sai);
    }

    protected function xoaDangNhapSai(): void
    {
        $this->phien->xoa('dang_nhap_sai');
    }

    // ===== Hiển thị =====

    // Dữ liệu mọi trang đều có. Lớp con thêm bớt bằng cách ghi đè hàm này
    protected function duLieuChung(): array
    {
        return ['csrf' => $this->maCsrf(), 'flash' => $this->phien->layThongBao()];
    }

    // Hiển thị giaodien/{khu}/{trang}.html nằm trong khung chung giaodien/{khu}/bo_cuc.html
    protected function hienThi(string $trang, array $du_lieu = []): void
    {
        $du_lieu += $this->duLieuChung();
        $noi_dung_trang = $this->mau->dung($this->khu . '/' . $trang, $du_lieu);
        echo $this->mau->dung($this->khu . '/bo_cuc', $du_lieu + ['noi_dung_trang' => $noi_dung_trang]);
    }

    // Hiển thị trang đứng một mình, không có khung chung (ví dụ trang đăng nhập quản trị)
    protected function hienThiRieng(string $trang, array $du_lieu = []): void
    {
        echo $this->mau->dung($this->khu . '/' . $trang, $du_lieu + $this->duLieuChung());
    }

    // Đường dẫn tới một trang trong khu vực hiện tại: index.php?trang=...&...
    protected function lienKet(string $trang, array $tham_so = []): string
    {
        return 'index.php?' . http_build_query(['trang' => $trang] + $tham_so);
    }

    protected function chuyenDen(string $trang, array $tham_so = []): void
    {
        header('Location: ' . $this->lienKet($trang, $tham_so));
        exit;
    }

    // Chuyển trang và để lại một thông báo ($loai: 'ok' hoặc 'loi') hiện ở trang kế tiếp
    protected function baoRoiChuyen(string $loai, string $chu, string $trang, array $tham_so = []): void
    {
        $this->phien->datThongBao($loai, $chu);
        $this->chuyenDen($trang, $tham_so);
    }

    // Tính phân trang. Trả về: bat_dau, moi_trang (để truyền cho câu SQL) và hien_thi (để đưa vào giao diện)
    protected function phanTrang(int $tong, int $moi_trang = 10): array
    {
        $so_trang = max(1, (int)ceil($tong / $moi_trang));
        $hien_tai = min(max(1, $this->getSo('so_trang')), $so_trang);
        $cac_trang = [];
        if ($so_trang > 1) {
            for ($i = 1; $i <= $so_trang; $i++) {
                $cac_trang[] = ['so' => $i, 'lop' => $i === $hien_tai ? 'chon' : '',
                                'link' => '?' . http_build_query(array_merge($_GET, ['so_trang' => $i]))];
            }
        }
        return ['bat_dau' => ($hien_tai - 1) * $moi_trang, 'moi_trang' => $moi_trang,
                'hien_thi' => $cac_trang ? ['cac_trang' => $cac_trang] : []];
    }

    // Dừng xử lý và in một câu báo lỗi
    protected function dungLai(string $chu, int $ma_http = 404): void
    {
        http_response_code($ma_http);
        exit($chu);
    }

    // Gom ghế theo hàng để vẽ sơ đồ ghế. Mỗi ghế có sẵn các thuộc tính để file .html chỉ việc in ra
    protected function soDoGhe(array $cac_ghe, array $ghe_dang_chon): array
    {
        $theo_hang = [];
        foreach ($cac_ghe as $g) {
            $ten_loai = $g['ten_loai'];
            $theo_hang[$g['hang_ghe']]['ten_hang'] = $g['hang_ghe'];
            $theo_hang[$g['hang_ghe']]['ghe'][] = [
                'ma_ghe'  => $g['ma_ghe'],
                'ten_ghe' => $g['hang_ghe'] . $g['so_ghe'],
                'lop'     => trim(($ten_loai === 'VIP' ? 'vip' : ($ten_loai === 'Đôi' ? 'doi' : '')) . ($g['da_ban'] ? ' ban' : '')),
                'tieu_de' => $ten_loai . ' - ' . MauHtml::tien($g['gia_ve']),
                'gia_ve'  => (int)$g['gia_ve'],
                'khoa'    => $g['da_ban'] ? 'disabled' : '',
                'chon'    => in_array((int)$g['ma_ghe'], $ghe_dang_chon, true) ? 'checked' : '',
                'nhan'    => $g['da_ban'] ? '✕' : $g['hang_ghe'] . $g['so_ghe'],
            ];
        }
        return array_values($theo_hang);
    }

    // Biến danh sách dòng dữ liệu thành các lựa chọn cho <select> / checkbox, đánh dấu mục đang chọn
    // $dang_chon có thể là 1 giá trị hoặc 1 mảng giá trị; $thuoc_tinh là 'selected' (select) hoặc 'checked' (checkbox)
    protected function danhSachChon(array $ds, string $cot_ma, string $cot_ten, mixed $dang_chon, string $thuoc_tinh = 'selected'): array
    {
        $da_chon = array_map('strval', (array)$dang_chon);
        return array_map(fn($dong) => [
            'ma'   => $dong[$cot_ma],
            'ten'  => $dong[$cot_ten],
            'chon' => in_array((string)$dong[$cot_ma], $da_chon, true) ? $thuoc_tinh : '',
        ], $ds);
    }

    // ===== Kiểm tra dữ liệu nhập =====

    protected function laEmail(string $email): bool
    {
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    protected function laSoDienThoai(string $sdt): bool       // 9 đến 11 chữ số
    {
        return (bool)preg_match('/^[0-9]{9,11}$/', $sdt);
    }

    protected function laNgay(string $ngay): bool            // dạng Y-m-d và là ngày có thật
    {
        $d = DateTime::createFromFormat('Y-m-d', $ngay);
        return $d && $d->format('Y-m-d') === $ngay;
    }

    // ===== Tải ảnh lên =====

    // Lưu ảnh tải lên vào $thu_muc (vd "images/avatar/"), trả về đường dẫn để ghi vào CSDL. Lỗi thì ném Exception có câu báo lỗi.
    // Kiểm tra bằng nội dung thật của file (không tin tên file), đặt tên ngẫu nhiên và cấm chạy PHP trong thư mục ảnh.
    protected function luuAnhTaiLen(?array $tep, string $thu_muc, string $tien_to, int $toi_da_mb): string
    {
        if (!$tep || $tep['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($tep['tmp_name'])) {
            throw new Exception('Tải ảnh lên bị lỗi, vui lòng thử lại');
        }
        if ($tep['size'] > $toi_da_mb * 1024 * 1024) {
            throw new Exception("Ảnh tối đa {$toi_da_mb}MB");
        }
        $thong_tin = @getimagesize($tep['tmp_name']);
        $duoi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$thong_tin['mime'] ?? ''] ?? null;
        if (!$duoi) {
            throw new Exception('Chỉ nhận ảnh JPG, PNG, WEBP hoặc GIF');
        }

        $thu_muc_that = dirname(__DIR__, 2) . '/' . $thu_muc;
        if (!is_dir($thu_muc_that)) {
            mkdir($thu_muc_that, 0755, true);
        }
        if (!is_file($thu_muc_that . '.htaccess')) {
            file_put_contents($thu_muc_that . '.htaccess', "# Thư mục ảnh: không cho chạy mã PHP\n<FilesMatch \"\\.(php|phtml|phar)\$\">\n    Require all denied\n</FilesMatch>\n");
        }
        $ten_tep = $tien_to . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $duoi;
        if (!move_uploaded_file($tep['tmp_name'], $thu_muc_that . $ten_tep)) {
            throw new Exception('Không lưu được ảnh, vui lòng thử lại');
        }
        return $thu_muc . $ten_tep;
    }

    // Xóa ảnh cũ (chỉ xóa nếu nó nằm đúng trong $thu_muc)
    protected function xoaAnhCu(?string $duong_dan, string $thu_muc): void
    {
        if ($duong_dan && strpos($duong_dan, $thu_muc) === 0 && strpos($duong_dan, '..') === false) {
            @unlink(dirname(__DIR__, 2) . '/' . $duong_dan);
        }
    }
}
