<?php

class Voucher
{
    // Điều kiện "voucher còn dùng được" (đang hoạt động, còn hạn, còn lượt) dùng chung cho nhiều câu SQL
    private const CON_HIEU_LUC = "Trang_thai = 'HOAT_DONG' AND (Ngay_het_han IS NULL OR Ngay_het_han >= NOW())
                                  AND (So_luong IS NULL OR So_da_dung < So_luong)";

    private CoSoDuLieu $csdl;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
    }

    // Kiểm tra mã giảm giá cho đơn có tổng tiền $tong.
    // Trả về ['hop_le' => bool, 'voucher' => dòng voucher hoặc null, 'giam' => số tiền giảm, 'loi' => câu báo lỗi]
    public function kiemTra(string $ma_code, int $tong): array
    {
        $v = $this->csdl->layMot("SELECT * FROM voucher WHERE Ma_code = ? AND Trang_thai = 'HOAT_DONG'
                                  AND (Ngay_bat_dau IS NULL OR Ngay_bat_dau <= NOW()) AND (Ngay_het_han IS NULL OR Ngay_het_han >= NOW())
                                  AND (So_luong IS NULL OR So_da_dung < So_luong)", [$ma_code]);
        if (!$v) {
            return $this->khongDung("Mã voucher không tồn tại hoặc đã hết hạn / hết lượt");
        }
        if ($tong < $v['don_toi_thieu']) {
            return $this->khongDung("Đơn tối thiểu " . number_format($v['don_toi_thieu'], 0, ',', '.') . " đ mới dùng được voucher này");
        }

        $giam = $v['loai_giam'] === 'PHAN_TRAM' ? $tong * $v['gia_tri_giam'] / 100 : $v['gia_tri_giam'];
        if ($v['loai_giam'] === 'PHAN_TRAM' && $v['giam_toi_da'] > 0) {
            $giam = min($giam, $v['giam_toi_da']);
        }
        return ['hop_le' => true, 'voucher' => $v, 'giam' => (int)min($giam, $tong), 'loi' => ''];
    }

    // Kết quả "không dùng voucher" (kèm câu báo lỗi nếu có)
    public function khongDung(string $loi = ''): array
    {
        return ['hop_le' => false, 'voucher' => null, 'giam' => 0, 'loi' => $loi];
    }

    // Vài voucher gợi ý cho khách
    public function layGoiY(int $so_luong = 3): array
    {
        return $this->csdl->layNhieu("SELECT Ma_code FROM voucher WHERE " . self::CON_HIEU_LUC . " ORDER BY Ma_voucher LIMIT " . (int)$so_luong);
    }

    public function demConHieuLuc(): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM voucher WHERE " . self::CON_HIEU_LUC)['n'];
    }

    // Tăng số lượt đã dùng, chỉ khi còn lượt. Trả về false nếu voucher vừa hết lượt
    public function tangLuotDung(int $ma_voucher): bool
    {
        return $this->csdl->chay("UPDATE voucher SET So_da_dung = So_da_dung + 1
                                  WHERE Ma_voucher = ? AND (So_luong IS NULL OR So_da_dung < So_luong)", [$ma_voucher]) > 0;
    }

    public function hoanLuot(int $ma_voucher): void
    {
        $this->csdl->chay("UPDATE voucher SET So_da_dung = GREATEST(So_da_dung - 1, 0) WHERE Ma_voucher = ?", [$ma_voucher]);
    }
}
