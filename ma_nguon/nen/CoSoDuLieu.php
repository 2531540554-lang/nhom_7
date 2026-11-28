<?php

// Kết nối MySQL bằng mysqli. Cả website chỉ dùng 1 kết nối (CoSoDuLieu::lay()).
// Mọi câu SQL đều truyền tham số bằng dấu ? để tránh SQL injection.
class CoSoDuLieu
{
    private const MAY_CHU   = '127.0.0.1';
    private const TAI_KHOAN = 'root';
    private const MAT_KHAU  = '';
    private const TEN_CSDL  = 'cinema';

    private static ?CoSoDuLieu $the_hien = null;
    private mysqli $ket_noi;

    private function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // lỗi SQL sẽ ném ngoại lệ
        try {
            $this->ket_noi = new mysqli(self::MAY_CHU, self::TAI_KHOAN, self::MAT_KHAU, self::TEN_CSDL);
            $this->ket_noi->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $loi) {
            error_log($loi->getMessage());
            die('Không kết nối được cơ sở dữ liệu.');
        }
    }

    public static function lay(): CoSoDuLieu
    {
        if (self::$the_hien === null) {
            self::$the_hien = new CoSoDuLieu();
        }
        return self::$the_hien;
    }

    // SELECT nhiều dòng. Tên cột trả về luôn viết thường (ma_phim, ten_phim, ...)
    public function layNhieu(string $sql, array $tham_so = []): array
    {
        $cau_lenh = $this->thucThi($sql, $tham_so);
        $ket_qua = $cau_lenh->get_result();
        $ds = $ket_qua ? $ket_qua->fetch_all(MYSQLI_ASSOC) : [];
        $cau_lenh->close();
        return array_map(fn($dong) => array_change_key_case($dong, CASE_LOWER), $ds);
    }

    // SELECT 1 dòng (không có thì trả về null)
    public function layMot(string $sql, array $tham_so = []): ?array
    {
        $ds = $this->layNhieu($sql, $tham_so);
        return $ds[0] ?? null;
    }

    // INSERT / UPDATE / DELETE. Trả về số dòng bị ảnh hưởng
    public function chay(string $sql, array $tham_so = []): int
    {
        $cau_lenh = $this->thucThi($sql, $tham_so);
        $so_dong = max(0, $cau_lenh->affected_rows);
        $cau_lenh->close();
        return $so_dong;
    }

    // INSERT. Trả về mã tự tăng vừa tạo
    public function them(string $sql, array $tham_so = []): int
    {
        $cau_lenh = $this->thucThi($sql, $tham_so);
        $ma_moi = (int)$cau_lenh->insert_id;
        $cau_lenh->close();
        return $ma_moi;
    }

    // Làm trọn một cụm việc: xong hết thì lưu, có lỗi thì hoàn tác tất cả rồi ném lỗi ra tiếp
    public function giaoDich(callable $viec): mixed
    {
        $this->ket_noi->begin_transaction();
        try {
            $ket_qua = $viec();
            $this->ket_noi->commit();
            return $ket_qua;
        } catch (Throwable $loi) {
            $this->ket_noi->rollback();
            throw $loi;
        }
    }

    // Chuẩn bị câu SQL, gắn tham số (tự đoán kiểu i / d / s) rồi chạy
    private function thucThi(string $sql, array $tham_so): mysqli_stmt
    {
        $cau_lenh = $this->ket_noi->prepare($sql);
        if ($tham_so) {
            $tham_so = array_values($tham_so);
            $kieu = '';
            foreach ($tham_so as $i => $gia_tri) {
                if (is_bool($gia_tri)) {
                    $tham_so[$i] = $gia_tri = (int)$gia_tri;
                }
                $kieu .= is_int($gia_tri) ? 'i' : (is_float($gia_tri) ? 'd' : 's');
            }
            $cau_lenh->bind_param($kieu, ...$tham_so);
        }
        $cau_lenh->execute();
        return $cau_lenh;
    }
}
