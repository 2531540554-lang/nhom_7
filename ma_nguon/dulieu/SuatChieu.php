<?php


class SuatChieu
{
    private CoSoDuLieu $csdl;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
    }

    public function layTheoRap(int $ma_phim): array
    {
        $ds = $this->csdl->layNhieu("SELECT r.Ten_rap, r.Dia_chi, sc.Ma_suat_chieu, sc.Thoi_gian_bat_dau, ph.Ten_phong, ph.Loai_phong, sc.Gia_co_ban
                                     FROM suat_chieu sc JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong
                                     JOIN rap_chieu r ON r.Ma_rap = ph.Ma_rap
                                     WHERE sc.Ma_phim = ? AND sc.Trang_thai = 'MO_BAN' AND sc.Thoi_gian_bat_dau > NOW()
                                     ORDER BY r.Ten_rap, sc.Thoi_gian_bat_dau", [$ma_phim]);
        $theo_rap = [];
        foreach ($ds as $suat) {
            $theo_rap[$suat['ten_rap']]['ten_rap'] = $suat['ten_rap'];
            $theo_rap[$suat['ten_rap']]['dia_chi'] = $suat['dia_chi'];
            $theo_rap[$suat['ten_rap']]['suat'][] = $suat;
        }
        return array_values($theo_rap);
    }

    public function layThongTin(int $ma_suat): ?array
    {
        return $this->csdl->layMot("SELECT sc.Ma_suat_chieu, sc.Thoi_gian_bat_dau, p.Ten_phim, ph.Ten_phong, r.Ten_rap
                                    FROM suat_chieu sc JOIN phim p ON p.Ma_phim = sc.Ma_phim
                                    JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong JOIN rap_chieu r ON r.Ma_rap = ph.Ma_rap
                                    WHERE sc.Ma_suat_chieu = ?", [$ma_suat]);
    }

    // Sơ đồ ghế của suất chiếu. da_ban = 1 nếu ghế đã có vé hoặc ghế không dùng được
    public function laySoDoGhe(int $ma_suat): array
    {
        return $this->csdl->layNhieu("SELECT g.Ma_ghe, g.Hang_ghe, g.So_ghe, lg.Ten_loai, sc.Gia_co_ban + lg.Phu_thu AS gia_ve,
                                             CASE WHEN v.Ma_ve IS NOT NULL OR g.Tinh_trang <> 'HOAT_DONG' THEN 1 ELSE 0 END AS da_ban
                                      FROM suat_chieu sc JOIN ghe g ON g.Ma_phong = sc.Ma_phong
                                      JOIN loai_ghe lg ON lg.Ma_loai_ghe = g.Ma_loai_ghe
                                      LEFT JOIN ve v ON v.Ma_suat_chieu = sc.Ma_suat_chieu AND v.Ma_ghe = g.Ma_ghe
                                      WHERE sc.Ma_suat_chieu = ? ORDER BY g.Hang_ghe, g.So_ghe", [$ma_suat]);
    }

    // Trong các ghế khách tick, chỉ giữ ghế còn trống và suất còn mở bán. Trả về danh sách mã ghế
    public function layMaGheConTrong(int $ma_suat, array $ds_ghe): array
    {
        $ds = $this->csdl->layNhieu("SELECT g.Ma_ghe FROM suat_chieu sc JOIN ghe g ON g.Ma_phong = sc.Ma_phong
                                     LEFT JOIN ve v ON v.Ma_suat_chieu = sc.Ma_suat_chieu AND v.Ma_ghe = g.Ma_ghe
                                     WHERE sc.Ma_suat_chieu = ? AND sc.Trang_thai = 'MO_BAN' AND g.Tinh_trang = 'HOAT_DONG'
                                       AND v.Ma_ve IS NULL AND g.Ma_ghe IN (" . $this->dsSoDeDungTrongIn($ds_ghe) . ")", [$ma_suat]);
        return array_map('intval', array_column($ds, 'ma_ghe'));
    }

    // Thông tin các ghế trong giỏ: chỉ giữ suất còn mở bán và ghế còn dùng được
    public function layGheTrongGio(int $ma_suat, array $ds_ghe): array
    {
        return $this->csdl->layNhieu("SELECT g.Ma_ghe, g.Hang_ghe, g.So_ghe, lg.Ten_loai, sc.Gia_co_ban + lg.Phu_thu AS gia_ve,
                                             sc.Ma_suat_chieu, sc.Thoi_gian_bat_dau, p.Ma_phim, p.Ten_phim, p.Poster, p.Do_tuoi, p.Thoi_luong,
                                             r.Ten_rap, r.Dia_chi, ph.Ten_phong, ph.Loai_phong
                                      FROM suat_chieu sc JOIN ghe g ON g.Ma_phong = sc.Ma_phong
                                      JOIN loai_ghe lg ON lg.Ma_loai_ghe = g.Ma_loai_ghe
                                      JOIN phim p ON p.Ma_phim = sc.Ma_phim JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong
                                      JOIN rap_chieu r ON r.Ma_rap = ph.Ma_rap
                                      WHERE sc.Ma_suat_chieu = ? AND sc.Trang_thai = 'MO_BAN' AND g.Tinh_trang = 'HOAT_DONG'
                                        AND g.Ma_ghe IN (" . $this->dsSoDeDungTrongIn($ds_ghe) . ")
                                      ORDER BY g.Hang_ghe, g.So_ghe", [$ma_suat]);
    }

    // ===== Quầy vé (nhân viên) =====

    // Các suất chiếu hôm nay. $ma_rap = 0 nghĩa là không giới hạn rạp
    public function layHomNay(int $ma_rap): array
    {
        $loc = (new BoLoc())->them("sc.Trang_thai = 'MO_BAN'")->them("DATE(sc.Thoi_gian_bat_dau) = CURDATE()");
        $this->gioiHanRap($loc, $ma_rap);
        return $this->laySuatKemTinhTrangGhe($loc);
    }

    // Các suất chiếu của một ngày (lọc thêm theo tên phim)
    public function layTheoNgay(string $ngay, string $tu_khoa, int $ma_rap): array
    {
        $loc = (new BoLoc())->them("sc.Trang_thai = 'MO_BAN'")->them("DATE(sc.Thoi_gian_bat_dau) = ?", [$ngay]);
        $this->gioiHanRap($loc, $ma_rap);
        if ($tu_khoa !== '') {
            $loc->them("p.Ten_phim LIKE ?", ["%$tu_khoa%"]);
        }
        return $this->laySuatKemTinhTrangGhe($loc);
    }

    // Suất chiếu để bán vé: phải đang mở bán, chưa chiếu quá 15 phút, và thuộc rạp của nhân viên
    public function layDeBanVe(int $ma_suat, int $ma_rap): ?array
    {
        $loc = (new BoLoc())
            ->them("sc.Ma_suat_chieu = ?", [$ma_suat])
            ->them("sc.Trang_thai = 'MO_BAN'")
            ->them("sc.Thoi_gian_bat_dau > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
        $this->gioiHanRap($loc, $ma_rap);
        return $this->csdl->layMot("SELECT sc.Ma_suat_chieu, sc.Thoi_gian_bat_dau, sc.Gia_co_ban, p.Ten_phim, p.Do_tuoi, ph.Ten_phong, r.Ten_rap
                                    FROM suat_chieu sc JOIN phim p ON p.Ma_phim = sc.Ma_phim
                                    JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong JOIN rap_chieu r ON r.Ma_rap = ph.Ma_rap
                                    " . $loc->where(), $loc->thamSo());
    }

    // Giá vé của các ghế đã chọn, luôn lấy lại từ CSDL (không tin dữ liệu từ trình duyệt)
    public function layGiaGhe(int $ma_suat, array $ds_ghe): array
    {
        return $this->csdl->layNhieu("SELECT g.Ma_ghe, sc.Gia_co_ban + lg.Phu_thu AS gia_ve
                                      FROM suat_chieu sc JOIN ghe g ON g.Ma_phong = sc.Ma_phong
                                      JOIN loai_ghe lg ON lg.Ma_loai_ghe = g.Ma_loai_ghe
                                      WHERE sc.Ma_suat_chieu = ? AND g.Tinh_trang = 'HOAT_DONG'
                                        AND g.Ma_ghe IN (" . $this->dsSoDeDungTrongIn($ds_ghe) . ")", [$ma_suat]);
    }

    // ===== Hàm phụ =====

    // Danh sách suất chiếu kèm số ghế còn trống và 3 cờ trạng thái: da_chieu / het_ve / con_ve
    private function laySuatKemTinhTrangGhe(BoLoc $loc): array
    {
        $ds = $this->csdl->layNhieu(
            "SELECT sc.Ma_suat_chieu, sc.Thoi_gian_bat_dau, sc.Gia_co_ban, p.Ten_phim, p.Do_tuoi, p.Thoi_luong,
                    ph.Ten_phong, ph.Loai_phong, r.Ten_rap,
                    (SELECT COUNT(*) FROM ghe g WHERE g.Ma_phong = sc.Ma_phong AND g.Tinh_trang = 'HOAT_DONG') AS tong_ghe,
                    (SELECT COUNT(*) FROM ve v WHERE v.Ma_suat_chieu = sc.Ma_suat_chieu) AS da_ban,
                    (sc.Thoi_gian_bat_dau > DATE_SUB(NOW(), INTERVAL 15 MINUTE)) AS con_ban
             FROM suat_chieu sc JOIN phim p ON p.Ma_phim = sc.Ma_phim
             JOIN phong_chieu ph ON ph.Ma_phong = sc.Ma_phong JOIN rap_chieu r ON r.Ma_rap = ph.Ma_rap
             " . $loc->where() . " ORDER BY sc.Thoi_gian_bat_dau, p.Ten_phim", $loc->thamSo());

        foreach ($ds as $i => $suat) {
            $con_trong = $suat['tong_ghe'] - $suat['da_ban'];
            $ds[$i]['con_trong'] = $con_trong;
            $ds[$i]['da_chieu'] = !$suat['con_ban'];
            $ds[$i]['het_ve'] = $suat['con_ban'] && $con_trong <= 0;
            $ds[$i]['con_ve'] = $suat['con_ban'] && $con_trong > 0;
        }
        return $ds;
    }

    // Nhân viên chỉ thao tác trong rạp của mình ($ma_rap = 0: không giới hạn)
    private function gioiHanRap(BoLoc $loc, int $ma_rap): void
    {
        if ($ma_rap > 0) {
            $loc->them("ph.Ma_rap = ?", [$ma_rap]);
        }
    }

    // Đổi mảng mã (số) thành chuỗi "1,2,3" để dùng trong IN (...). Chỉ chứa số nguyên nên an toàn. Mảng rỗng -> "NULL"
    private function dsSoDeDungTrongIn(array $ds): string
    {
        return $ds ? implode(',', array_map('intval', $ds)) : 'NULL';
    }
}
