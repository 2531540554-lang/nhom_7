<?php

// Toàn bộ các trang dành cho khách xem phim (index.php ở thư mục gốc).
// Mỗi hàm public là một trang: ?trang=chi_tiet_phim chạy hàm chiTietPhim(), và dùng file giaodien/khach/chi_tiet_phim.html
class DieuKhienKhach extends DieuKhien
{
    protected string $khu = 'khach';
    protected string $khoa_csrf = 'csrf_khach';
    protected array $cac_trang = ['trang_chu', 'danh_muc', 'phim_theo_loai', 'chi_tiet_phim', 'chon_suat', 'chon_ghe',
                                  'gio_hang', 'dat_ve', 've_cua_toi', 'dang_nhap', 'dang_ky', 'dang_xuat', 'thong_tin'];

    private const KHU_VUC = ['TP.HCM', 'Hà Nội', 'Đà Nẵng'];
    private const TRANG_QUAY_LAI = ['trang_chu', 'gio_hang', 'dat_ve', 'thong_tin', 've_cua_toi'];   // chỉ cho quay lại các trang này sau khi đăng nhập

    private GioVe $gio_ve;

    public function __construct()
    {
        parent::__construct();
        $this->gio_ve = new GioVe($this->phien);
    }

    protected function duLieuChung(): array
    {
        $khach = $this->phien->lay('khach');
        return parent::duLieuChung() + [
            'da_dang_nhap'    => $khach !== null,
            'ten_khach'       => $khach['ho_ten'] ?? '',
            'so_ve_trong_gio' => $this->gio_ve->tongSoVe(),
        ];
    }

    // Trang cần đăng nhập: chưa đăng nhập thì chuyển sang trang đăng nhập, xong quay lại trang cũ
    private function yeuCauDangNhap(string $trang_hien_tai): int
    {
        $khach = $this->phien->lay('khach');
        if (!$khach) {
            $this->chuyenDen('dang_nhap', ['quay_lai' => $trang_hien_tai]);
        }
        return (int)$khach['id'];
    }

    // ===== Xem phim =====

    public function trangChu(): void
    {
        $phim = new Phim();
        $this->hienThi('trang_chu', [
            'tieu_de'    => 'Trang chủ',
            'dang_chieu' => $phim->layTheoTrangThai('DANG_CHIEU'),
            'sap_chieu'  => $phim->layTheoTrangThai('SAP_CHIEU'),
        ]);
    }

    public function danhMuc(): void
    {
        $this->hienThi('danh_muc', [
            'tieu_de'      => 'Danh mục',
            'cac_the_loai' => (new TheLoai())->layKemSoPhim(),
        ]);
    }

    // Tìm phim theo thể loại / từ khóa, tách tab "Đang chiếu" và "Sắp chiếu"
    public function phimTheoLoai(): void
    {
        $trang_thai = $this->get('trang_thai') === 'SAP_CHIEU' ? 'SAP_CHIEU' : 'DANG_CHIEU';
        $ma_the_loai = $this->getSo('the_loai');          // 0 = tất cả thể loại
        $tu_khoa = $this->get('keyword');
        $cac_the_loai = (new TheLoai())->layTatCa();

        $cac_tab = [
            ['ten' => 'Đang chiếu', 'link' => $this->lienKetLoc('DANG_CHIEU', $ma_the_loai, $tu_khoa), 'lop' => $trang_thai === 'DANG_CHIEU' ? 'chon' : ''],
            ['ten' => 'Sắp chiếu',  'link' => $this->lienKetLoc('SAP_CHIEU', $ma_the_loai, $tu_khoa),  'lop' => $trang_thai === 'SAP_CHIEU' ? 'chon' : ''],
        ];
        $cac_chip = [['ten' => 'Tất cả', 'link' => $this->lienKetLoc($trang_thai, 0, $tu_khoa), 'lop' => $ma_the_loai === 0 ? 'chon' : '']];
        foreach ($cac_the_loai as $tl) {
            $cac_chip[] = ['ten' => $tl['ten_the_loai'], 'link' => $this->lienKetLoc($trang_thai, (int)$tl['ma_the_loai'], $tu_khoa),
                           'lop' => $ma_the_loai === (int)$tl['ma_the_loai'] ? 'chon' : ''];
        }

        $cac_phim = (new Phim())->timKiem($trang_thai, $ma_the_loai, $tu_khoa);
        $this->hienThi('phim_theo_loai', [
            'tieu_de'  => 'Phim theo thể loại',
            'tu_khoa'  => $tu_khoa,
            'cac_tab'  => $cac_tab,
            'cac_chip' => $cac_chip,
            'so_phim'  => count($cac_phim),
            'cac_phim' => $cac_phim,
        ]);
    }

    private function lienKetLoc(string $trang_thai, int $ma_the_loai, string $tu_khoa): string
    {
        return $this->lienKet('phim_theo_loai', ['trang_thai' => $trang_thai, 'the_loai' => $ma_the_loai, 'keyword' => $tu_khoa]);
    }

    public function chiTietPhim(): void
    {
        $ma_phim = $this->getSo('id');
        $model_phim = new Phim();
        $phim = $model_phim->timTheoId($ma_phim);
        if (!$phim) {
            $this->dungLai('Không tìm thấy phim');
        }
        foreach (['dao_dien', 'dien_vien', 'ngon_ngu', 'quoc_gia'] as $cot) {
            $phim[$cot] = $phim[$cot] ?: 'Đang cập nhật';
        }

        $cac_the_loai = $model_phim->layTenTheLoai($ma_phim);
        $diem = $model_phim->layDiemDanhGia($ma_phim);
        $cac_danh_gia = $model_phim->layDanhGia($ma_phim, 10);
        foreach ($cac_danh_gia as $i => $dg) {
            $cac_danh_gia[$i]['sao'] = str_repeat('⭐', max(0, min(5, (int)$dg['so_sao'])));
        }

        $this->hienThi('chi_tiet_phim', [
            'tieu_de'       => $phim['ten_phim'],
            'phim'          => $phim,
            'the_loai'      => $cac_the_loai ? implode(', ', $cac_the_loai) : 'Đang cập nhật',
            'danh_gia_chu'  => $diem['so_luot'] ? '⭐ ' . number_format($diem['diem_tb'], 1) . ' (' . $diem['so_luot'] . ' lượt)' : 'Chưa có đánh giá',
            'so_luot'       => $diem['so_luot'],
            'cac_danh_gia'  => $cac_danh_gia,
            'dang_chieu'    => $phim['trang_thai'] === 'DANG_CHIEU',
            'trailer_nhung' => Phim::linkNhungYoutube($phim['trailer']),
        ]);
    }

    // ===== Chọn suất, chọn ghế, giỏ vé =====

    public function chonSuat(): void
    {
        $phim = (new Phim())->timTheoId($this->getSo('phim'));
        if (!$phim) {
            $this->dungLai('Không tìm thấy phim');
        }
        $this->hienThi('chon_suat', [
            'tieu_de'  => 'Chọn suất chiếu',
            'phim'     => $phim,
            'cac_rap'  => (new SuatChieu())->layTheoRap((int)$phim['ma_phim']),
        ]);
    }

    public function chonGhe(): void
    {
        $ma_suat = $this->getSo('suat');
        $suat_chieu = new SuatChieu();
        $suat = $suat_chieu->layThongTin($ma_suat);
        if (!$suat) {
            $this->dungLai('Không tìm thấy suất chiếu');
        }
        $this->hienThi('chon_ghe', [
            'tieu_de'  => 'Chọn ghế',
            'ma_suat'  => $ma_suat,
            'suat'     => $suat,
            'cac_hang' => $this->soDoGhe($suat_chieu->laySoDoGhe($ma_suat), array_map('intval', $this->gio_ve->layGheCuaSuat($ma_suat))),
        ]);
    }

    public function gioHang(): void
    {
        if ($this->laPost()) {                      // thêm / xóa ghế đều gửi bằng POST (có mã bảo vệ)
            $hanh_dong = $this->post('hanh_dong');
            if ($hanh_dong === 'them') {
                $ma_suat = $this->postSo('suat');
                $ds_ghe = $this->postMang('ghe');
                if ($ma_suat && $ds_ghe) {
                    $this->gio_ve->them($ma_suat, $ds_ghe);
                }
            } elseif ($hanh_dong === 'xoa') {
                $this->gio_ve->xoaGhe($this->postSo('suat'), $this->postSo('ghe'));
            } elseif ($hanh_dong === 'xoa_het') {
                $this->gio_ve->xoaHet();
            }
            $this->chuyenDen('gio_hang');
        }

        $gio = $this->gio_ve->chiTiet();
        $this->hienThi('gio_hang', [
            'tieu_de' => 'Giỏ vé',
            'co_ve'   => (bool)$gio,
            'gio'     => $gio,
            'tong'    => GioVe::tongTien($gio),
        ]);
    }

    // ===== Đặt vé và thanh toán =====

    public function datVe(): void
    {
        $ma_khach = $this->yeuCauDangNhap('dat_ve');
        if ($this->gio_ve->laRong()) {
            $this->chuyenDen('gio_hang');
        }

        $voucher = new Voucher();
        $loi = '';
        $thong_bao = '';
        $hanh_dong = $this->post('hanh_dong');

        if ($hanh_dong === 'ap_voucher') {
            $ma_code = strtoupper($this->post('ma_code'));
            $ket_qua = $voucher->kiemTra($ma_code, GioVe::tongTien($this->gio_ve->chiTiet()));
            if ($ket_qua['hop_le']) {
                $this->gio_ve->datMaVoucher($ma_code);
                $thong_bao = "Đã áp dụng voucher $ma_code";
            } else {
                $this->gio_ve->boVoucher();
                $loi = $ket_qua['loi'];
            }
        } elseif ($hanh_dong === 'bo_voucher') {
            $this->gio_ve->boVoucher();
        } elseif ($hanh_dong === 'thanh_toan') {
            try {
                $ma_don = (new DonHang())->thanhToanOnline($ma_khach, $this->gio_ve->chiTiet(), $this->gio_ve->layMaVoucher());
                $this->gio_ve->hoanTat();
                $this->chuyenDen('ve_cua_toi', ['don' => $ma_don, 'ok' => 1]);
            } catch (Exception $e) {   // gồm cả lỗi CSDL, ví dụ ghế vừa bị người khác đặt
                $loi = 'Thanh toán chưa thành công: có ghế vừa được người khác đặt hoặc voucher không còn hiệu lực. Vui lòng kiểm tra lại giỏ vé.';
            }
        }

        $gio = $this->gio_ve->chiTiet();
        if (!$gio) {
            $this->chuyenDen('gio_hang');
        }
        $tong = GioVe::tongTien($gio);

        $ket_qua = $voucher->khongDung();
        if ($this->gio_ve->layMaVoucher() !== '') {
            $ket_qua = $voucher->kiemTra($this->gio_ve->layMaVoucher(), $tong);
            if (!$ket_qua['hop_le']) {
                $this->gio_ve->boVoucher();   // voucher hết hiệu lực thì tự gỡ
                $loi = $loi ?: $ket_qua['loi'];
            }
        }

        $goi_y = $voucher->layGoiY(3);
        $this->hienThi('dat_ve', [
            'tieu_de'     => 'Thông tin đặt vé',
            'loi'         => $loi,
            'thong_bao'   => $thong_bao,
            'gio'         => $gio,
            'tong'        => $tong,
            'voucher'     => $ket_qua['voucher'],
            'giam'        => $ket_qua['giam'],
            'tam_tinh'    => $tong - $ket_qua['giam'],
            'nguoi_dat'   => (new KhachHang())->timTheoId($ma_khach),
            'co_goi_y'    => (bool)$goi_y,
            'goi_y'       => $goi_y,
        ]);
    }

    // Vé của tôi: xem các đơn đã đặt; mở một đơn (?don=...) để xem từng vé. Đây cũng là trang hiện sau khi thanh toán xong
    public function veCuaToi(): void
    {
        $ma_khach = $this->yeuCauDangNhap('ve_cua_toi');
        $don_hang = new DonHang();
        $ma_don = $this->getSo('don');
        $don = $ma_don ? $don_hang->timCuaKhach($ma_don, $ma_khach) : null;   // chỉ xem được đơn của chính mình

        $this->hienThi('ve_cua_toi', [
            'tieu_de'   => 'Vé của tôi',
            'dat_xong'  => $this->get('ok') === '1' && $don !== null,
            'don'       => $don,
            'cac_ve'    => $don ? (new Ve())->layTheoDon($ma_don) : [],
            'cac_don'   => $don_hang->layGanDayCuaKhach($ma_khach, 20),
        ]);
    }

    // ===== Tài khoản =====

    public function dangNhap(): void
    {
        $loi = '';
        $quay_lai = in_array($this->get('quay_lai'), self::TRANG_QUAY_LAI, true) ? $this->get('quay_lai') : 'trang_chu';

        if ($this->laPost()) {
            if ($this->biKhoaDangNhap()) {
                $loi = 'Bạn nhập sai quá nhiều lần, vui lòng thử lại sau 5 phút';
            } elseif (!$this->kiemTraCaptcha($this->post('captcha'))) {
                $loi = 'Mã xác nhận không đúng';
            } else {
                $khach = (new KhachHang())->timTheoTaiKhoan($this->post('tai_khoan'));
                // Thông báo chung cho cả "sai tài khoản" và "sai mật khẩu" để không lộ tài khoản nào tồn tại
                if (!$khach || !password_verify($this->postNguyen('mat_khau'), $khach['mat_khau_ma_hoa'])) {
                    $this->ghiNhanDangNhapSai();
                    $loi = 'Sai tài khoản hoặc mật khẩu';
                } else {
                    $this->xoaDangNhapSai();
                    $this->phien->taoLaiMa();
                    $this->phien->dat('khach', ['id' => $khach['ma_khach_hang'], 'ho_ten' => $khach['ho_ten']]);
                    if ($this->coPost('ghi_nho')) {
                        $this->phien->ghiNhoDangNhap();
                    }
                    $this->chuyenDen($quay_lai);
                }
            }
        }

        $this->hienThi('dang_nhap', [
            'tieu_de'    => 'Đăng nhập',
            'loi'        => $loi,
            'tai_khoan'  => $this->post('tai_khoan'),
            'dang_ky_ok' => $this->get('dk') === 'ok',
            'quay_lai'   => $quay_lai,
            'captcha'    => $this->taoCaptcha(),
        ]);
    }

    public function dangKy(): void
    {
        $loi = '';
        $ho_ten = $this->post('ho_ten');
        $email = $this->post('email');
        $sdt = $this->post('sdt');
        $ngay_sinh = $this->post('ngay_sinh');
        $khu_vuc = $this->post('khu_vuc');

        if ($this->laPost()) {
            $mat_khau = $this->postNguyen('mat_khau');
            $loi = $this->kiemTraDangKy($ho_ten, $email, $sdt, $mat_khau, $ngay_sinh, $khu_vuc);
            if ($loi === '') {
                $khach = new KhachHang();
                if ($khach->daTonTai($email, $sdt)) {
                    $loi = 'Email hoặc số điện thoại đã được đăng ký';
                } else {
                    try {
                        $khach->dangKy($ho_ten, $email, $sdt, $mat_khau, $ngay_sinh, $khu_vuc);
                        $this->chuyenDen('dang_nhap', ['dk' => 'ok']);
                    } catch (mysqli_sql_exception $e) {
                        $loi = 'Lỗi hệ thống, vui lòng thử lại';
                    }
                }
            }
        }

        $cac_khu_vuc = array_map(fn($kv) => ['ten' => $kv, 'chon' => $kv === $khu_vuc ? 'selected' : ''], self::KHU_VUC);
        $this->hienThi('dang_ky', [
            'tieu_de'     => 'Đăng ký',
            'loi'         => $loi,
            'ho_ten'      => $ho_ten,
            'sdt'         => $sdt,
            'email'       => $email,
            'ngay_sinh'   => $ngay_sinh,
            'cac_khu_vuc' => $cac_khu_vuc,
            'captcha'     => $this->taoCaptcha(),
        ]);
    }

    // Trả về câu báo lỗi đầu tiên gặp phải, hoặc chuỗi rỗng nếu hợp lệ
    private function kiemTraDangKy(string $ho_ten, string $email, string $sdt, string $mat_khau, string $ngay_sinh, string $khu_vuc): string
    {
        if ($ho_ten === '' || $email === '' || $sdt === '' || $ngay_sinh === '' || $khu_vuc === '') {
            return 'Vui lòng nhập đủ thông tin';
        }
        if (mb_strlen($ho_ten) > 100) {
            return 'Họ tên tối đa 100 ký tự';
        }
        if (!$this->laEmail($email) || strlen($email) > 100) {
            return 'Email không đúng định dạng';
        }
        if (!$this->laSoDienThoai($sdt)) {
            return 'Số điện thoại không hợp lệ';
        }
        if (strlen($mat_khau) < 6 || strlen($mat_khau) > 72) {
            return 'Mật khẩu từ 6 đến 72 ký tự';
        }
        if (!$this->laNgay($ngay_sinh) || strtotime($ngay_sinh) > time()) {
            return 'Ngày sinh không hợp lệ';
        }
        if (!in_array($khu_vuc, self::KHU_VUC, true)) {
            return 'Khu vực không hợp lệ';
        }
        if (!$this->coPost('dong_y')) {
            return 'Bạn cần đồng ý Điều khoản & Điều kiện';
        }
        if (!$this->kiemTraCaptcha($this->post('captcha'))) {
            return 'Mã xác nhận không đúng';
        }
        return '';
    }

    public function dangXuat(): void
    {
        $this->phien->huy();
        $this->chuyenDen('dang_nhap');
    }

    public function thongTin(): void
    {
        $ma_khach = $this->yeuCauDangNhap('thong_tin');
        $khach = new KhachHang();
        $loi = '';

        if ($this->laPost()) {
            $hanh_dong = $this->post('hanh_dong');
            if ($hanh_dong === 'luu') {
                $loi = $this->luuThongTin($ma_khach, $khach);
            } elseif ($hanh_dong === 'anh') {
                $loi = $this->doiAnhDaiDien($ma_khach, $khach);
            }
        }

        $ho_so = $khach->layHoSo($ma_khach);
        $hang_tiep = $khach->layHangTiepTheo($ho_so['tong_chi_tieu']);
        if ($hang_tiep) {
            $hang_tiep['con_thieu'] = $hang_tiep['chi_tieu_toi_thieu'] - $ho_so['tong_chi_tieu'];
        }
        $ve = new Ve();
        $this->hienThi('thong_tin', [
            'tieu_de'       => 'Thông tin khách hàng',
            'loi'           => $loi,
            'ok_luu'        => $this->get('ok') === 'luu',
            'ok_anh'        => $this->get('ok') === 'anh',
            'kh'            => $ho_so,
            'chu_cai_dau'   => mb_strtoupper(mb_substr($ho_so['ho_ten'], 0, 1)),
            'hang_tiep'     => $hang_tiep,
            'so_ve'         => $ve->demCuaKhach($ma_khach),
            'da_xem'        => $ve->demPhimDaXem($ma_khach),
            'so_danh_gia'   => (new Phim())->demDanhGiaCuaKhach($ma_khach),
            'so_voucher'    => (new Voucher())->demConHieuLuc(),
            'ma_thanh_vien' => 'URA' . str_pad((string)$ho_so['ma_khach_hang'], 6, '0', STR_PAD_LEFT),   // mã số thành viên cấp khi đăng ký
        ]);
    }

    // Trả về câu báo lỗi, hoặc chuyển trang nếu lưu thành công
    private function luuThongTin(int $ma_khach, KhachHang $khach): string
    {
        $ho_ten = $this->post('ho_ten');
        $ngay_sinh = $this->post('ngay_sinh');
        $khu_vuc = $this->post('khu_vuc');

        if ($ho_ten === '' || mb_strlen($ho_ten) > 100) {
            return 'Họ tên không được để trống (tối đa 100 ký tự)';
        }
        if ($ngay_sinh !== '' && (!$this->laNgay($ngay_sinh) || strtotime($ngay_sinh) > time())) {
            return 'Ngày sinh không hợp lệ';
        }
        if (mb_strlen($khu_vuc) > 50) {
            return 'Khu vực tối đa 50 ký tự';
        }

        $khach->capNhatHoSo($ma_khach, $ho_ten, $ngay_sinh ?: null, $khu_vuc ?: null);
        $this->phien->dat('khach', ['id' => $ma_khach, 'ho_ten' => $ho_ten]);
        $this->chuyenDen('thong_tin', ['ok' => 'luu']);
        return '';
    }

    // Trả về câu báo lỗi, hoặc chuyển trang nếu đổi ảnh thành công
    private function doiAnhDaiDien(int $ma_khach, KhachHang $khach): string
    {
        try {
            $anh_cu = $khach->timTheoId($ma_khach)['anh_dai_dien'] ?? null;
            $duong_dan = $this->luuAnhTaiLen($this->tepTai('anh'), 'images/avatar/', 'kh' . $ma_khach, 2);
        } catch (Exception $e) {
            return $e->getMessage();
        }
        $khach->capNhatAnhDaiDien($ma_khach, $duong_dan);
        $this->xoaAnhCu($anh_cu, 'images/avatar/');
        $this->chuyenDen('thong_tin', ['ok' => 'anh']);
        return '';
    }

    // ===== Mã xác nhận (captcha) 4 ký tự, mỗi mã chỉ dùng được 1 lần =====

    private function taoCaptcha(): string
    {
        $ma = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4);
        $this->phien->dat('captcha', $ma);
        return $ma;
    }

    private function kiemTraCaptcha(string $nhap): bool
    {
        $dung = $this->phien->lay('captcha', '');
        $this->phien->xoa('captcha');
        return $dung !== '' && strtoupper($nhap) === $dung;
    }
}
