<?php

// Toàn bộ các trang của nhân viên bán vé (thư mục nhanvien/). ?trang=soat_ve chạy hàm soatVe(), dùng file giaodien/nhanvien/soat_ve.html
class DieuKhienNhanVien extends DieuKhien
{
    protected string $khu = 'nhanvien';
    protected string $khoa_csrf = 'csrf_nhanvien';
    protected array $cac_trang = ['dang_nhap', 'dang_xuat', 'trang_chu', 'ban_ve', 'chon_ghe', 'don_ban', 'in_ve', 'soat_ve'];

    private const PHUONG_THUC = ['TIEN_MAT' => 'Tiền mặt', 'THE' => 'Thẻ ngân hàng (POS)', 'CHUYEN_KHOAN' => 'Chuyển khoản / QR'];
    private const TOI_DA_GHE = 10;     // mỗi đơn bán tại quầy tối đa 10 ghế

    // Mỗi trang thuộc mục menu nào (để tô sáng mục đang xem)
    private const MUC_MENU = ['trang_chu' => 'trang_chu', 'ban_ve' => 'ban_ve', 'chon_ghe' => 'ban_ve',
                              'don_ban' => 'don_ban', 'in_ve' => 'don_ban', 'soat_ve' => 'soat_ve'];
    private const MENU = ['trang_chu' => '🏠 Trang chủ', 'ban_ve' => '🎟️ Bán vé', 'don_ban' => '🧾 Đơn đã bán', 'soat_ve' => '✅ Soát vé'];

    // Chưa đăng nhập nhân viên thì chỉ được vào trang đăng nhập
    protected function truocKhiChay(string $trang): void
    {
        if ($trang !== 'dang_nhap' && !$this->phien->co('nhan_vien')) {
            $this->chuyenDen('dang_nhap');
        }
    }

    private function maNhanVien(): int
    {
        return (int)$this->phien->lay('nhan_vien')['id'];
    }

    // Rạp mà nhân viên làm việc (0 = không giới hạn rạp)
    private function maRap(): int
    {
        return (int)($this->phien->lay('nhan_vien')['ma_rap'] ?? 0);
    }

    protected function duLieuChung(): array
    {
        $du_lieu = parent::duLieuChung();
        if ($this->phien->co('nhan_vien')) {
            $ma_rap = $this->maRap();
            $du_lieu += ['ten_nhan_vien' => $this->phien->lay('nhan_vien')['ho_ten'],
                         'ten_rap' => $ma_rap > 0 ? (new NhanVien())->layTenRap($ma_rap) : 'Tất cả các rạp'];
        }
        return $du_lieu;
    }

    // Thêm danh sách menu (mục đang xem được tô sáng) vào mọi trang
    protected function hienThi(string $trang, array $du_lieu = []): void
    {
        $cac_muc = [];
        foreach (self::MENU as $trang_menu => $ten) {
            $cac_muc[] = ['ten' => $ten, 'link' => $this->lienKet($trang_menu), 'lop' => $trang_menu === (self::MUC_MENU[$trang] ?? '') ? 'chon' : ''];
        }
        parent::hienThi($trang, $du_lieu + ['menu' => $cac_muc]);
    }

    // ===== Đăng nhập / đăng xuất =====

    public function dangNhap(): void
    {
        if ($this->phien->co('nhan_vien')) {
            $this->chuyenDen('trang_chu');
        }

        $loi = '';
        if ($this->laPost()) {
            if ($this->biKhoaDangNhap()) {
                $loi = 'Bạn nhập sai quá nhiều lần, vui lòng thử lại sau 5 phút';
            } else {
                $nv = (new NhanVien())->timTheoTenDangNhap($this->post('ten_dang_nhap'));
                // Báo lỗi chung để không lộ tài khoản nào tồn tại
                if (!$nv || !password_verify($this->postNguyen('mat_khau'), $nv['mat_khau_ma_hoa']) || $nv['vai_tro'] !== 'BAN_VE') {
                    $this->ghiNhanDangNhapSai();
                    $loi = 'Sai tên đăng nhập / mật khẩu, hoặc tài khoản không phải nhân viên bán vé';
                } else {
                    $this->xoaDangNhapSai();
                    $this->phien->taoLaiMa();
                    $this->phien->dat('nhan_vien', ['id' => $nv['ma_nhan_vien'], 'ho_ten' => $nv['ho_ten'], 'ma_rap' => $nv['ma_rap']]);
                    $this->chuyenDen('trang_chu');
                }
            }
        }
        $this->hienThiRieng('dang_nhap', ['loi' => $loi, 'ten_dang_nhap' => $this->post('ten_dang_nhap')]);
    }

    public function dangXuat(): void
    {
        $this->phien->xoa('nhan_vien');
        $this->chuyenDen('dang_nhap');
    }

    // ===== Trang chủ =====

    public function trangChu(): void
    {
        $ve = new Ve();
        $ma_nv = $this->maNhanVien();
        $cac_suat = (new SuatChieu())->layHomNay($this->maRap());

        $this->hienThi('trang_chu', [
            'tieu_de'       => 'Trang chủ nhân viên',
            'ban'           => (new DonHang())->thongKeBanHomNay($ma_nv),
            'so_ve_ban'     => $ve->demBanHomNay($ma_nv),
            'so_ve_soat'    => $ve->demSoatHomNay($ma_nv),
            'hom_nay'       => date('d/m/Y'),
            'co_suat'       => (bool)$cac_suat,
            'cac_suat'      => $cac_suat,
            'hien_ten_rap'  => $this->maRap() === 0,      // nhân viên không gắn rạp thì hiện thêm tên rạp ở mỗi suất
        ]);
    }

    // ===== Bán vé tại quầy =====

    // Bước 1: chọn suất chiếu
    public function banVe(): void
    {
        $ngay_chon = $this->laNgay($this->get('ngay')) ? $this->get('ngay') : date('Y-m-d');
        $tu_khoa = $this->get('keyword');
        $cac_suat = (new SuatChieu())->layTheoNgay($ngay_chon, $tu_khoa, $this->maRap());

        $this->hienThi('ban_ve', [
            'tieu_de'   => 'Bán vé - Chọn suất chiếu',
            'ngay_chon' => $ngay_chon,
            'ngay_chu'  => date('d/m/Y', strtotime($ngay_chon)),
            'tu_khoa'   => $tu_khoa,
            'so_suat'   => count($cac_suat),
            'cac_suat'  => $cac_suat,
        ]);
    }

    // Bước 2: chọn ghế và thu tiền
    public function chonGhe(): void
    {
        $ma_suat = $this->getSo('suat');
        $model = new SuatChieu();
        $suat = $model->layDeBanVe($ma_suat, $this->maRap());
        if (!$suat) {
            $this->baoRoiChuyen('loi', 'Suất chiếu không tồn tại, đã đóng bán hoặc không thuộc rạp của bạn', 'ban_ve');
        }

        $ds_ghe = [];
        $sdt = '';
        $ma_code = '';
        $phuong_thuc = 'TIEN_MAT';
        $tien_dua = '';
        $loi = '';

        if ($this->laPost() && $this->post('hanh_dong') === 'thanh_toan') {
            $ds_ghe = $this->postMang('ghe');
            $sdt = $this->post('sdt');
            $ma_code = strtoupper($this->post('ma_code'));
            $phuong_thuc = $this->post('phuong_thuc');
            $tien_dua = $this->post('tien_dua');

            $loi = $this->kiemTraBanVe($ds_ghe, $sdt, $phuong_thuc, $tien_dua);
            if ($loi === '') {
                $loi = $this->thuTien($ma_suat, $ds_ghe, $sdt, $ma_code, $phuong_thuc, $tien_dua);
            }
        }

        $cac_phuong_thuc = [];
        foreach (self::PHUONG_THUC as $ma => $ten) {
            $cac_phuong_thuc[] = ['ma' => $ma, 'ten' => $ten, 'chon' => $ma === $phuong_thuc ? 'checked' : ''];
        }

        $this->hienThi('chon_ghe', [
            'tieu_de'         => 'Bán vé - Chọn ghế',
            'ma_suat'         => $ma_suat,
            'suat'            => $suat,
            'loi'             => $loi,
            'cac_hang'        => $this->soDoGhe($model->laySoDoGhe($ma_suat), $ds_ghe),
            'cac_phuong_thuc' => $cac_phuong_thuc,
            'sdt'             => $sdt,
            'ma_code'         => $ma_code,
            'tien_dua'        => $tien_dua,
        ]);
    }

    // Trả về câu báo lỗi đầu tiên gặp phải, hoặc chuỗi rỗng
    private function kiemTraBanVe(array $ds_ghe, string $sdt, string $phuong_thuc, string $tien_dua): string
    {
        if (!$ds_ghe) {
            return 'Hãy chọn ít nhất 1 ghế';
        }
        if (count($ds_ghe) > self::TOI_DA_GHE) {
            return 'Mỗi đơn bán tối đa ' . self::TOI_DA_GHE . ' ghế';
        }
        if ($sdt !== '' && !$this->laSoDienThoai($sdt)) {
            return 'Số điện thoại khách phải gồm 9 đến 11 chữ số (hoặc để trống)';
        }
        if (!isset(self::PHUONG_THUC[$phuong_thuc])) {
            return 'Hãy chọn phương thức thanh toán';
        }
        if ($phuong_thuc === 'TIEN_MAT' && (!ctype_digit($tien_dua) || strlen($tien_dua) > 10)) {
            return 'Hãy nhập số tiền khách đưa (chỉ nhập số)';
        }
        return '';
    }

    // Tạo đơn + vé + thanh toán. Thành công thì chuyển sang trang in vé, thất bại trả về câu báo lỗi
    private function thuTien(int $ma_suat, array $ds_ghe, string $sdt, string $ma_code, string $phuong_thuc, string $tien_dua): string
    {
        try {
            $ma_don = (new DonHang())->banVeTaiQuay($this->maNhanVien(), $ma_suat, $ds_ghe, $sdt, $ma_code, $phuong_thuc, $tien_dua);
            $this->chuyenDen('in_ve', ['don' => $ma_don, 'ok' => 1] + ($phuong_thuc === 'TIEN_MAT' ? ['dua' => (int)$tien_dua] : []));
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            return 'Không xuất được vé: có ghế vừa được người khác mua. Hãy chọn lại ghế.';
        } catch (Exception $e) {
            return $e->getMessage();           // lỗi nghiệp vụ: câu báo lỗi đã viết sẵn
        }
        return '';
    }

    // ===== Đơn đã bán =====

    public function donBan(): void
    {
        $model = new DonHang();
        // Lần đầu vào trang (chưa bấm tìm kiếm) thì mặc định lọc theo hôm nay
        $da_loc = $this->get('loc') !== '';
        $tu_ngay = $da_loc ? $this->get('tu_ngay') : date('Y-m-d');
        $den_ngay = $da_loc ? $this->get('den_ngay') : date('Y-m-d');
        $tu_ngay = $this->laNgay($tu_ngay) ? $tu_ngay : '';
        $den_ngay = $this->laNgay($den_ngay) ? $den_ngay : '';
        $pham_vi = $this->get('pham_vi') === 'rap' ? 'rap' : 'toi';      // toi = đơn do mình bán, rap = mọi đơn có vé tại rạp mình
        $tu_khoa = $this->get('keyword');

        $loc = $model->taoBoLocBan($this->maNhanVien(), $this->maRap(), $pham_vi, $tu_khoa, $tu_ngay, $den_ngay);
        $thong_ke = $model->thongKeBan($loc);
        $pt = $this->phanTrang((int)$thong_ke['n']);
        $cac_don = $model->layTrangBan($loc, $pt['moi_trang'], $pt['bat_dau']);
        foreach ($cac_don as $i => $d) {
            $cac_don[$i]['la_quay'] = $d['kenh_dat'] === 'QUAY';
        }

        $this->hienThi('don_ban', [
            'tieu_de'      => 'Đơn đã bán',
            'tu_khoa'      => $tu_khoa,
            'cac_pham_vi'  => [['ma' => 'toi', 'ten' => 'Đơn do tôi bán', 'chon' => $pham_vi === 'toi' ? 'selected' : ''],
                               ['ma' => 'rap', 'ten' => 'Mọi đơn có vé tại rạp (cả online)', 'chon' => $pham_vi === 'rap' ? 'selected' : '']],
            'tu_ngay'      => $tu_ngay,
            'den_ngay'     => $den_ngay,
            'tong'         => (int)$thong_ke['n'],
            'tong_tien'    => $thong_ke['tong_tien'],
            'cac_don'      => $cac_don,
            'phan_trang'   => $pt['hien_thi'],
        ]);
    }

    // Xem / in vé của một đơn
    public function inVe(): void
    {
        $model = new DonHang();
        $ma_don = $this->getSo('don');
        $don = $model->timDeInVe($ma_don, $this->maNhanVien(), $this->maRap());
        if (!$don) {
            $this->baoRoiChuyen('loi', 'Không tìm thấy đơn hoặc đơn không thuộc rạp của bạn', 'don_ban');
        }

        $tien_dua = $this->getSo('dua');     // tiền khách đưa (chỉ có khi vừa bán xong và trả tiền mặt)
        $cac_ve = (new Ve())->layTheoDon($ma_don);
        $don['la_quay'] = $don['kenh_dat'] === 'QUAY';
        $don['ten_nv'] = $don['ten_nv'] ?? 'Đặt online';

        $this->hienThi('in_ve', [
            'tieu_de'      => 'Đơn #' . $ma_don,
            'don'          => $don,
            'co_khach'     => (bool)$don['ho_ten'],
            'co_voucher'   => (bool)$don['ma_code'],
            'phuong_thuc'  => $model->layPhuongThucCuoi($ma_don),
            'co_tien_dua'  => $tien_dua > 0,
            'tien_dua'     => $tien_dua,
            'tien_thua'    => max(0, $tien_dua - $don['tong_thanh_toan']),
            'vua_ban'      => $this->get('ok') !== '',
            'cac_ve'       => $cac_ve,
            'so_ve'        => count($cac_ve),
            'co_ve'        => (bool)$cac_ve,
        ]);
    }

    // ===== Soát vé tại cửa phòng chiếu =====

    public function soatVe(): void
    {
        $model = new Ve();
        $ma_nhap = $this->laPost() ? $this->post('ma_ve') : $this->get('ma');
        $loi = '';

        // Bấm "Xác nhận cho vào": đổi vé sang Đã dùng, ghi nhân viên soát và giờ soát
        if ($this->laPost() && $this->post('hanh_dong') === 'xac_nhan') {
            $loi = $this->xacNhanSoat($model, $ma_nhap);
        }

        // Tìm vé và hiển thị kết quả (sau khi xác nhận thất bại thì tra lại để hiện trạng thái mới nhất)
        $ve = null;
        if ($ma_nhap !== '') {
            $ve = $model->timTheoMa($ma_nhap, $this->maRap());
            if (!$ve && $loi === '') {
                $loi = 'Không tìm thấy vé (hoặc vé không thuộc rạp của bạn)';
            }
        }
        if ($ve) {
            $ve['hop_le'] = $ve['trang_thai'] === 'CHUA_DUNG' && $ve['trong_gio'];
            $ve['da_dung'] = $ve['trang_thai'] === 'DA_DUNG';
            $ve['sai_gio'] = !$ve['hop_le'] && !$ve['da_dung'];
            $ve['ten_nv_soat'] = $ve['ten_nv_soat'] ?? '—';
        }

        $cac_soat = $model->laySoatGanDay($this->maNhanVien(), 10);
        $this->hienThi('soat_ve', [
            'tieu_de'   => 'Soát vé',
            'ma_nhap'   => $ma_nhap,
            'loi'       => $loi,
            've'        => $ve,
            'co_soat'   => (bool)$cac_soat,
            'cac_soat'  => $cac_soat,
        ]);
    }

    // Trả về câu báo lỗi, hoặc chuyển trang nếu soát thành công
    private function xacNhanSoat(Ve $model, string $ma_nhap): string
    {
        $ve = $model->timTheoMa($ma_nhap, $this->maRap());
        if (!$ve) {
            return 'Không tìm thấy vé (hoặc vé không thuộc rạp của bạn)';
        }
        if (!$ve['trong_gio']) {
            return 'Vé này chưa tới giờ vào hoặc suất chiếu đã kết thúc, không thể soát';
        }
        if (!$model->xacNhanSoat((int)$ve['ma_ve'], $this->maNhanVien())) {
            return 'Vé này đã được soát trước đó';
        }
        $this->baoRoiChuyen('ok', 'Đã soát vé #' . $ve['ma_ve'] . ' (ghế ' . $ve['ten_ghe'] . ') - mời khách vào phòng', 'soat_ve');
        return '';
    }
}
