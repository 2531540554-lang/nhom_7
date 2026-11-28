<?php

class TheLoai
{
    private CoSoDuLieu $csdl;

    public function __construct()
    {
        $this->csdl = CoSoDuLieu::lay();
    }

    public function layTatCa(): array
    {
        return $this->csdl->layNhieu("SELECT Ma_the_loai, Ten_the_loai FROM the_loai ORDER BY Ten_the_loai");
    }

    // Trang danh mục của khách: kèm số phim đang chiếu / sắp chiếu
    public function layKemSoPhim(): array
    {
        return $this->csdl->layNhieu("SELECT tl.Ma_the_loai, tl.Ten_the_loai, COUNT(p.Ma_phim) AS so_phim
                                      FROM the_loai tl
                                      LEFT JOIN phim_the_loai ptl ON ptl.Ma_the_loai = tl.Ma_the_loai
                                      LEFT JOIN phim p ON p.Ma_phim = ptl.Ma_phim AND p.Trang_thai IN ('DANG_CHIEU', 'SAP_CHIEU')
                                      GROUP BY tl.Ma_the_loai, tl.Ten_the_loai
                                      ORDER BY tl.Ten_the_loai");
    }

    // Trang quản trị: kèm số phim thuộc thể loại, có thể tìm theo tên
    public function layThongKe(string $tu_khoa): array
    {
        $sql = "SELECT t.Ma_the_loai, t.Ten_the_loai, COUNT(ptl.Ma_phim) AS so_phim
                FROM the_loai t LEFT JOIN phim_the_loai ptl ON ptl.Ma_the_loai = t.Ma_the_loai";
        $tham_so = [];
        if ($tu_khoa !== '') {
            $sql .= " WHERE t.Ten_the_loai LIKE ?";
            $tham_so[] = "%$tu_khoa%";
        }
        return $this->csdl->layNhieu($sql . " GROUP BY t.Ma_the_loai, t.Ten_the_loai ORDER BY t.Ma_the_loai", $tham_so);
    }

    public function timTheoId(int $ma_the_loai): ?array
    {
        return $this->csdl->layMot("SELECT * FROM the_loai WHERE Ma_the_loai = ?", [$ma_the_loai]);
    }

    public function dem(): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM the_loai")['n'];
    }

    // Có thể loại khác (không phải $ma_loai_tru) trùng tên chưa
    public function trungTen(string $ten, int $ma_loai_tru): bool
    {
        return (bool)$this->csdl->layMot("SELECT Ma_the_loai FROM the_loai WHERE Ten_the_loai = ? AND Ma_the_loai <> ?", [$ten, $ma_loai_tru]);
    }

    public function demPhim(int $ma_the_loai): int
    {
        return (int)$this->csdl->layMot("SELECT COUNT(*) AS n FROM phim_the_loai WHERE Ma_the_loai = ?", [$ma_the_loai])['n'];
    }

    public function them(string $ten): void
    {
        $this->csdl->chay("INSERT INTO the_loai (Ten_the_loai) VALUES (?)", [$ten]);
    }

    public function sua(int $ma_the_loai, string $ten): void
    {
        $this->csdl->chay("UPDATE the_loai SET Ten_the_loai = ? WHERE Ma_the_loai = ?", [$ten, $ma_the_loai]);
    }

    public function xoa(int $ma_the_loai): void
    {
        $this->csdl->chay("DELETE FROM the_loai WHERE Ma_the_loai = ?", [$ma_the_loai]);
    }
}
