<?php

// Toàn bộ các trang quản trị (thư mục quantri/). ?trang=phim chạy hàm phim(), dùng file giaodien/quantri/phim.html
class DieuKhienQuanTri extends DieuKhien
{
    protected string $khu = 'quantri';
    protected string $khoa_csrf = 'csrf_quantri';
    protected array $cac_trang = ['dang_nhap', 'dang_xuat', 'trang_chu', 'the_loai', 'phim', 'form_phim',
                                  'don_hang', 'chi_tiet_don', 'nguoi_dung', 'sua_nguoi_dung'];

    private const DO_TUOI = ['P', 'K', 'T13', 'T16', 'T18'];
    private const TRANG_THAI_PHIM = ['SAP_CHIEU' => 'Sắp chiếu', 'DANG_CHIEU' => 'Đang chiếu', 'NGUNG_CHIEU' => 'Ngừng chiếu (ẩn khỏi website)'];

    // Mỗi trang thuộc mục menu nào (để tô sáng mục đang xem)
    private const MUC_MENU = ['trang_chu' => 'trang_chu', 'the_loai' => 'the_loai', 'phim' => 'phim', 'form_phim' => 'phim',
                              'don_hang' => 'don_hang', 'chi_tiet_don' => 'don_hang', 'nguoi_dung' => 'nguoi_dung', 'sua_nguoi_dung' => 'nguoi_dung'];
    private const MENU = ['trang_chu' => '📊 Trang chủ', 'the_loai' => '🏷️ Thể loại', 'phim' => '🎬 Phim',
                          'don_hang' => '🧾 Đơn hàng', 'nguoi_dung' => '👥 Người dùng'];

    // Chưa đăng nhập quản trị thì chỉ được vào trang đăng nhập
    protected function truocKhiChay(string $trang): void
    {
        if ($trang !== 'dang_nhap' && !$this->phien->co('quan_tri')) {
            $this->chuyenDen('dang_nhap');
        }
    }

    protected function duLieuChung(): array
    {
        return parent::duLieuChung() + ['ten_quan_tri' => $this->phien->lay('quan_tri')['ho_ten'] ?? ''];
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
        if ($this->phien->co('quan_tri')) {
            $this->chuyenDen('trang_chu');
        }

        $loi = '';
        if ($this->laPost()) {
            if ($this->biKhoaDangNhap()) {
                $loi = 'Bạn nhập sai quá nhiều lần, vui lòng thử lại sau 5 phút';
            } else {
                $nv = (new NhanVien())->timTheoTenDangNhap($this->post('ten_dang_nhap'));
                if (!$nv || !password_verify($this->postNguyen('mat_khau'), $nv['mat_khau_ma_hoa']) || $nv['vai_tro'] !== 'QUAN_TRI') {
                    $this->ghiNhanDangNhapSai();
                    $loi = 'Sai tên đăng nhập / mật khẩu, hoặc tài khoản không có quyền quản trị';
                } else {
                    $this->xoaDangNhapSai();
                    $this->phien->taoLaiMa();
                    $this->phien->dat('quan_tri', ['id' => $nv['ma_nhan_vien'], 'ho_ten' => $nv['ho_ten']]);
                    $this->chuyenDen('trang_chu');
                }
            }
        }
        $this->hienThiRieng('dang_nhap', ['loi' => $loi, 'ten_dang_nhap' => $this->post('ten_dang_nhap')]);
    }

    public function dangXuat(): void
    {
        $this->phien->xoa('quan_tri');
        $this->chuyenDen('dang_nhap');
    }

    // ===== Trang chủ =====

    public function trangChu(): void
    {
        $model_phim = new Phim();
        $model_don = new DonHang();
        $model_khach = new KhachHang();

        $don_moi = $model_don->layMoiNhat(5);
        foreach ($don_moi as $i => $d) {
            $don_moi[$i]['ho_ten'] = $d['ho_ten'] ?? 'Khách đã xóa';
        }

        $phim_hot = $model_phim->layBanChay(5);
        $khach_moi = $model_khach->layMoiNhat(5);

        $this->hienThi('trang_chu', [
            'tieu_de'     => 'Trang chủ quản trị',
            'phim'        => $model_phim->thongKe(),
            'so_the_loai' => (new TheLoai())->dem(),
            'so_khach'    => $model_khach->dem(),
            'don'         => $model_don->thongKeTongQuan(),
            'so_ve'       => (new Ve())->dem(),
            'co_don_moi'  => (bool)$don_moi,
            'don_moi'     => $don_moi,
            'co_phim_hot' => (bool)$phim_hot,
            'phim_hot'    => $phim_hot,
            'co_khach_moi' => (bool)$khach_moi,
            'khach_moi'   => $khach_moi,
        ]);
    }

    // ===== Thể loại =====

    public function theLoai(): void
    {
        $model = new TheLoai();
        $loi = '';
        $hanh_dong = $this->post('hanh_dong');
        $ma_the_loai = $this->postSo('id');
        $ten = $this->post('ten_the_loai');

        if ($this->laPost()) {
            if ($hanh_dong === 'them' || $hanh_dong === 'sua') {
                $loi = $this->luuTheLoai($model, $hanh_dong, $ma_the_loai, $ten);
            } elseif ($hanh_dong === 'xoa') {
                $this->xoaTheLoai($model, $ma_the_loai);
            }
        }

        $ma_dang_sua = ($loi !== '' && $hanh_dong === 'sua') ? $ma_the_loai : $this->getSo('sua');
        $dang_sua = $ma_dang_sua ? $model->timTheoId($ma_dang_sua) : null;
        $tu_khoa = $this->get('keyword');

        $cac_the_loai = $model->layThongKe($tu_khoa);
        foreach ($cac_the_loai as $i => $tl) {
            $cac_the_loai[$i]['stt'] = $i + 1;
        }

        $this->hienThi('the_loai', [
            'tieu_de'      => 'Quản lý thể loại',
            'loi'          => $loi,
            'dang_sua'     => $dang_sua,
            'hanh_dong'    => $dang_sua ? 'sua' : 'them',
            'ma_dang_sua'  => $dang_sua ? $dang_sua['ma_the_loai'] : 0,
            'gia_tri_o'    => $loi !== '' ? $ten : ($dang_sua['ten_the_loai'] ?? ''),
            'tu_khoa'      => $tu_khoa,
            'cac_the_loai' => $cac_the_loai,
        ]);
    }

    // Trả về câu báo lỗi, hoặc chuyển trang nếu lưu thành công
    private function luuTheLoai(TheLoai $model, string $hanh_dong, int $ma_the_loai, string $ten): string
    {
        if ($ten === '') {
            return 'Vui lòng nhập tên thể loại';
        }
        if (mb_strlen($ten) > 50) {
            return 'Tên thể loại tối đa 50 ký tự';
        }
        if ($model->trungTen($ten, $ma_the_loai)) {
            return 'Thể loại này đã có rồi';
        }
        try {
            if ($hanh_dong === 'them') {
                $model->them($ten);
                $this->baoRoiChuyen('ok', "Đã thêm thể loại \"$ten\"", 'the_loai');
            } else {
                $model->sua($ma_the_loai, $ten);
                $this->baoRoiChuyen('ok', "Đã cập nhật thể loại \"$ten\"", 'the_loai');
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
        }
        return 'Không lưu được, vui lòng thử lại';
    }

    private function xoaTheLoai(TheLoai $model, int $ma_the_loai): void
    {
        // Còn phim thuộc thể loại thì không cho xóa
        $so_phim = $model->demPhim($ma_the_loai);
        if ($so_phim > 0) {
            $this->baoRoiChuyen('loi', "Không thể xóa: còn $so_phim phim thuộc thể loại này. Hãy đổi thể loại của các phim đó trước.", 'the_loai');
        }
        try {
            $model->xoa($ma_the_loai);
            $this->baoRoiChuyen('ok', 'Đã xóa thể loại', 'the_loai');
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $this->baoRoiChuyen('loi', 'Không xóa được thể loại', 'the_loai');
        }
    }

    // ===== Phim =====

    public function phim(): void
    {
        $model = new Phim();
        if ($this->laPost() && $this->post('hanh_dong') === 'xoa') {
            $this->xoaPhim($model, $this->postSo('id'));
        }

        $tu_khoa = $this->get('keyword');
        $trang_thai = array_key_exists($this->get('trang_thai'), self::TRANG_THAI_PHIM) ? $this->get('trang_thai') : '';
        $ma_the_loai = $this->getSo('the_loai');

        $loc = $model->taoBoLoc($tu_khoa, $trang_thai, $ma_the_loai);
        $tong = $model->dem($loc);
        $pt = $this->phanTrang($tong);
        $cac_phim = $model->layTrang($loc, $pt['moi_trang'], $pt['bat_dau']);
        foreach ($cac_phim as $i => $p) {
            $cac_phim[$i]['the_loai'] = $p['the_loai'] ?? '—';
        }

        $cac_trang_thai = [];
        foreach (['DANG_CHIEU', 'SAP_CHIEU', 'NGUNG_CHIEU'] as $ma) {
            $cac_trang_thai[] = ['ma' => $ma, 'ten' => MauHtml::tenTrangThai($ma), 'chon' => $ma === $trang_thai ? 'selected' : ''];
        }

        $this->hienThi('phim', [
            'tieu_de'        => 'Quản lý phim',
            'tu_khoa'        => $tu_khoa,
            'cac_trang_thai' => $cac_trang_thai,
            'cac_the_loai'   => $this->danhSachChon((new TheLoai())->layTatCa(), 'ma_the_loai', 'ten_the_loai', $ma_the_loai),
            'co_loc'         => $loc->coLoc(),
            'tong'           => $tong,
            'cac_phim'       => $cac_phim,
            'phan_trang'     => $pt['hien_thi'],
        ]);
    }

    private function xoaPhim(Phim $model, int $ma_phim): void
    {
        $so_suat = $model->demSuatChieu($ma_phim);
        if ($so_suat > 0) {
            $this->baoRoiChuyen('loi', "Không thể xóa: phim này đã có $so_suat suất chiếu. Hãy sửa phim và chuyển trạng thái sang \"Ngừng chiếu\" để ẩn khỏi website.", 'phim');
        }
        try {
            $model->xoa($ma_phim);
            $this->baoRoiChuyen('ok', 'Đã xóa phim', 'phim');
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $this->baoRoiChuyen('loi', 'Không xóa được phim', 'phim');
        }
    }

    // Thêm phim (không có ?id) hoặc sửa phim (?id=...)
    public function formPhim(): void
    {
        $model = new Phim();
        $ma_phim = $this->getSo('id');
        $phim = $ma_phim ? $model->timTheoId($ma_phim) : null;
        if ($ma_phim && !$phim) {
            $this->baoRoiChuyen('loi', 'Không tìm thấy phim cần sửa', 'phim');
        }

        $f = $phim ?? ['ten_phim' => '', 'mo_ta' => '', 'thoi_luong' => '', 'ngay_khoi_chieu' => date('Y-m-d'), 'do_tuoi' => 'T13',
                       'ngon_ngu' => '', 'quoc_gia' => '', 'dao_dien' => '', 'dien_vien' => '', 'poster' => '', 'trailer' => '', 'trang_thai' => 'SAP_CHIEU'];
        $ma_the_loai_chon = $ma_phim ? $model->layMaTheLoai($ma_phim) : [];
        $loi = '';

        if ($this->laPost()) {
            // Poster không có ở đây: nó đi qua ô tải file, nếu không chọn ảnh mới thì giữ ảnh cũ
            foreach (['ten_phim', 'mo_ta', 'thoi_luong', 'ngay_khoi_chieu', 'do_tuoi', 'ngon_ngu', 'quoc_gia', 'dao_dien', 'dien_vien', 'trailer', 'trang_thai'] as $cot) {
                $f[$cot] = $this->post($cot);
            }
            $ma_the_loai_chon = $this->postMang('the_loai');

            $loi = $this->kiemTraPhim($f, $ma_the_loai_chon);
            if ($loi === '') {
                $loi = $this->luuPhim($model, $ma_phim, $f, $ma_the_loai_chon);
            }
        }

        $cac_do_tuoi = self::DO_TUOI;
        if ($f['do_tuoi'] !== '' && !in_array($f['do_tuoi'], $cac_do_tuoi, true)) {
            $cac_do_tuoi[] = $f['do_tuoi'];            // giữ cả giá trị lạ đang có trong CSDL để không mất dữ liệu
        }
        $cac_trang_thai = [];
        foreach (self::TRANG_THAI_PHIM as $ma => $ten) {
            $cac_trang_thai[] = ['ma' => $ma, 'ten' => $ten, 'chon' => $ma === $f['trang_thai'] ? 'selected' : ''];
        }

        $this->hienThi('form_phim', [
            'tieu_de'        => $ma_phim ? 'Sửa phim' : 'Thêm phim mới',
            'ma_phim'        => $ma_phim,
            'loi'            => $loi,
            'f'              => $f,
            'cac_do_tuoi'    => array_map(fn($dt) => ['ma' => $dt, 'ten' => $dt, 'chon' => $dt === $f['do_tuoi'] ? 'selected' : ''], $cac_do_tuoi),
            'cac_trang_thai' => $cac_trang_thai,
            'cac_the_loai'   => $this->danhSachChon((new TheLoai())->layTatCa(), 'ma_the_loai', 'ten_the_loai', $ma_the_loai_chon, 'checked'),
        ]);
    }

    // Trả về câu báo lỗi đầu tiên gặp phải, hoặc chuỗi rỗng. Nếu hợp lệ, link trailer được đổi sang dạng nhúng gọn (qua tham chiếu)
    private function kiemTraPhim(array &$f, array $ma_the_loai): string
    {
        if ($f['ten_phim'] === '' || mb_strlen($f['ten_phim']) > 200) {
            return 'Tên phim bắt buộc nhập, tối đa 200 ký tự';
        }
        if (!ctype_digit($f['thoi_luong']) || $f['thoi_luong'] < 1 || $f['thoi_luong'] > 500) {
            return 'Thời lượng phải là số phút từ 1 đến 500';
        }
        if (!$this->laNgay($f['ngay_khoi_chieu'])) {
            return 'Ngày khởi chiếu không hợp lệ';
        }
        if (!array_key_exists($f['trang_thai'], self::TRANG_THAI_PHIM)) {
            return 'Trạng thái không hợp lệ';
        }
        if ($f['do_tuoi'] === '' || mb_strlen($f['do_tuoi']) > 5) {
            return 'Vui lòng chọn độ tuổi';
        }
        if ($f['trailer'] !== '' && Phim::linkNhungYoutube($f['trailer']) === '') {
            return 'Trailer phải là link YouTube (watch?v=..., youtu.be/...) hoặc mã nhúng iframe YouTube';
        }
        if (mb_strlen($f['dao_dien']) > 100 || mb_strlen($f['ngon_ngu']) > 50 || mb_strlen($f['quoc_gia']) > 50 || mb_strlen($f['dien_vien']) > 500) {
            return 'Một trong các ô Đạo diễn / Diễn viên / Ngôn ngữ / Quốc gia nhập quá dài';
        }
        if (!$ma_the_loai) {
            return 'Hãy chọn ít nhất một thể loại';
        }
        if ($f['trailer'] !== '') {
            $f['trailer'] = Phim::linkNhungYoutube($f['trailer']);   // lưu link embed gọn, dưới 500 ký tự
        }
        return '';
    }

    // Lưu poster (nếu có chọn ảnh) rồi lưu phim. Thành công thì chuyển trang, thất bại trả về câu báo lỗi
    private function luuPhim(Phim $model, int $ma_phim, array $f, array $ma_the_loai): string
    {
        $tep = $this->tepTai('poster_file');
        try {
            if ($tep && $tep['error'] !== UPLOAD_ERR_NO_FILE) {
                $f['poster'] = $this->luuAnhTaiLen($tep, 'images/phim-moi/', 'phim', 3);
            }
            $model->luu($ma_phim, $f, $ma_the_loai);
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            return 'Không lưu được phim, vui lòng thử lại';
        } catch (Exception $e) {
            return $e->getMessage();           // lỗi tải ảnh: câu báo lỗi đã viết sẵn
        }
        $this->baoRoiChuyen('ok', ($ma_phim ? 'Đã cập nhật phim' : 'Đã thêm phim') . " \"{$f['ten_phim']}\"", 'phim');
        return '';
    }

    // ===== Đơn hàng =====

    public function donHang(): void
    {
        $model = new DonHang();
        $tu_khoa = $this->get('keyword');
        $trang_thai = $this->get('trang_thai');
        $tu_ngay = $this->laNgay($this->get('tu_ngay')) ? $this->get('tu_ngay') : '';
        $den_ngay = $this->laNgay($this->get('den_ngay')) ? $this->get('den_ngay') : '';

        $loc = $model->taoBoLoc($tu_khoa, $trang_thai, $tu_ngay, $den_ngay);
        $tong = $model->dem($loc);
        $pt = $this->phanTrang($tong);
        $cac_don = $model->layTrang($loc, $pt['moi_trang'], $pt['bat_dau']);
        foreach ($cac_don as $i => $d) {
            $cac_don[$i]['ho_ten'] = $d['ho_ten'] ?? 'Khách đã xóa';
        }

        $cac_trang_thai = [];
        foreach ($model->layCacTrangThai() as $x) {
            $cac_trang_thai[] = ['ma' => $x['trang_thai'], 'ten' => MauHtml::tenTrangThai($x['trang_thai']), 'chon' => $x['trang_thai'] === $trang_thai ? 'selected' : ''];
        }

        $this->hienThi('don_hang', [
            'tieu_de'        => 'Quản lý đơn hàng',
            'tu_khoa'        => $tu_khoa,
            'cac_trang_thai' => $cac_trang_thai,
            'tu_ngay'        => $tu_ngay,
            'den_ngay'       => $den_ngay,
            'co_loc'         => $loc->coLoc(),
            'tong'           => $tong,
            'cac_don'        => $cac_don,
            'phan_trang'     => $pt['hien_thi'],
        ]);
    }

    public function chiTietDon(): void
    {
        $model = new DonHang();
        $ma_don = $this->getSo('id');
        $don = $model->timChiTiet($ma_don);
        if (!$don) {
            $this->baoRoiChuyen('loi', 'Không tìm thấy đơn hàng', 'don_hang');
        }

        if ($this->laPost() && $this->post('hanh_dong') === 'huy') {
            $this->huyDon($model, $don);
        }

        $cac_ve = (new Ve())->layTheoDon($ma_don);
        $cac_thanh_toan = $model->layThanhToan($ma_don);
        $da_huy = $don['trang_thai'] === 'DA_HUY';
        $this->hienThi('chi_tiet_don', [
            'tieu_de'          => 'Chi tiết đơn hàng #' . $ma_don,
            'don'              => $don,
            'co_khach'         => (bool)$don['ho_ten'],
            'co_voucher'       => (bool)$don['ma_code'],
            'cac_ve'           => $cac_ve,
            'so_ve'            => count($cac_ve),
            'khong_ve_vi_huy'  => !$cac_ve && $da_huy,
            'khong_ve_khac'    => !$cac_ve && !$da_huy,
            'co_thanh_toan'    => (bool)$cac_thanh_toan,
            'cac_thanh_toan'   => $cac_thanh_toan,
            'co_the_huy'       => !$da_huy,
        ]);
    }

    private function huyDon(DonHang $model, array $don): void
    {
        $ma_don = (int)$don['ma_don'];
        try {
            $model->huy($don);
            $this->baoRoiChuyen('ok', "Đã hủy đơn #$ma_don, vé đã được thu hồi và ghế được mở bán lại", 'chi_tiet_don', ['id' => $ma_don]);
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $this->baoRoiChuyen('loi', 'Không hủy được đơn, vui lòng thử lại', 'chi_tiet_don', ['id' => $ma_don]);
        } catch (Exception $e) {
            $this->baoRoiChuyen('loi', $e->getMessage(), 'chi_tiet_don', ['id' => $ma_don]);
        }
    }

    // ===== Người dùng (khách hàng) =====

    public function nguoiDung(): void
    {
        $model = new KhachHang();
        if ($this->laPost() && $this->post('hanh_dong') === 'xoa') {
            $this->xoaKhach($model, $this->postSo('id'));
        }

        $tu_khoa = $this->get('keyword');
        $ma_hang = $this->getSo('hang');
        $loc = $model->taoBoLoc($tu_khoa, $ma_hang);
        $tong = $model->dem($loc);
        $pt = $this->phanTrang($tong);

        $this->hienThi('nguoi_dung', [
            'tieu_de'    => 'Quản lý người dùng',
            'tu_khoa'    => $tu_khoa,
            'cac_hang'   => $this->danhSachChon($model->layCacHang(), 'ma_hang', 'ten_hang', $ma_hang),
            'co_loc'     => $loc->coLoc(),
            'tong'       => $tong,
            'cac_khach'  => $model->layTrang($loc, $pt['moi_trang'], $pt['bat_dau']),
            'phan_trang' => $pt['hien_thi'],
        ]);
    }

    private function xoaKhach(KhachHang $model, int $ma_khach): void
    {
        // Khách đã có đơn đặt vé thì không xóa, vì sẽ mất lịch sử bán vé
        $so_don = (new DonHang())->demCuaKhach($ma_khach);
        if ($so_don > 0) {
            $this->baoRoiChuyen('loi', "Không thể xóa: khách này đã có $so_don đơn đặt vé.", 'nguoi_dung');
        }
        try {
            $model->xoa($ma_khach);
            $this->baoRoiChuyen('ok', 'Đã xóa khách hàng', 'nguoi_dung');
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $this->baoRoiChuyen('loi', 'Không xóa được khách hàng', 'nguoi_dung');
        }
    }

    public function suaNguoiDung(): void
    {
        $model = new KhachHang();
        $ma_khach = $this->getSo('id');
        $khach = $model->timTheoId($ma_khach);
        if (!$khach) {
            $this->baoRoiChuyen('loi', 'Không tìm thấy khách hàng', 'nguoi_dung');
        }

        $cac_hang = $model->layCacHang();
        $f = $khach;
        $mat_khau_moi = '';
        $loi = '';

        if ($this->laPost()) {
            $f['ho_ten'] = $this->post('ho_ten');
            $f['email'] = $this->post('email');
            $f['so_dien_thoai'] = $this->post('sdt');
            $f['ngay_sinh'] = $this->post('ngay_sinh');
            $f['khu_vuc'] = $this->post('khu_vuc');
            $f['ma_hang'] = $this->postSo('ma_hang');
            $mat_khau_moi = $this->postNguyen('mat_khau_moi');

            $loi = $this->kiemTraKhach($model, $f, $mat_khau_moi, array_column($cac_hang, 'ma_hang'), $ma_khach);
            if ($loi === '') {
                try {
                    $model->capNhatQuanTri($ma_khach, $f, $mat_khau_moi);
                    $this->baoRoiChuyen('ok', 'Đã cập nhật thông tin khách hàng' . ($mat_khau_moi !== '' ? ' và đặt lại mật khẩu' : ''), 'sua_nguoi_dung', ['id' => $ma_khach]);
                } catch (mysqli_sql_exception $e) {
                    error_log($e->getMessage());
                    $loi = 'Không lưu được, vui lòng thử lại';
                }
            }
        }

        $cac_don = (new DonHang())->layGanDayCuaKhach($ma_khach, 5);
        $this->hienThi('sua_nguoi_dung', [
            'tieu_de'  => 'Sửa khách hàng #' . $ma_khach,
            'loi'      => $loi,
            'khach'    => $khach,
            'f'        => $f,
            'cac_hang' => $this->danhSachChon($cac_hang, 'ma_hang', 'ten_hang', $f['ma_hang']),
            'cac_don'  => $cac_don,
            'co_don'   => (bool)$cac_don,
        ]);
    }

    // Trả về câu báo lỗi đầu tiên gặp phải, hoặc chuỗi rỗng
    private function kiemTraKhach(KhachHang $model, array $f, string $mat_khau_moi, array $cac_ma_hang, int $ma_khach): string
    {
        if ($f['ho_ten'] === '' || mb_strlen($f['ho_ten']) > 100) {
            return 'Họ tên bắt buộc nhập, tối đa 100 ký tự';
        }
        if (!$this->laEmail($f['email']) || strlen($f['email']) > 100) {
            return 'Email không đúng định dạng';
        }
        if (!$this->laSoDienThoai($f['so_dien_thoai'])) {
            return 'Số điện thoại phải gồm 9 đến 11 chữ số';
        }
        if ($f['ngay_sinh'] !== '' && (!$this->laNgay($f['ngay_sinh']) || strtotime($f['ngay_sinh']) > time())) {
            return 'Ngày sinh không hợp lệ';
        }
        if (mb_strlen($f['khu_vuc']) > 50) {
            return 'Khu vực tối đa 50 ký tự';
        }
        if (!in_array($f['ma_hang'], array_map('intval', $cac_ma_hang), true)) {
            return 'Hạng thành viên không hợp lệ';
        }
        if ($mat_khau_moi !== '' && (strlen($mat_khau_moi) < 6 || strlen($mat_khau_moi) > 72)) {
            return 'Mật khẩu mới từ 6 đến 72 ký tự (hoặc để trống nếu không đổi)';
        }
        if ($model->trungThongTin($f['email'], $f['so_dien_thoai'], $ma_khach)) {
            return 'Email hoặc số điện thoại này đã thuộc về khách hàng khác';
        }
        return '';
    }
}
