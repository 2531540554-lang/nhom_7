<?php

// Tài khoản nhân viên (quản trị và bán vé) và rạp nơi nhân viên làm việc
class NhanVien
{
    private CoSoDuLieu $csdl;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
    }

    public function timTheoTenDangNhap(string $ten_dang_nhap): ?array
    {
        return $this->csdl->layMot("SELECT Ma_nhan_vien, Ho_ten, Mat_khau_ma_hoa, Vai_tro, Ma_rap FROM nhan_vien WHERE Ten_dang_nhap = ?", [$ten_dang_nhap]);
    }

    public function layTenRap(int $ma_rap): string
    {
        $rap = $this->csdl->layMot("SELECT Ten_rap FROM rap_chieu WHERE Ma_rap = ?", [$ma_rap]);
        return $rap['ten_rap'] ?? '';
    }
}
