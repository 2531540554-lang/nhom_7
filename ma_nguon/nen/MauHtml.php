<?php

class MauHtml
{
    private const MAU_THE = '/\{\{\{\s*([^{}]+?)\s*\}\}\}|\{\{\s*([#^\/>]?)\s*([^{}]+?)\s*\}\}/';

    private const TRANG_THAI = [
        'DA_THANH_TOAN' => ['Đã thanh toán', 'xanh'], 'DA_HUY' => ['Đã hủy', 'do'], 'CHO_THANH_TOAN' => ['Chờ thanh toán', 'vang'],
        'DANG_CHIEU' => ['Đang chiếu', 'xanh'], 'SAP_CHIEU' => ['Sắp chiếu', 'vang'], 'NGUNG_CHIEU' => ['Ngừng chiếu', 'xam'],
        'CHUA_DUNG' => ['Chưa dùng', 'vang'], 'DA_DUNG' => ['Đã dùng', 'xanh'],
        'THANH_CONG' => ['Thành công', 'xanh'], 'HOAN_TIEN' => ['Đã hoàn tiền', 'xam'],
    ];

    private const PHUONG_THUC = [
        'TIEN_MAT' => 'Tiền mặt', 'THE' => 'Thẻ ngân hàng (POS)', 'CHUYEN_KHOAN' => 'Chuyển khoản / QR', 'ONLINE' => 'Thanh toán online',
    ];

    private array $da_doc = [];

    public function __construct(private string $thu_muc)
    {
    }

    public function dung(string $ten_tep, array $du_lieu): string
    {
        return $this->ve($this->layCay($ten_tep), [$du_lieu]);
    }

    public static function tien(mixed $so): string
    {
        return number_format((float)$so, 0, ',', '.') . ' đ';
    }

    public static function tenTrangThai(string $ma): string
    {
        return self::TRANG_THAI[$ma][0] ?? ($ma !== '' ? $ma : 'Không rõ');
    }

    public static function mauTrangThai(string $ma): string
    {
        return self::TRANG_THAI[$ma][1] ?? 'xam';
    }

    public static function tenPhuongThuc(string $ma): string
    {
        return self::PHUONG_THUC[$ma] ?? $ma;
    }

    private function layCay(string $ten_tep): array
    {
        if (!isset($this->da_doc[$ten_tep])) {
            if (!preg_match('#^[a-z_]+(/[a-z_]+)*$#', $ten_tep)) {
                throw new Exception('Tên file giao diện không hợp lệ');
            }
            $this->da_doc[$ten_tep] = $this->phanTich(file_get_contents($this->thu_muc . '/' . $ten_tep . '.html'));
        }
        return $this->da_doc[$ten_tep];
    }

    private function phanTich(string $mau): array
    {
        preg_match_all(self::MAU_THE, $mau, $cac_the, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $thu_tu = 0;
        $vi_tri = 0;
        return $this->xayCay($mau, $cac_the, $thu_tu, $vi_tri);
    }

    private function xayCay(string $mau, array $cac_the, int &$thu_tu, int &$vi_tri): array
    {
        $cac_nut = [];
        while ($thu_tu < count($cac_the)) {
            $the = $cac_the[$thu_tu++];
            $bat_dau = $the[0][1];
            if ($bat_dau > $vi_tri) {
                $cac_nut[] = ['chu', substr($mau, $vi_tri, $bat_dau - $vi_tri)];
            }
            $vi_tri = $bat_dau + strlen($the[0][0]);

            if ($the[1][1] >= 0) {
                $cac_nut[] = ['bien', trim($the[1][0]), true];
                continue;
            }
            $loai = $the[2][0];
            $ten = trim($the[3][0]);
            if ($loai === '/') {
                return $cac_nut;
            } elseif ($loai === '#') {
                $cac_nut[] = ['khoi', $ten, $this->xayCay($mau, $cac_the, $thu_tu, $vi_tri)];
            } elseif ($loai === '^') {
                $cac_nut[] = ['dao', $ten, $this->xayCay($mau, $cac_the, $thu_tu, $vi_tri)];
            } elseif ($loai === '>') {
                $cac_nut[] = ['chen', $ten];
            } else {
                $cac_nut[] = ['bien', $ten, false];
            }
        }
        if ($vi_tri < strlen($mau)) {
            $cac_nut[] = ['chu', substr($mau, $vi_tri)];
        }
        return $cac_nut;
    }

    private function ve(array $cac_nut, array $ngan_xep): string
    {
        $kq = '';
        foreach ($cac_nut as $nut) {
            if ($nut[0] === 'chu') {
                $kq .= $nut[1];
            } elseif ($nut[0] === 'bien') {
                $kq .= $this->inBien($nut[1], $nut[2], $ngan_xep);
            } elseif ($nut[0] === 'khoi') {
                foreach ($this->cacLanLap($this->tim($nut[1], $ngan_xep)) as $du_lieu) {
                    $kq .= $this->ve($nut[2], $du_lieu === null ? $ngan_xep : array_merge($ngan_xep, [$du_lieu]));
                }
            } elseif ($nut[0] === 'dao') {
                if (empty($this->tim($nut[1], $ngan_xep))) {
                    $kq .= $this->ve($nut[2], $ngan_xep);
                }
            } elseif ($nut[0] === 'chen') {
                $kq .= $this->ve($this->layCay($nut[1]), $ngan_xep);
            }
        }
        return $kq;
    }

    private function cacLanLap(mixed $gia_tri): array
    {
        if (empty($gia_tri)) {
            return [];
        }
        if (!is_array($gia_tri)) {
            return [null];
        }
        if ($gia_tri === array_values($gia_tri)) {
            return array_map(fn($muc) => is_array($muc) ? $muc : ['.' => $muc], $gia_tri);
        }
        return [$gia_tri];
    }

    private function tim(string $ten, array $ngan_xep): mixed
    {
        $cac_phan = $ten === '.' ? ['.'] : explode('.', $ten);
        $dau = array_shift($cac_phan);
        for ($i = count($ngan_xep) - 1; $i >= 0; $i--) {
            if (is_array($ngan_xep[$i]) && array_key_exists($dau, $ngan_xep[$i])) {
                $gia_tri = $ngan_xep[$i][$dau];
                foreach ($cac_phan as $khoa) {
                    if (!is_array($gia_tri) || !array_key_exists($khoa, $gia_tri)) {
                        return null;
                    }
                    $gia_tri = $gia_tri[$khoa];
                }
                return $gia_tri;
            }
        }
        return null;
    }

    private function inBien(string $bieu_thuc, bool $nguyen_van, array $ngan_xep): string
    {
        $cac_bo_loc = explode('|', $bieu_thuc);
        $gia_tri = $this->tim(trim(array_shift($cac_bo_loc)), $ngan_xep);
        foreach ($cac_bo_loc as $bo_loc) {
            $gia_tri = $this->doiDinhDang(trim($bo_loc), $gia_tri);
        }
        if (is_array($gia_tri)) {
            return '';
        }
        $chu = (string)($gia_tri ?? '');
        return $nguyen_van ? $chu : htmlspecialchars($chu, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function doiDinhDang(string $ten_bo_loc, mixed $gia_tri): string
    {
        $chu = is_array($gia_tri) ? '' : (string)($gia_tri ?? '');
        switch ($ten_bo_loc) {
            case 'tien':         return self::tien($chu);
            case 'ngay_gio':     return $chu !== '' ? date('d/m/Y H:i', strtotime($chu)) : '';
            case 'ngay':         return $chu !== '' ? date('d/m/Y', strtotime($chu)) : '';
            case 'gio':          return $chu !== '' ? date('H:i', strtotime($chu)) : '';
            case 'chu_hoa':      return mb_strtoupper($chu);
            case 'ten_tt':       return self::tenTrangThai($chu);
            case 'mau_tt':       return self::mauTrangThai($chu);
            case 'phuong_thuc':  return self::tenPhuongThuc($chu);
            case 'anh_quan_tri': return ($chu !== '' && !preg_match('#^https?://#', $chu)) ? '../' . $chu : $chu;
        }
        return $chu;
    }
}
