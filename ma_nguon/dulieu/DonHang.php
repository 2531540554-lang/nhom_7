<?php

// Đơn đặt vé và thanh toán. Việc tạo đơn (đơn + vé + thanh toán + voucher + tích điểm) được làm trọn trong 1 giao dịch.
// Lỗi do người dùng (hết lượt voucher, thiếu tiền...) được ném ra bằng Exception có câu báo lỗi sẵn;
// lỗi cơ sở dữ liệu (ví dụ ghế vừa bị người khác mua) là mysqli_sql_exception.
class DonHang
{
    // Câu FROM dùng chung cho danh sách đơn của quản trị
    private const TU_QUAN_TRI = "FROM don_dat_ve d LEFT JOIN khach_hang k ON k.Ma_khach_hang = d.Ma_khach_hang";
    // Câu FROM dùng chung cho danh sách đơn của nhân viên
    private const TU_NHAN_VIEN = "FROM don_dat_ve d LEFT JOIN khach_hang k ON k.Ma_khach_hang = d.Ma_khach_hang
                                  LEFT JOIN nhan_vien nv ON nv.Ma_nhan_vien = d.Ma_nhan_vien";

    private CoSoDuLieu $csdl;
    private Ve $ve;
    private Voucher $voucher;
    private KhachHang $khach_hang;
    private SuatChieu $suat_chieu;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
        $this->ve = new Ve();
        $this->voucher = new Voucher();
        $this->khach_hang = new KhachHang();
        $this->suat_chieu = new SuatChieu();
    }

    // ===== Tạo đơn =====

    // Khách thanh toán giỏ vé trên web. $gio là kết quả của GioVe::chiTiet(). Trả về mã đơn
    public function thanhToanOnline(int $ma_khach, array $gio, string $ma_voucher): int
    {
        $dong_ve = [];
        $tong = 0;
        foreach ($gio as $nhom) {
            foreach ($nhom['ghe'] as $ghe) {
                $dong_ve[] = ['ma_suat_chieu' => (int)$nhom['ma_suat_chieu'], 'ma_ghe' => (int)$ghe['ma_ghe'], 'gia_ve' => (int)$ghe['gia_ve']];
                $tong += (int)$ghe['gia_ve'];
            }
        }
        if (!$dong_ve) {
            throw new Exception("Giỏ vé không còn ghế hợp lệ");
        }

        $ket_qua = $ma_voucher !== '' ? $this->voucher->kiemTra($ma_voucher, $tong) : $this->voucher->khongDung();
        if (!$ket_qua['hop_le']) {
            $ket_qua = $this->voucher->khongDung();   // voucher hết hiệu lực thì bỏ qua, vẫn thanh toán bình thường
        }
        return $this->taoDon($dong_ve, $ket_qua, 'WEB', $ma_khach, null, 'ONLINE', 'DEMO-', 6);
    }

    // Nhân viên bán vé tại quầy. Ném Exception nếu dữ liệu không hợp lệ. Trả về mã đơn
    public function banVeTaiQuay(int $ma_nhan_vien, int $ma_suat, array $ds_ghe, string $sdt, string $ma_code, string $phuong_thuc, string $tien_dua): int
    {
        // Giá vé luôn lấy lại từ CSDL (không tin dữ liệu từ trình duyệt)
        $ghe_hop_le = $this->suat_chieu->layGiaGhe($ma_suat, $ds_ghe);
        if (count($ghe_hop_le) !== count($ds_ghe)) {
            throw new Exception("Có ghế không hợp lệ, vui lòng chọn lại");
        }
        $dong_ve = [];
        $tong = 0;
        foreach ($ghe_hop_le as $ghe) {
            $dong_ve[] = ['ma_suat_chieu' => $ma_suat, 'ma_ghe' => (int)$ghe['ma_ghe'], 'gia_ve' => (int)$ghe['gia_ve']];
            $tong += (int)$ghe['gia_ve'];
        }

        $ket_qua = $this->voucher->khongDung();
        if ($ma_code !== '') {
            $ket_qua = $this->voucher->kiemTra($ma_code, $tong);
            if (!$ket_qua['hop_le']) {
                throw new Exception($ket_qua['loi']);
            }
        }

        $phai_tra = $tong - $ket_qua['giam'];
        if ($phuong_thuc === 'TIEN_MAT' && (int)$tien_dua < $phai_tra) {
            throw new Exception("Tiền khách đưa chưa đủ (cần " . number_format($phai_tra, 0, ',', '.') . " đ)");
        }

        // Tìm khách theo số điện thoại để tích điểm (không có thì vẫn bán bình thường)
        $khach = $sdt !== '' ? $this->khach_hang->timTheoSdt($sdt) : null;
        $ma_khach = $khach ? (int)$khach['ma_khach_hang'] : null;

        return $this->taoDon($dong_ve, $ket_qua, 'QUAY', $ma_khach, $ma_nhan_vien, $phuong_thuc, 'QUAY-', 5);
    }

    private function taoDon(array $dong_ve, array $ket_qua_voucher, string $kenh_dat, ?int $ma_khach, ?int $ma_nhan_vien,
                            string $phuong_thuc, string $tien_to_ma_gd, int $so_byte_ma_gd): int
    {
        $tong = array_sum(array_column($dong_ve, 'gia_ve'));
        $giam = $ket_qua_voucher['giam'];
        $phai_tra = $tong - $giam;
        $ma_voucher = $ket_qua_voucher['hop_le'] ? (int)$ket_qua_voucher['voucher']['ma_voucher'] : null;

        return $this->csdl->giaoDich(function () use ($dong_ve, $kenh_dat, $ma_khach, $ma_nhan_vien, $phuong_thuc,
                                                      $tien_to_ma_gd, $so_byte_ma_gd, $tong, $giam, $phai_tra, $ma_voucher) {
            // 1) Tạo đơn
            $ma_don = $this->csdl->them("INSERT INTO don_dat_ve (Ma_khach_hang, Ma_nhan_vien, Ma_voucher, Kenh_dat, Ngay_dat, Tong_tien_truoc_giam, Tien_giam, Tong_thanh_toan, Trang_thai)
                                         VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, 'DA_THANH_TOAN')",
                                        [$ma_khach, $ma_nhan_vien, $ma_voucher, $kenh_dat, $tong, $giam, $phai_tra]);

            // 2) Mỗi ghế một dòng vé. Ràng buộc UNIQUE(Ma_suat_chieu, Ma_ghe) báo lỗi nếu ghế vừa bị bán
            foreach ($dong_ve as $dong) {
                $this->ve->them($ma_don, $dong['ma_suat_chieu'], $dong['ma_ghe'], $dong['gia_ve']);
            }

            // 3) Ghi nhận thanh toán
            $this->csdl->chay("INSERT INTO thanh_toan (Ma_don, Phuong_thuc, So_tien, Ma_giao_dich_cong, Trang_thai, Thoi_gian)
                               VALUES (?, ?, ?, ?, 'THANH_CONG', NOW())",
                              [$ma_don, $phuong_thuc, $phai_tra, $tien_to_ma_gd . strtoupper(bin2hex(random_bytes($so_byte_ma_gd)))]);

            // 4) Dùng voucher: tăng số lượt đã dùng (chỉ khi còn lượt)
            if ($ma_voucher !== null && !$this->voucher->tangLuotDung($ma_voucher)) {
                throw new Exception("Voucher vừa hết lượt");
            }

            // 5) Có khách thành viên: tích điểm theo hạng, cộng chi tiêu, xét lại hạng
            if ($ma_khach) {
                $this->khach_hang->tichDiem($ma_khach, $phai_tra);
            }
            return $ma_don;
        });
    }

    // ===== Thanh toán của đơn =====

    public function layThanhToan(int $ma_don): array
    {
        return $this->csdl->layNhieu("SELECT Phuong_thuc, So_tien, Ma_giao_dich_cong, Trang_thai, Thoi_gian
                                      FROM thanh_toan WHERE Ma_don = ? ORDER BY Thoi_gian", [$ma_don]);
    }

    public function layPhuongThucCuoi(int $ma_don): string
    {
        $tt = $this->csdl->layMot("SELECT Phuong_thuc FROM thanh_toan WHERE Ma_don = ? ORDER BY Ma_thanh_toan DESC LIMIT 1", [$ma_don]);
        return $tt['phuong_thuc'] ?? '';
    }

    // ===== Phía quản trị =====

    public function thongKeTongQuan(): array
    {
        return $this->csdl->layMot("SELECT COUNT(*) AS tong,
                                           COALESCE(SUM(Trang_thai = 'DA_THANH_TOAN'), 0) AS da_tt,
                                           COALESCE(SUM(CASE WHEN Trang_thai = 'DA_THANH_TOAN' THEN Tong_thanh_toan END), 0) AS doanh_thu,
                                           COALESCE(SUM(CASE WHEN Trang_thai = 'DA_THANH_TOAN' AND DATE(Ngay_dat) = CURDATE() THEN Tong_thanh_toan END), 0) AS doanh_thu_nay
                                    FROM don_dat_ve");
    }

    public function layMoiNhat(int $so_luong): array
    {
        return $this->csdl->layNhieu("SELECT d.Ma_don, d.Ngay_dat, d.Tong_thanh_toan, d.Trang_thai, k.Ho_ten
                                      FROM don_dat_ve d LEFT JOIN khach_hang k ON k.Ma_khach_hang = d.Ma_khach_hang
                                      ORDER BY d.Ngay_dat DESC, d.Ma_don DESC LIMIT " . (int)$so_luong);
    }

    public function layCacTrangThai(): array
    {
        return $this->csdl->layNhieu("SELECT DISTINCT Trang_thai FROM don_dat_ve WHERE Trang_thai IS NOT NULL ORDER BY Trang_thai");
    }

    public function taoBoLoc(string $tu_khoa, string $trang_thai, string $tu_ngay, string $den_ngay): BoLoc
    {
        $loc = new BoLoc();
        if ($tu_khoa !== '') {
            $loc->them("(d.Ma_don = ? OR k.Ho_ten LIKE ? OR k.Email LIKE ? OR k.So_dien_thoai LIKE ?)",
                       [(int)$tu_khoa, "%$tu_khoa%", "%$tu_khoa%", "%$tu_khoa%"]);
        }
        if ($trang_thai !== '') {
            $loc->them("d.Trang_thai = ?", [$trang_thai]);
        }
        if ($tu_ngay !== '') {
            $loc->them("d.Ngay_dat >= ?", [$tu_ngay . ' 00:00:00']);
        }
        if ($den_ngay !== '') {
            $loc->them("d.Ngay_dat < DATE_ADD(?, INTERVAL 1 DAY)", [$den_ngay]);
        }
        return $loc;
    }

    public function dem(BoLoc $loc): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n " . self::TU_QUAN_TRI . " " . $loc->where(), $loc->thamSo())['n'];
    }

    public function layTrang(BoLoc $loc, int $gioi_han, int $bat_dau): array
    {
        return $this->csdl->layNhieu("SELECT d.Ma_don, d.Ngay_dat, d.Kenh_dat, d.Tien_giam, d.Tong_thanh_toan, d.Trang_thai,
                                             k.Ho_ten, k.Email, k.So_dien_thoai,
                                             (SELECT COUNT(*) FROM ve v WHERE v.Ma_don = d.Ma_don) AS so_ve
                                      " . self::TU_QUAN_TRI . " " . $loc->where() . " ORDER BY d.Ma_don DESC LIMIT " . (int)$gioi_han . " OFFSET " . (int)$bat_dau,
                                     $loc->thamSo());
    }

    public function timChiTiet(int $ma_don): ?array
    {
        return $this->csdl->layMot("SELECT d.*, k.Ho_ten, k.Email, k.So_dien_thoai, vc.Ma_code
                                    FROM don_dat_ve d LEFT JOIN khach_hang k ON k.Ma_khach_hang = d.Ma_khach_hang
                                    LEFT JOIN voucher vc ON vc.Ma_voucher = d.Ma_voucher WHERE d.Ma_don = ?", [$ma_don]);
    }

    public function layGanDayCuaKhach(int $ma_khach, int $so_luong = 5): array
    {
        return $this->csdl->layNhieu("SELECT Ma_don, Ngay_dat, Tong_thanh_toan, Trang_thai FROM don_dat_ve
                                      WHERE Ma_khach_hang = ? ORDER BY Ma_don DESC LIMIT " . (int)$so_luong, [$ma_khach]);
    }

    // Một đơn, chỉ khi nó thuộc về khách này
    public function timCuaKhach(int $ma_don, int $ma_khach): ?array
    {
        return $this->csdl->layMot("SELECT Ma_don, Ngay_dat, Tien_giam, Tong_thanh_toan, Trang_thai FROM don_dat_ve
                                    WHERE Ma_don = ? AND Ma_khach_hang = ?", [$ma_don, $ma_khach]);
    }

    public function demCuaKhach(int $ma_khach): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM don_dat_ve WHERE Ma_khach_hang = ?", [$ma_khach])['n'];
    }

    // Hủy đơn: thu hồi vé (ghế được bán lại), hoàn tiền, trả lại 1 lượt dùng voucher.
    // Điểm tích lũy và tổng chi tiêu của khách không bị thay đổi. Không hủy được thì ném Exception có câu báo lỗi
    public function huy(array $don): void
    {
        $ma_don = (int)$don['ma_don'];
        if ($don['trang_thai'] === 'DA_HUY') {
            throw new Exception("Đơn này đã được hủy trước đó");
        }
        $da_dung = $this->ve->demDaSuDungTrongDon($ma_don);
        if ($da_dung > 0) {
            throw new Exception("Không thể hủy: đơn có $da_dung vé đã được sử dụng");
        }

        $this->csdl->giaoDich(function () use ($ma_don, $don) {
            $this->csdl->chay("UPDATE don_dat_ve SET Trang_thai = 'DA_HUY' WHERE Ma_don = ?", [$ma_don]);
            $this->ve->xoaTheoDon($ma_don);
            $this->csdl->chay("UPDATE thanh_toan SET Trang_thai = 'HOAN_TIEN' WHERE Ma_don = ?", [$ma_don]);
            if ($don['ma_voucher']) {
                $this->voucher->hoanLuot((int)$don['ma_voucher']);
            }
        });
    }

    // ===== Phía nhân viên bán vé =====

    // Số đơn và doanh thu hôm nay của một nhân viên
    public function thongKeBanHomNay(int $ma_nhan_vien): array
    {
        return $this->csdl->layMot("SELECT COUNT(*) AS so_don, COALESCE(SUM(Tong_thanh_toan), 0) AS doanh_thu
                                    FROM don_dat_ve WHERE Ma_nhan_vien = ? AND Trang_thai = 'DA_THANH_TOAN' AND DATE(Ngay_dat) = CURDATE()", [$ma_nhan_vien]);
    }

    // $pham_vi: 'toi' = đơn do mình bán, 'rap' = mọi đơn có vé tại rạp của mình
    public function taoBoLocBan(int $ma_nhan_vien, int $ma_rap, string $pham_vi, string $tu_khoa, string $tu_ngay, string $den_ngay): BoLoc
    {
        $loc = new BoLoc();
        if ($pham_vi === 'toi') {
            $loc->them("d.Ma_nhan_vien = ?", [$ma_nhan_vien]);
        } elseif ($ma_rap > 0) {
            $loc->them("EXISTS (SELECT 1 FROM ve v2 JOIN suat_chieu sc2 ON sc2.Ma_suat_chieu = v2.Ma_suat_chieu
                                JOIN phong_chieu ph2 ON ph2.Ma_phong = sc2.Ma_phong WHERE v2.Ma_don = d.Ma_don AND ph2.Ma_rap = ?)", [$ma_rap]);
        }
        if ($tu_khoa !== '') {
            $loc->them("(d.Ma_don = ? OR k.Ho_ten LIKE ? OR k.So_dien_thoai LIKE ?)", [(int)$tu_khoa, "%$tu_khoa%", "%$tu_khoa%"]);
        }
        if ($tu_ngay !== '') {
            $loc->them("d.Ngay_dat >= ?", [$tu_ngay . ' 00:00:00']);
        }
        if ($den_ngay !== '') {
            $loc->them("d.Ngay_dat < DATE_ADD(?, INTERVAL 1 DAY)", [$den_ngay]);
        }
        return $loc;
    }

    // Trả về ['n' => số đơn, 'tong_tien' => tổng tiền đã thu]
    public function thongKeBan(BoLoc $loc): array
    {
        return $this->csdl->layMot("SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN d.Trang_thai = 'DA_THANH_TOAN' THEN d.Tong_thanh_toan END), 0) AS tong_tien "
                                   . self::TU_NHAN_VIEN . " " . $loc->where(), $loc->thamSo());
    }

    public function layTrangBan(BoLoc $loc, int $gioi_han, int $bat_dau): array
    {
        return $this->csdl->layNhieu("SELECT d.Ma_don, d.Ngay_dat, d.Kenh_dat, d.Tong_thanh_toan, d.Trang_thai, k.Ho_ten, k.So_dien_thoai, nv.Ho_ten AS ten_nv,
                                             (SELECT COUNT(*) FROM ve v WHERE v.Ma_don = d.Ma_don) AS so_ve
                                      " . self::TU_NHAN_VIEN . " " . $loc->where() . " ORDER BY d.Ma_don DESC LIMIT " . (int)$gioi_han . " OFFSET " . (int)$bat_dau,
                                     $loc->thamSo());
    }

    // Đơn để xem / in vé: do nhân viên này bán, hoặc có vé của suất chiếu tại rạp của nhân viên
    public function timDeInVe(int $ma_don, int $ma_nhan_vien, int $ma_rap): ?array
    {
        $tham_so = [$ma_don, $ma_nhan_vien];
        $loc_rap = "";
        if ($ma_rap > 0) {
            $loc_rap = " AND ph2.Ma_rap = ?";
            $tham_so[] = $ma_rap;
        }
        return $this->csdl->layMot("SELECT d.*, k.Ho_ten, k.So_dien_thoai, vc.Ma_code, nv.Ho_ten AS ten_nv
                                    FROM don_dat_ve d LEFT JOIN khach_hang k ON k.Ma_khach_hang = d.Ma_khach_hang
                                    LEFT JOIN voucher vc ON vc.Ma_voucher = d.Ma_voucher
                                    LEFT JOIN nhan_vien nv ON nv.Ma_nhan_vien = d.Ma_nhan_vien
                                    WHERE d.Ma_don = ? AND (d.Ma_nhan_vien = ? OR EXISTS (
                                          SELECT 1 FROM ve v2 JOIN suat_chieu sc2 ON sc2.Ma_suat_chieu = v2.Ma_suat_chieu
                                          JOIN phong_chieu ph2 ON ph2.Ma_phong = sc2.Ma_phong WHERE v2.Ma_don = d.Ma_don $loc_rap))", $tham_so);
    }
}
