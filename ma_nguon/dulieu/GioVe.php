<?php

class GioVe
{
    private const KHOA_GIO = 'gio_ve';
    private const KHOA_VOUCHER = 'voucher_dang_dung';

    private SuatChieu $suat_chieu;

    public function __construct(private Phien $phien)
    {
        $this->suat_chieu = new SuatChieu();
    }

    public function them(int $ma_suat, array $ds_ghe): void
    {
        $ghe_hop_le = $this->suat_chieu->layMaGheConTrong($ma_suat, $ds_ghe);
        if (!$ghe_hop_le) {
            return;
        }
        $gio = $this->phien->lay(self::KHOA_GIO, []);
        $gio[$ma_suat] = array_values(array_unique(array_merge($gio[$ma_suat] ?? [], $ghe_hop_le)));
        $this->phien->dat(self::KHOA_GIO, $gio);
    }

    public function xoaGhe(int $ma_suat, int $ma_ghe): void
    {
        $gio = $this->phien->lay(self::KHOA_GIO, []);
        $con_lai = array_values(array_diff($gio[$ma_suat] ?? [], [$ma_ghe]));
        if ($con_lai) {
            $gio[$ma_suat] = $con_lai;
        } else {
            unset($gio[$ma_suat]);
        }
        $this->phien->dat(self::KHOA_GIO, $gio);
    }

    public function xoaHet(): void
    {
        $this->phien->xoa(self::KHOA_GIO);
    }

    public function laRong(): bool
    {
        return empty($this->phien->lay(self::KHOA_GIO));
    }

    public function tongSoVe(): int
    {
        $so_ve = 0;
        foreach ($this->phien->lay(self::KHOA_GIO, []) as $ds_ghe) {
            $so_ve += count($ds_ghe);
        }
        return $so_ve;
    }

    // Các ghế đang có trong giỏ của một suất chiếu
    public function layGheCuaSuat(int $ma_suat): array
    {
        return $this->phien->lay(self::KHOA_GIO, [])[$ma_suat] ?? [];
    }

    // Chi tiết giỏ vé để hiển thị: mỗi suất chiếu một nhóm.
    // Nhóm gồm thông tin phim / suất (lấy từ ghế đầu tiên) và danh sách 'ghe' [ma_ghe, ten_ghe, ten_loai, gia_ve]
    public function chiTiet(): array
    {
        $gio = [];
        foreach ($this->phien->lay(self::KHOA_GIO, []) as $ma_suat => $ds_ghe) {
            $dong = $this->suat_chieu->layGheTrongGio((int)$ma_suat, $ds_ghe);
            if (!$dong) {
                continue;
            }
            $nhom = $dong[0];
            $nhom['ghe'] = [];
            foreach ($dong as $d) {
                $nhom['ghe'][] = ['ma_ghe' => $d['ma_ghe'], 'ten_ghe' => $d['hang_ghe'] . $d['so_ghe'], 'ten_loai' => $d['ten_loai'], 'gia_ve' => $d['gia_ve']];
            }
            $gio[] = $nhom;
        }
        return $gio;
    }

    // Tổng tiền của giỏ (kết quả của chiTiet())
    public static function tongTien(array $gio): int
    {
        $tong = 0;
        foreach ($gio as $nhom) {
            foreach ($nhom['ghe'] as $ghe) {
                $tong += (int)$ghe['gia_ve'];
            }
        }
        return $tong;
    }

    // ===== Voucher đang áp dụng cho giỏ =====

    public function layMaVoucher(): string
    {
        return (string)$this->phien->lay(self::KHOA_VOUCHER, '');
    }

    public function datMaVoucher(string $ma_code): void
    {
        $this->phien->dat(self::KHOA_VOUCHER, $ma_code);
    }

    public function boVoucher(): void
    {
        $this->phien->xoa(self::KHOA_VOUCHER);
    }

    // Gọi sau khi thanh toán xong
    public function hoanTat(): void
    {
        $this->phien->xoa(self::KHOA_GIO, self::KHOA_VOUCHER);
    }
}
