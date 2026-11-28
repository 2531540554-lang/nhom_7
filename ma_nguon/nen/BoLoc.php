<?php

// Gom các điều kiện WHERE (kèm tham số) khi tìm kiếm / lọc, đỡ phải nối chuỗi SQL bằng tay
class BoLoc
{
    private array $cac_dieu_kien = [];
    private array $tham_so = [];

    public function them(string $dieu_kien, array $tham_so = []): self
    {
        $this->cac_dieu_kien[] = $dieu_kien;
        array_push($this->tham_so, ...$tham_so);
        return $this;
    }

    public function coLoc(): bool
    {
        return count($this->cac_dieu_kien) > 0;
    }

    // Trả về "WHERE a AND b ..." hoặc chuỗi rỗng nếu chưa có điều kiện nào
    public function where(): string
    {
        return $this->cac_dieu_kien ? 'WHERE ' . implode(' AND ', $this->cac_dieu_kien) : '';
    }

    public function thamSo(): array
    {
        return $this->tham_so;
    }
}
