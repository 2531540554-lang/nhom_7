<?php

// Vé xem phim: tạo vé, vé của một đơn, soát vé tại cửa phòng chiếu
class Ve
{
    private CoSoDuLieu $csdl;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
    }

    public function them(int $ma_don, int $ma_suat, int $ma_ghe, int $gia_ve): void
    {
        $this->csdl->chay("INSERT INTO ve (Ma_don, Ma_suat_chieu, Ma_ghe, Ma_QR, Gia_ve, Trang_thai) VALUES (?, ?, ?, ?, ?, 'CHUA_DUNG')",
                          [$ma_don, $ma_suat, $ma_ghe, strtoupper(bin2hex(random_bytes(16))), $gia_ve]);
    }

    public function xoaTheoDon(int $ma_don): void
    {
        $this->csdl->chay("DELETE FROM ve WHERE Ma_don = ?", [$ma_don]);   // thu hồi vé để ghế được bán lại
    }

    public function dem(): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM ve")['n'];
    }

    public function demDaSuDungTrongDon(int $ma_don): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM ve WHERE Ma_don = ? AND Trang_thai <> 'CHUA_DUNG'", [$ma_don])['n'];
    }

    // Các vé của một đơn, kèm ghế hiển thị sẵn (ten_ghe = hàng + số, ví dụ A5)
    public function layTheoDon(int $ma_don): array
    {
        $ds = $this->csdl->layNhieu("SELECT v.Ma_ve, v.Ma_QR, v.Gia_ve, v.Trang_thai, g.Hang_ghe, g.So_ghe, lg.Ten_loai,
                                            sc.Thoi_gian_bat_dau, p.Ten_phim, p.Do_tuoi, r.Ten_rap, ph.Ten_phong
                                     FROM ve v JOIN ghe g ON g.Ma_ghe = v.Ma_ghe
                                     JOIN loai_ghe lg ON lg.Ma_loai_ghe = g.Ma_loai_ghe
                                     JOIN suat_chieu sc ON sc.Ma_suat_chieu = v.Ma_suat_chieu
                                     JOIN phim p ON p.Ma_phim = sc.Ma_phim
                                     JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong
                                     JOIN rap_chieu r ON r.Ma_rap = ph.Ma_rap
                                     WHERE v.Ma_don = ? ORDER BY sc.Thoi_gian_bat_dau, g.Hang_ghe, g.So_ghe", [$ma_don]);
        foreach ($ds as $i => $ve) {
            $ds[$i]['ten_ghe'] = $ve['hang_ghe'] . $ve['so_ghe'];
        }
        return $ds;
    }

    // ===== Thống kê của khách =====

    public function demCuaKhach(int $ma_khach): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM ve v JOIN don_dat_ve d ON d.Ma_don = v.Ma_don WHERE d.Ma_khach_hang = ?", [$ma_khach])['n'];
    }

    // Phim đã xem = phim có suất chiếu đã kết thúc mà khách có vé
    public function demPhimDaXem(int $ma_khach): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(DISTINCT sc.Ma_phim) AS n FROM ve v JOIN don_dat_ve d ON d.Ma_don = v.Ma_don
                                         JOIN suat_chieu sc ON sc.Ma_suat_chieu = v.Ma_suat_chieu
                                         WHERE d.Ma_khach_hang = ? AND sc.Thoi_gian_ket_thuc < NOW()", [$ma_khach])['n'];
    }

    // ===== Soát vé (nhân viên) =====

    // Tìm vé theo mã QR (chuỗi dài) hoặc số thứ tự vé; $ma_rap > 0 thì chỉ tìm trong rạp đó
    public function timTheoMa(string $ma, int $ma_rap): ?array
    {
        $tham_so = [$ma, ctype_digit($ma) ? (int)$ma : 0];   // chỉ coi là số vé khi nhập toàn chữ số (tránh nhầm với mã QR dạng hex)
        $loc_rap = "";
        if ($ma_rap > 0) {
            $loc_rap = " AND ph.Ma_rap = ?";
            $tham_so[] = $ma_rap;
        }
        $ve = $this->csdl->layMot("SELECT v.Ma_ve, v.Ma_QR, v.Gia_ve, v.Trang_thai, v.Thoi_gian_soat, g.Hang_ghe, g.So_ghe, lg.Ten_loai,
                                          sc.Thoi_gian_bat_dau, p.Ten_phim, p.Do_tuoi, r.Ten_rap, ph.Ten_phong, nv.Ho_ten AS ten_nv_soat,
                                          (NOW() BETWEEN DATE_SUB(sc.Thoi_gian_bat_dau, INTERVAL 60 MINUTE)
                                                     AND COALESCE(sc.Thoi_gian_ket_thuc, DATE_ADD(sc.Thoi_gian_bat_dau, INTERVAL 3 HOUR))) AS trong_gio
                                   FROM ve v JOIN ghe g ON g.Ma_ghe = v.Ma_ghe
                                   JOIN loai_ghe lg ON lg.Ma_loai_ghe = g.Ma_loai_ghe
                                   JOIN suat_chieu sc ON sc.Ma_suat_chieu = v.Ma_suat_chieu
                                   JOIN phim p ON p.Ma_phim = sc.Ma_phim
                                   JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong JOIN rap_chieu r ON r.Ma_rap = ph.Ma_rap
                                   LEFT JOIN nhan_vien nv ON nv.Ma_nhan_vien = v.Ma_nhan_vien_soat
                                   WHERE (v.Ma_QR = ? OR v.Ma_ve = ?) $loc_rap", $tham_so);
        if ($ve) {
            $ve['ten_ghe'] = $ve['hang_ghe'] . $ve['so_ghe'];
        }
        return $ve;
    }

    // Đổi vé sang "Đã dùng". Điều kiện Trang_thai = 'CHUA_DUNG' đảm bảo mỗi vé chỉ soát được 1 lần.
    // Trả về false nếu vé đã được soát trước đó
    public function xacNhanSoat(int $ma_ve, int $ma_nhan_vien): bool
    {
        return $this->csdl->chay("UPDATE ve SET Trang_thai = 'DA_DUNG', Ma_nhan_vien_soat = ?, Thoi_gian_soat = NOW()
                                  WHERE Ma_ve = ? AND Trang_thai = 'CHUA_DUNG'", [$ma_nhan_vien, $ma_ve]) > 0;
    }

    public function laySoatGanDay(int $ma_nhan_vien, int $so_luong = 10): array
    {
        $ds = $this->csdl->layNhieu("SELECT v.Ma_ve, v.Thoi_gian_soat, g.Hang_ghe, g.So_ghe, p.Ten_phim, sc.Thoi_gian_bat_dau, ph.Ten_phong
                                     FROM ve v JOIN ghe g ON g.Ma_ghe = v.Ma_ghe JOIN suat_chieu sc ON sc.Ma_suat_chieu = v.Ma_suat_chieu
                                     JOIN phim p ON p.Ma_phim = sc.Ma_phim JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong
                                     WHERE v.Ma_nhan_vien_soat = ? ORDER BY v.Thoi_gian_soat DESC LIMIT " . (int)$so_luong, [$ma_nhan_vien]);
        foreach ($ds as $i => $ve) {
            $ds[$i]['ten_ghe'] = $ve['hang_ghe'] . $ve['so_ghe'];
        }
        return $ds;
    }

    public function demBanHomNay(int $ma_nhan_vien): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM ve v JOIN don_dat_ve d ON d.Ma_don = v.Ma_don
                                         WHERE d.Ma_nhan_vien = ? AND DATE(d.Ngay_dat) = CURDATE()", [$ma_nhan_vien])['n'];
    }

    public function demSoatHomNay(int $ma_nhan_vien): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM ve WHERE Ma_nhan_vien_soat = ? AND DATE(Thoi_gian_soat) = CURDATE()", [$ma_nhan_vien])['n'];
    }
}
