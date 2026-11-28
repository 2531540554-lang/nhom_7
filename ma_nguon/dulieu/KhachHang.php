<?php

// Khách hàng (tài khoản thành viên) và hạng thành viên
class KhachHang
{
    private CoSoDuLieu $csdl;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
    }

    // ===== Đăng nhập / đăng ký =====

    // Tìm theo email hoặc số điện thoại
    public function timTheoTaiKhoan(string $tai_khoan): ?array
    {
        return $this->csdl->layMot("SELECT Ma_khach_hang, Ho_ten, Mat_khau_ma_hoa FROM khach_hang WHERE Email = ? OR So_dien_thoai = ?",
                                   [$tai_khoan, $tai_khoan]);
    }

    public function daTonTai(string $email, string $sdt): bool
    {
        return (bool)$this->csdl->layMot("SELECT 1 AS x FROM khach_hang WHERE Email = ? OR So_dien_thoai = ?", [$email, $sdt]);
    }

    // Khách mới luôn bắt đầu ở hạng thấp nhất
    public function dangKy(string $ho_ten, string $email, string $sdt, string $mat_khau, string $ngay_sinh, string $khu_vuc): void
    {
        $this->csdl->chay("INSERT INTO khach_hang (Ho_ten, Email, So_dien_thoai, Mat_khau_ma_hoa, Ngay_sinh, Khu_vuc, Diem_tich_luy, Tong_chi_tieu, Ma_hang)
                           VALUES (?, ?, ?, ?, ?, ?, 0, 0, (SELECT Ma_hang FROM hang_thanh_vien ORDER BY Chi_tieu_toi_thieu ASC LIMIT 1))",
                          [$ho_ten, $email, $sdt, password_hash($mat_khau, PASSWORD_DEFAULT), $ngay_sinh, $khu_vuc]);
    }

    // ===== Hồ sơ khách =====

    public function timTheoId(int $ma_khach): ?array
    {
        return $this->csdl->layMot("SELECT * FROM khach_hang WHERE Ma_khach_hang = ?", [$ma_khach]);
    }

    public function timTheoSdt(string $sdt): ?array
    {
        return $this->csdl->layMot("SELECT Ma_khach_hang FROM khach_hang WHERE So_dien_thoai = ?", [$sdt]);
    }

    // Hồ sơ kèm tên hạng thành viên
    public function layHoSo(int $ma_khach): ?array
    {
        return $this->csdl->layMot("SELECT k.*, h.Ten_hang FROM khach_hang k
                                    LEFT JOIN hang_thanh_vien h ON h.Ma_hang = k.Ma_hang WHERE k.Ma_khach_hang = ?", [$ma_khach]);
    }

    public function capNhatHoSo(int $ma_khach, string $ho_ten, ?string $ngay_sinh, ?string $khu_vuc): void
    {
        $this->csdl->chay("UPDATE khach_hang SET Ho_ten = ?, Ngay_sinh = ?, Khu_vuc = ? WHERE Ma_khach_hang = ?", [$ho_ten, $ngay_sinh, $khu_vuc, $ma_khach]);
    }

    public function capNhatAnhDaiDien(int $ma_khach, string $duong_dan): void
    {
        $this->csdl->chay("UPDATE khach_hang SET Anh_dai_dien = ? WHERE Ma_khach_hang = ?", [$duong_dan, $ma_khach]);
    }

    // ===== Hạng thành viên =====

    public function layCacHang(): array
    {
        return $this->csdl->layNhieu("SELECT Ma_hang, Ten_hang FROM hang_thanh_vien ORDER BY Chi_tieu_toi_thieu");
    }

    // Hạng kế tiếp mà khách có thể lên với mức chi tiêu hiện tại (null nếu đã cao nhất)
    public function layHangTiepTheo(int|float|string $chi_tieu_hien_tai): ?array
    {
        return $this->csdl->layMot("SELECT Ten_hang, Chi_tieu_toi_thieu FROM hang_thanh_vien
                                    WHERE Chi_tieu_toi_thieu > ? ORDER BY Chi_tieu_toi_thieu LIMIT 1", [$chi_tieu_hien_tai]);
    }

    // Cộng chi tiêu, cộng điểm theo tỉ lệ của hạng hiện tại, rồi xét lại hạng. Gọi bên trong giao dịch mua vé
    public function tichDiem(int $ma_khach, int $so_tien): void
    {
        $hang = $this->csdl->layMot("SELECT h.Ti_le_tich_diem FROM khach_hang k JOIN hang_thanh_vien h ON h.Ma_hang = k.Ma_hang WHERE k.Ma_khach_hang = ?", [$ma_khach]);
        $diem = (int)floor($so_tien * ($hang['ti_le_tich_diem'] ?? 0) / 10000);
        $this->csdl->chay("UPDATE khach_hang SET Tong_chi_tieu = Tong_chi_tieu + ?, Diem_tich_luy = Diem_tich_luy + ? WHERE Ma_khach_hang = ?",
                          [$so_tien, $diem, $ma_khach]);
        $this->csdl->chay("UPDATE khach_hang k SET k.Ma_hang = (SELECT h.Ma_hang FROM hang_thanh_vien h
                           WHERE h.Chi_tieu_toi_thieu <= k.Tong_chi_tieu ORDER BY h.Chi_tieu_toi_thieu DESC LIMIT 1)
                           WHERE k.Ma_khach_hang = ?", [$ma_khach]);
    }

    // ===== Phía quản trị =====

    public function dem(?BoLoc $loc = null): int
    {
        $loc = $loc ?? new BoLoc();
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM khach_hang k " . $loc->where(), $loc->thamSo())['n'];
    }

    public function layMoiNhat(int $so_luong): array
    {
        return $this->csdl->layNhieu("SELECT Ma_khach_hang, Ho_ten, Email, Khu_vuc FROM khach_hang ORDER BY Ma_khach_hang DESC LIMIT " . (int)$so_luong);
    }

    public function taoBoLoc(string $tu_khoa, int $ma_hang): BoLoc
    {
        $loc = new BoLoc();
        if ($tu_khoa !== '') {
            $loc->them("(k.Ho_ten LIKE ? OR k.Email LIKE ? OR k.So_dien_thoai LIKE ?)", ["%$tu_khoa%", "%$tu_khoa%", "%$tu_khoa%"]);
        }
        if ($ma_hang > 0) {
            $loc->them("k.Ma_hang = ?", [$ma_hang]);
        }
        return $loc;
    }

    public function layTrang(BoLoc $loc, int $gioi_han, int $bat_dau): array
    {
        return $this->csdl->layNhieu(
            "SELECT k.Ma_khach_hang, k.Ho_ten, k.Email, k.So_dien_thoai, k.Khu_vuc, k.Diem_tich_luy, k.Tong_chi_tieu, h.Ten_hang,
                    (SELECT COUNT(*) FROM don_dat_ve d WHERE d.Ma_khach_hang = k.Ma_khach_hang) AS so_don
             FROM khach_hang k LEFT JOIN hang_thanh_vien h ON h.Ma_hang = k.Ma_hang " . $loc->where()
            . " ORDER BY k.Ma_khach_hang DESC LIMIT " . (int)$gioi_han . " OFFSET " . (int)$bat_dau, $loc->thamSo());
    }

    // Email / số điện thoại đã thuộc về khách khác chưa
    public function trungThongTin(string $email, string $sdt, int $ma_khach_tru): bool
    {
        return (bool)$this->csdl->layMot("SELECT Ma_khach_hang FROM khach_hang WHERE (Email = ? OR So_dien_thoai = ?) AND Ma_khach_hang <> ?",
                                         [$email, $sdt, $ma_khach_tru]);
    }

    // Quản trị sửa khách. Mật khẩu mới để rỗng nghĩa là không đổi mật khẩu
    public function capNhatQuanTri(int $ma_khach, array $f, string $mat_khau_moi): void
    {
        $gia_tri = [$f['ho_ten'], $f['email'], $f['so_dien_thoai'], $f['ngay_sinh'] ?: null, $f['khu_vuc'] ?: null, $f['ma_hang']];
        $sql = "UPDATE khach_hang SET Ho_ten = ?, Email = ?, So_dien_thoai = ?, Ngay_sinh = ?, Khu_vuc = ?, Ma_hang = ?";
        if ($mat_khau_moi !== '') {
            $sql .= ", Mat_khau_ma_hoa = ?";
            $gia_tri[] = password_hash($mat_khau_moi, PASSWORD_DEFAULT);
        }
        $gia_tri[] = $ma_khach;
        $this->csdl->chay($sql . " WHERE Ma_khach_hang = ?", $gia_tri);
    }

    public function xoa(int $ma_khach): void
    {
        $this->csdl->giaoDich(function () use ($ma_khach) {
            $this->csdl->chay("DELETE FROM danh_gia WHERE Ma_khach_hang = ?", [$ma_khach]);   // xóa các đánh giá của khách trước
            $this->csdl->chay("DELETE FROM khach_hang WHERE Ma_khach_hang = ?", [$ma_khach]);
        });
    }
}
