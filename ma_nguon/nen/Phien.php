<?php

class Phien
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.gc_maxlifetime', '2592000');
            session_set_cookie_params(self::tuyChonCookie());
            session_start();
        }
    }

    private static function tuyChonCookie(int $het_han = 0): array
    {
        return ['lifetime' => $het_han, 'path' => '/', 'httponly' => true,
                'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])];
    }

    public function lay(string $khoa, mixed $mac_dinh = null): mixed
    {
        return $_SESSION[$khoa] ?? $mac_dinh;
    }

    public function dat(string $khoa, mixed $gia_tri): void
    {
        $_SESSION[$khoa] = $gia_tri;
    }

    public function co(string $khoa): bool
    {
        return isset($_SESSION[$khoa]);
    }

    public function xoa(string ...$cac_khoa): void
    {
        foreach ($cac_khoa as $khoa) {
            unset($_SESSION[$khoa]);
        }
    }

    public function taoLaiMa(): void
    {
        session_regenerate_id(true);
    }

    public function huy(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function ghiNhoDangNhap(): void
    {
        setcookie(session_name(), session_id(), [
            'expires' => time() + 30 * 24 * 3600, 'path' => '/', 'httponly' => true,
            'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']),
        ]);
    }

    public function datThongBao(string $loai, string $noi_dung): void
    {
        $this->dat('thong_bao', ['loai' => $loai, 'chu' => $noi_dung]);
    }

    public function layThongBao(): ?array
    {
        $thong_bao = $this->lay('thong_bao');
        $this->xoa('thong_bao');
        return $thong_bao;
    }
}
