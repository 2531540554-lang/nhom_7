<?php

class Phim
{
    private CoSoDuLieu $csdl;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
    }

    
    public static function linkNhungYoutube(?string $url): string
    {
        $url = trim((string)$url);
        if ($url === '') {
            return '';
        }
        if (stripos($url, '<iframe') !== false) {                 // nếu dán cả mã iframe thì lấy phần src
            if (!preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $url, $kq)) {
                return '';
            }
            $url = html_entity_decode($kq[1]);
        }
        if (strpos($url, '//') === 0) {
            $url = 'https:' . $url;
        }

        $phan = parse_url($url);
        if (!$phan || !isset($phan['host'])) {
            return '';
        }
        $may_chu = strtolower($phan['host']);
        $duong_dan = $phan['path'] ?? '';
        $ma_video = null;

        if ($may_chu === 'youtu.be' || $may_chu === 'www.youtu.be') {
            $ma_video = trim($duong_dan, '/');
        } elseif (in_array($may_chu, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            if ($duong_dan === '/watch') {
                parse_str($phan['query'] ?? '', $tham_so);
                $ma_video = $tham_so['v'] ?? null;
            } elseif (preg_match('~^/(embed|shorts|live)/([^/?]+)~', $duong_dan, $kq)) {
                $ma_video = $kq[2];
            }
        }
        return is_string($ma_video) && preg_match('/^[A-Za-z0-9_-]{11}$/', $ma_video)
            ? 'https://www.youtube-nocookie.com/embed/' . $ma_video : '';
    }

    // ===== Phía khách =====

    public function layTheoTrangThai(string $trang_thai): array
    {
        return $this->themCoTrailer($this->csdl->layNhieu(
            "SELECT Ma_phim, Ten_phim, Poster, Trailer, Do_tuoi, Thoi_luong
             FROM phim WHERE Trang_thai = ? ORDER BY Ngay_khoi_chieu DESC", [$trang_thai]));
    }

    // $ma_the_loai = 0 nghĩa là tất cả thể loại
    public function timKiem(string $trang_thai, int $ma_the_loai, string $tu_khoa): array
    {
        $loc = (new BoLoc())->them("Trang_thai = ?", [$trang_thai]);
        if ($tu_khoa !== '') {
            $loc->them("Ten_phim LIKE ?", ["%$tu_khoa%"]);
        }
        if ($ma_the_loai > 0) {
            $loc->them("EXISTS (SELECT 1 FROM phim_the_loai ptl WHERE ptl.Ma_phim = p.Ma_phim AND ptl.Ma_the_loai = ?)", [$ma_the_loai]);
        }
        return $this->themCoTrailer($this->csdl->layNhieu(
            "SELECT Ma_phim, Ten_phim, Poster, Trailer, Do_tuoi, Thoi_luong FROM phim p " . $loc->where() . " ORDER BY Ngay_khoi_chieu DESC",
            $loc->thamSo()));
    }

    public function timTheoId(int $ma_phim): ?array
    {
        return $this->csdl->layMot("SELECT * FROM phim WHERE Ma_phim = ?", [$ma_phim]);
    }

    // Danh sách tên thể loại của một phim
    public function layTenTheLoai(int $ma_phim): array
    {
        $ds = $this->csdl->layNhieu("SELECT tl.Ten_the_loai FROM phim_the_loai ptl
                                     JOIN the_loai tl ON tl.Ma_the_loai = ptl.Ma_the_loai WHERE ptl.Ma_phim = ?", [$ma_phim]);
        return array_column($ds, 'ten_the_loai');
    }

    // Thêm cột co_trailer (true / false) cho từng phim để giao diện biết có hiện nút Trailer không
    private function themCoTrailer(array $ds): array
    {
        foreach ($ds as $i => $phim) {
            $ds[$i]['co_trailer'] = self::linkNhungYoutube($phim['trailer']) !== '';
        }
        return $ds;
    }

    // ===== Đánh giá =====

    // Trả về điểm trung bình (diem_tb) và số lượt đánh giá (so_luot)
    public function layDiemDanhGia(int $ma_phim): array
    {
        return $this->csdl->layMot("SELECT AVG(So_sao) AS diem_tb, COUNT(*) AS so_luot FROM danh_gia WHERE Ma_phim = ?", [$ma_phim]);
    }

    public function layDanhGia(int $ma_phim, int $so_luong = 10): array
    {
        return $this->csdl->layNhieu("SELECT kh.Ho_ten, dg.So_sao, dg.Noi_dung, dg.Ngay_danh_gia
                                      FROM danh_gia dg JOIN khach_hang kh ON kh.Ma_khach_hang = dg.Ma_khach_hang
                                      WHERE dg.Ma_phim = ? ORDER BY dg.Ngay_danh_gia DESC LIMIT " . (int)$so_luong, [$ma_phim]);
    }

    public function demDanhGiaCuaKhach(int $ma_khach): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM danh_gia WHERE Ma_khach_hang = ?", [$ma_khach])['n'];
    }

    // ===== Phía quản trị =====

    public function taoBoLoc(string $tu_khoa, string $trang_thai, int $ma_the_loai): BoLoc
    {
        $loc = new BoLoc();
        if ($tu_khoa !== '') {
            $loc->them("p.Ten_phim LIKE ?", ["%$tu_khoa%"]);
        }
        if ($trang_thai !== '') {
            $loc->them("p.Trang_thai = ?", [$trang_thai]);
        }
        if ($ma_the_loai > 0) {
            $loc->them("EXISTS (SELECT 1 FROM phim_the_loai x WHERE x.Ma_phim = p.Ma_phim AND x.Ma_the_loai = ?)", [$ma_the_loai]);
        }
        return $loc;
    }

    public function dem(BoLoc $loc): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM phim p " . $loc->where(), $loc->thamSo())['n'];
    }

    public function layTrang(BoLoc $loc, int $gioi_han, int $bat_dau): array
    {
        return $this->csdl->layNhieu(
            "SELECT p.Ma_phim, p.Ten_phim, p.Poster, p.Thoi_luong, p.Do_tuoi, p.Ngay_khoi_chieu, p.Trang_thai,
                    (SELECT GROUP_CONCAT(t.Ten_the_loai ORDER BY t.Ten_the_loai SEPARATOR ', ')
                       FROM phim_the_loai ptl JOIN the_loai t ON t.Ma_the_loai = ptl.Ma_the_loai
                      WHERE ptl.Ma_phim = p.Ma_phim) AS the_loai
             FROM phim p " . $loc->where() . " ORDER BY p.Ma_phim DESC LIMIT " . (int)$gioi_han . " OFFSET " . (int)$bat_dau,
            $loc->thamSo());
    }

    // Số phim: tổng / đang chiếu / sắp chiếu
    public function thongKe(): array
    {
        return $this->csdl->layMot("SELECT COUNT(*) AS tong, COALESCE(SUM(Trang_thai = 'DANG_CHIEU'), 0) AS dang,
                                           COALESCE(SUM(Trang_thai = 'SAP_CHIEU'), 0) AS sap FROM phim");
    }

    // Phim bán chạy nhất: nhiều vé nhất
    public function layBanChay(int $so_luong = 5): array
    {
        return $this->csdl->layNhieu("SELECT p.Ten_phim, COUNT(v.Ma_ve) AS so_ve, SUM(v.Gia_ve) AS doanh_thu
                                      FROM ve v JOIN suat_chieu sc ON sc.Ma_suat_chieu = v.Ma_suat_chieu
                                      JOIN phim p ON p.Ma_phim = sc.Ma_phim
                                      GROUP BY p.Ma_phim, p.Ten_phim ORDER BY so_ve DESC LIMIT " . (int)$so_luong);
    }

    public function demSuatChieu(int $ma_phim): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM suat_chieu WHERE Ma_phim = ?", [$ma_phim])['n'];
    }

    public function layMaTheLoai(int $ma_phim): array
    {
        $ds = $this->csdl->layNhieu("SELECT Ma_the_loai FROM phim_the_loai WHERE Ma_phim = ?", [$ma_phim]);
        return array_map('intval', array_column($ds, 'ma_the_loai'));
    }

    // Xóa phim cùng đánh giá và liên kết thể loại: làm trọn cả cụm hoặc không làm gì
    public function xoa(int $ma_phim): void
    {
        $this->csdl->giaoDich(function () use ($ma_phim) {
            $this->csdl->chay("DELETE FROM danh_gia WHERE Ma_phim = ?", [$ma_phim]);
            $this->csdl->chay("DELETE FROM phim_the_loai WHERE Ma_phim = ?", [$ma_phim]);
            $this->csdl->chay("DELETE FROM phim WHERE Ma_phim = ?", [$ma_phim]);
        });
    }

    // Thêm mới ($ma_phim = 0) hoặc cập nhật phim, rồi ghi lại danh sách thể loại. Trả về mã phim
    public function luu(int $ma_phim, array $f, array $ma_the_loai): int
    {
        return $this->csdl->giaoDich(function () use ($ma_phim, $f, $ma_the_loai) {
            $gia_tri = [$f['ten_phim'], $f['mo_ta'] ?: null, (int)$f['thoi_luong'], $f['ngay_khoi_chieu'], $f['do_tuoi'],
                        $f['ngon_ngu'] ?: null, $f['quoc_gia'] ?: null, $f['dao_dien'] ?: null, $f['dien_vien'] ?: null,
                        $f['poster'] ?: null, $f['trailer'] ?: null, $f['trang_thai']];
            if ($ma_phim) {
                $this->csdl->chay("UPDATE phim SET Ten_phim = ?, Mo_ta = ?, Thoi_luong = ?, Ngay_khoi_chieu = ?, Do_tuoi = ?, Ngon_ngu = ?,
                                   Quoc_gia = ?, Dao_dien = ?, Dien_vien = ?, Poster = ?, Trailer = ?, Trang_thai = ? WHERE Ma_phim = ?",
                                  array_merge($gia_tri, [$ma_phim]));
            } else {
                $ma_phim = $this->csdl->them("INSERT INTO phim (Ten_phim, Mo_ta, Thoi_luong, Ngay_khoi_chieu, Do_tuoi, Ngon_ngu, Quoc_gia, Dao_dien, Dien_vien, Poster, Trailer, Trang_thai)
                                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", $gia_tri);
            }
            // Thể loại: xóa hết rồi thêm lại theo các ô đã tick
            $this->csdl->chay("DELETE FROM phim_the_loai WHERE Ma_phim = ?", [$ma_phim]);
            foreach (array_unique($ma_the_loai) as $ma) {
                $this->csdl->chay("INSERT INTO phim_the_loai (Ma_phim, Ma_the_loai) VALUES (?, ?)", [$ma_phim, $ma]);
            }
            return $ma_phim;
        });
    }
}
