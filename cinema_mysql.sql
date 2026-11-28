-- URA CINEMA - bản MySQL / MariaDB (dùng cho phpMyAdmin trong XAMPP)
-- Cách dùng: phpMyAdmin > tab "Nhập" (hoặc tab SQL) > chọn file này > Thực hiện.
-- File tự tạo database `cinema`, xóa bảng cũ (nếu có) rồi tạo lại, nên chạy lại nhiều lần được.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS cinema CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinema;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS DANH_GIA, THANH_TOAN, VE, DON_DAT_VE, VOUCHER, SUAT_CHIEU, GHE, LOAI_GHE,
    PHONG_CHIEU, PHIM_THE_LOAI, PHIM, THE_LOAI, NHAN_VIEN, RAP_CHIEU, KHACH_HANG, HANG_THANH_VIEN;
SET FOREIGN_KEY_CHECKS = 1;

-- ===================== TẠO BẢNG =====================
CREATE TABLE HANG_THANH_VIEN
(
    Ma_hang int AUTO_INCREMENT PRIMARY KEY,
    Ten_hang varchar(50) not null,
    Chi_tieu_toi_thieu decimal(12,0),
    Ti_le_tich_diem decimal(5,2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE KHACH_HANG
(
    Ma_khach_hang int AUTO_INCREMENT PRIMARY KEY,
    Ho_ten varchar(100) not null,
    Email varchar(150) not null unique,
    So_dien_thoai varchar(15),
    Mat_khau_ma_hoa varchar(255) not null,
    Ngay_sinh date,
    Diem_tich_luy int default 0,
    Tong_chi_tieu decimal(14,0) default 0,
    Ma_hang int
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE RAP_CHIEU
(
    Ma_rap int AUTO_INCREMENT PRIMARY KEY,
    Ten_rap varchar(100) not null,
    Dia_chi varchar(255),
    So_dien_thoai varchar(15)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE NHAN_VIEN
(
    Ma_nhan_vien int AUTO_INCREMENT PRIMARY KEY,
    Ho_ten varchar(100) not null,
    Ten_dang_nhap varchar(50) not null unique,
    Mat_khau_ma_hoa varchar(255) not null,
    So_dien_thoai varchar(15),
    Vai_tro varchar(20),
    Ma_rap int
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE THE_LOAI
(
    Ma_the_loai int AUTO_INCREMENT PRIMARY KEY,
    Ten_the_loai varchar(50) not null
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE PHIM
(
    Ma_phim int AUTO_INCREMENT PRIMARY KEY,
    Ten_phim varchar(200) not null,
    Mo_ta text,
    Thoi_luong int,
    Ngay_khoi_chieu date,
    Do_tuoi varchar(5),
    Ngon_ngu varchar(50),
    Quoc_gia varchar(50),
    Dao_dien varchar(100),
    Poster varchar(500),
    Trailer varchar(500),
    Trang_thai varchar(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE PHIM_THE_LOAI
(
    Ma_phim int not null,
    Ma_the_loai int not null,
    PRIMARY KEY (Ma_phim, Ma_the_loai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE PHONG_CHIEU
(
    Ma_phong int AUTO_INCREMENT PRIMARY KEY,
    Ma_rap int not null,
    Ten_phong varchar(50),
    Loai_phong varchar(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE LOAI_GHE
(
    Ma_loai_ghe int AUTO_INCREMENT PRIMARY KEY,
    Ten_loai varchar(30) not null,
    Phu_thu decimal(10,0) default 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE GHE
(
    Ma_ghe int AUTO_INCREMENT PRIMARY KEY,
    Ma_phong int not null,
    Ma_loai_ghe int not null,
    Hang_ghe char(2),
    So_ghe int,
    Tinh_trang varchar(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE SUAT_CHIEU
(
    Ma_suat_chieu int AUTO_INCREMENT PRIMARY KEY,
    Ma_phim int not null,
    Ma_phong int not null,
    Thoi_gian_bat_dau datetime,
    Thoi_gian_ket_thuc datetime,
    Gia_co_ban decimal(10,0),
    Trang_thai varchar(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE VOUCHER
(
    Ma_voucher int AUTO_INCREMENT PRIMARY KEY,
    Ma_code varchar(30) not null unique,
    Loai_giam varchar(10),
    Gia_tri_giam decimal(10,2),
    Giam_toi_da decimal(10,0),
    Don_toi_thieu decimal(10,0),
    Ngay_bat_dau datetime,
    Ngay_het_han datetime,
    So_luong int,
    So_da_dung int default 0,
    Trang_thai varchar(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE DON_DAT_VE
(
    Ma_don int AUTO_INCREMENT PRIMARY KEY,
    Ma_khach_hang int,
    Ma_nhan_vien int,
    Ma_voucher int,
    Kenh_dat varchar(10),
    Ngay_dat datetime,
    Han_giu_cho datetime,
    Tong_tien_truoc_giam decimal(12,0),
    Tien_giam decimal(12,0) default 0,
    Tong_thanh_toan decimal(12,0),
    Trang_thai varchar(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE VE
(
    Ma_ve int AUTO_INCREMENT PRIMARY KEY,
    Ma_don int not null,
    Ma_suat_chieu int not null,
    Ma_ghe int not null,
    Ma_QR varchar(64) not null unique,
    Gia_ve decimal(10,0),
    Trang_thai varchar(20),
    Ma_nhan_vien_soat int,
    Thoi_gian_soat datetime
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE THANH_TOAN
(
    Ma_thanh_toan int AUTO_INCREMENT PRIMARY KEY,
    Ma_don int not null,
    Phuong_thuc varchar(20),
    So_tien decimal(12,0),
    Ma_giao_dich_cong varchar(100),
    Trang_thai varchar(20),
    Thoi_gian datetime
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE DANH_GIA
(
    Ma_danh_gia int AUTO_INCREMENT PRIMARY KEY,
    Ma_khach_hang int not null,
    Ma_phim int not null,
    So_sao int,
    Noi_dung varchar(1000),
    Ngay_danh_gia datetime
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================== KHÓA NGOẠI =====================

ALTER TABLE KHACH_HANG ADD CONSTRAINT FK_KH_HANG FOREIGN KEY (Ma_hang) REFERENCES HANG_THANH_VIEN (Ma_hang);
ALTER TABLE NHAN_VIEN ADD CONSTRAINT FK_NV_RAP FOREIGN KEY (Ma_rap) REFERENCES RAP_CHIEU (Ma_rap);
ALTER TABLE PHIM_THE_LOAI ADD CONSTRAINT FK_PTL_PHIM FOREIGN KEY (Ma_phim) REFERENCES PHIM (Ma_phim);
ALTER TABLE PHIM_THE_LOAI ADD CONSTRAINT FK_PTL_THELOAI FOREIGN KEY (Ma_the_loai) REFERENCES THE_LOAI (Ma_the_loai);
ALTER TABLE PHONG_CHIEU ADD CONSTRAINT FK_PHONG_RAP FOREIGN KEY (Ma_rap) REFERENCES RAP_CHIEU (Ma_rap);
ALTER TABLE GHE ADD CONSTRAINT FK_GHE_PHONG FOREIGN KEY (Ma_phong) REFERENCES PHONG_CHIEU (Ma_phong);
ALTER TABLE GHE ADD CONSTRAINT FK_GHE_LOAI FOREIGN KEY (Ma_loai_ghe) REFERENCES LOAI_GHE (Ma_loai_ghe);
ALTER TABLE SUAT_CHIEU ADD CONSTRAINT FK_SUAT_PHIM FOREIGN KEY (Ma_phim) REFERENCES PHIM (Ma_phim);
ALTER TABLE SUAT_CHIEU ADD CONSTRAINT FK_SUAT_PHONG FOREIGN KEY (Ma_phong) REFERENCES PHONG_CHIEU (Ma_phong);
ALTER TABLE DON_DAT_VE ADD CONSTRAINT FK_DON_KH FOREIGN KEY (Ma_khach_hang) REFERENCES KHACH_HANG (Ma_khach_hang);
ALTER TABLE DON_DAT_VE ADD CONSTRAINT FK_DON_NV FOREIGN KEY (Ma_nhan_vien) REFERENCES NHAN_VIEN (Ma_nhan_vien);
ALTER TABLE DON_DAT_VE ADD CONSTRAINT FK_DON_VOUCHER FOREIGN KEY (Ma_voucher) REFERENCES VOUCHER (Ma_voucher);
ALTER TABLE VE ADD CONSTRAINT FK_VE_DON FOREIGN KEY (Ma_don) REFERENCES DON_DAT_VE (Ma_don);
ALTER TABLE VE ADD CONSTRAINT FK_VE_SUAT FOREIGN KEY (Ma_suat_chieu) REFERENCES SUAT_CHIEU (Ma_suat_chieu);
ALTER TABLE VE ADD CONSTRAINT FK_VE_GHE FOREIGN KEY (Ma_ghe) REFERENCES GHE (Ma_ghe);
ALTER TABLE VE ADD CONSTRAINT FK_VE_NVSOAT FOREIGN KEY (Ma_nhan_vien_soat) REFERENCES NHAN_VIEN (Ma_nhan_vien);
ALTER TABLE THANH_TOAN ADD CONSTRAINT FK_TT_DON FOREIGN KEY (Ma_don) REFERENCES DON_DAT_VE (Ma_don);
ALTER TABLE DANH_GIA ADD CONSTRAINT FK_DG_KH FOREIGN KEY (Ma_khach_hang) REFERENCES KHACH_HANG (Ma_khach_hang);
ALTER TABLE DANH_GIA ADD CONSTRAINT FK_DG_PHIM FOREIGN KEY (Ma_phim) REFERENCES PHIM (Ma_phim);
-- ===================== RÀNG BUỘC CHỐNG TRÙNG =====================

-- Một ghế chỉ bán được một lần cho mỗi suất chiếu
ALTER TABLE VE ADD CONSTRAINT UQ_VE_SUAT_GHE UNIQUE (Ma_suat_chieu, Ma_ghe);
-- Mỗi khách chỉ đánh giá một lần cho mỗi phim
ALTER TABLE DANH_GIA ADD CONSTRAINT UQ_DG_KH_PHIM UNIQUE (Ma_khach_hang, Ma_phim);

-- ===================== BỔ SUNG CỘT =====================
ALTER TABLE KHACH_HANG ADD COLUMN Khu_vuc varchar(50);
ALTER TABLE KHACH_HANG ADD COLUMN Anh_dai_dien varchar(500);
ALTER TABLE KHACH_HANG MODIFY So_dien_thoai varchar(15) NOT NULL;
ALTER TABLE KHACH_HANG ADD CONSTRAINT UQ_KH_SDT UNIQUE (So_dien_thoai);
ALTER TABLE RAP_CHIEU ADD COLUMN Tinh_thanh varchar(50);
ALTER TABLE PHIM ADD COLUMN Dien_vien varchar(500);

-- ===================== DỮ LIỆU =====================
INSERT INTO HANG_THANH_VIEN (Ten_hang, Chi_tieu_toi_thieu, Ti_le_tich_diem)
VALUES ('Đồng', 0, 3), ('Bạc', 2000000, 4), ('Vàng', 5000000, 5), ('Kim cương', 10000000, 7);
INSERT INTO LOAI_GHE (Ten_loai, Phu_thu) VALUES ('Thường', 0), ('VIP', 30000), ('Đôi', 80000);
INSERT INTO RAP_CHIEU (Ten_rap, Dia_chi, So_dien_thoai, Tinh_thanh)
VALUES ('URA Cinema Quận 1', '123 Nguyễn Huệ, Quận 1', '0281234567', 'TP.HCM');
INSERT INTO PHONG_CHIEU (Ma_rap, Ten_phong, Loai_phong)
SELECT Ma_rap, v.ten, '2D' FROM RAP_CHIEU CROSS JOIN (
    SELECT 'Phòng 01' AS ten UNION ALL SELECT 'Phòng 02' UNION ALL SELECT 'Phòng 03' UNION ALL SELECT 'Phòng 04') v;
INSERT INTO THE_LOAI (Ten_the_loai) VALUES ('Hành động'), ('Hoạt hình'), ('Tình cảm'), ('Phiêu lưu'), ('Hài kịch'), ('Lịch sử'), ('Cổ trang');

-- 3. Phim (49 phim, poster nằm trong thư mục images/<thể loại>/)
INSERT INTO PHIM (Ten_phim, Mo_ta, Thoi_luong, Ngay_khoi_chieu, Do_tuoi, Poster, Trang_thai) VALUES
    ('Phim 578', 'Nội dung phim Phim 578 (dữ liệu mẫu, nhóm cập nhật lại sau).', 90, DATE_ADD(CURDATE(), INTERVAL -1 DAY), 'T16', 'images/hanh-dong/578.jpg', 'DANG_CHIEU'),
    ('Đội săn quỷ', 'Nội dung phim Đội săn quỷ (dữ liệu mẫu, nhóm cập nhật lại sau).', 97, DATE_ADD(CURDATE(), INTERVAL -2 DAY), 'T13', 'images/hanh-dong/doi-san-quy.jpg', 'DANG_CHIEU'),
    ('Hai Phượng', 'Nội dung phim Hai Phượng (dữ liệu mẫu, nhóm cập nhật lại sau).', 104, DATE_ADD(CURDATE(), INTERVAL -3 DAY), 'T13', 'images/hanh-dong/hai-phuong.jpg', 'DANG_CHIEU'),
    ('Mưa đỏ', 'Nội dung phim Mưa đỏ (dữ liệu mẫu, nhóm cập nhật lại sau).', 111, DATE_ADD(CURDATE(), INTERVAL -4 DAY), 'T16', 'images/hanh-dong/mua-do.jpg', 'DANG_CHIEU'),
    ('Phi vụ bão tố', 'Nội dung phim Phi vụ bão tố (dữ liệu mẫu, nhóm cập nhật lại sau).', 118, DATE_ADD(CURDATE(), INTERVAL -5 DAY), 'T13', 'images/hanh-dong/phi-vu-bao-to.jpg', 'DANG_CHIEU'),
    ('Tử chiến trên không', 'Nội dung phim Tử chiến trên không (dữ liệu mẫu, nhóm cập nhật lại sau).', 125, DATE_ADD(CURDATE(), INTERVAL -6 DAY), 'T13', 'images/hanh-dong/tu-chien-tren-khong.jpg', 'DANG_CHIEU'),
    ('Vây hãm trên không', 'Nội dung phim Vây hãm trên không (dữ liệu mẫu, nhóm cập nhật lại sau).', 132, DATE_ADD(CURDATE(), INTERVAL 13 DAY), 'T16', 'images/hanh-dong/vay-ham-tren-khong.jpg', 'SAP_CHIEU'),
    ('Bản giao hưởng địa cầu', 'Nội dung phim Bản giao hưởng địa cầu (dữ liệu mẫu, nhóm cập nhật lại sau).', 139, DATE_ADD(CURDATE(), INTERVAL -8 DAY), 'P', 'images/hoat-hinh/ban-giao-huong-dia-cau.jpg', 'DANG_CHIEU'),
    ('Big Hero 6', 'Nội dung phim Big Hero 6 (dữ liệu mẫu, nhóm cập nhật lại sau).', 96, DATE_ADD(CURDATE(), INTERVAL -9 DAY), 'P', 'images/hoat-hinh/big-hero6.jpg', 'DANG_CHIEU'),
    ('Chuyến phiêu lưu đến bầu trời', 'Nội dung phim Chuyến phiêu lưu đến bầu trời (dữ liệu mẫu, nhóm cập nhật lại sau).', 103, DATE_ADD(CURDATE(), INTERVAL -10 DAY), 'P', 'images/hoat-hinh/chuyen-phieu-luu-den-bau-troi.jpg', 'DANG_CHIEU'),
    ('Thám tử lừng danh Conan', 'Nội dung phim Thám tử lừng danh Conan (dữ liệu mẫu, nhóm cập nhật lại sau).', 110, DATE_ADD(CURDATE(), INTERVAL -11 DAY), 'P', 'images/hoat-hinh/conan.jpg', 'DANG_CHIEU'),
    ('Moana', 'Nội dung phim Moana (dữ liệu mẫu, nhóm cập nhật lại sau).', 117, DATE_ADD(CURDATE(), INTERVAL -12 DAY), 'P', 'images/hoat-hinh/moana.jpg', 'DANG_CHIEU'),
    ('Người đẹp tóc mây', 'Nội dung phim Người đẹp tóc mây (dữ liệu mẫu, nhóm cập nhật lại sau).', 124, DATE_ADD(CURDATE(), INTERVAL -13 DAY), 'P', 'images/hoat-hinh/nguoi-dep-toc-may.jpg', 'DANG_CHIEU'),
    ('Nhà vịt di cư', 'Nội dung phim Nhà vịt di cư (dữ liệu mẫu, nhóm cập nhật lại sau).', 131, DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'P', 'images/hoat-hinh/nha-vit-di-cu.jpg', 'SAP_CHIEU'),
    ('Shin cậu bé bút chì', 'Nội dung phim Shin cậu bé bút chì (dữ liệu mẫu, nhóm cập nhật lại sau).', 138, DATE_ADD(CURDATE(), INTERVAL -15 DAY), 'P', 'images/hoat-hinh/shin.jpg', 'DANG_CHIEU'),
    ('Xứ sở các nguyên tố', 'Nội dung phim Xứ sở các nguyên tố (dữ liệu mẫu, nhóm cập nhật lại sau).', 95, DATE_ADD(CURDATE(), INTERVAL -16 DAY), 'P', 'images/hoat-hinh/xu-so-cac-nguyen-to.jpg', 'DANG_CHIEU'),
    ('Zootopia', 'Nội dung phim Zootopia (dữ liệu mẫu, nhóm cập nhật lại sau).', 102, DATE_ADD(CURDATE(), INTERVAL -17 DAY), 'P', 'images/hoat-hinh/zootopia.jpg', 'DANG_CHIEU'),
    ('7 ngày yêu', 'Nội dung phim 7 ngày yêu (dữ liệu mẫu, nhóm cập nhật lại sau).', 109, DATE_ADD(CURDATE(), INTERVAL -18 DAY), 'T13', 'images/tinh-cam/7-ngay-yeu.jpg', 'DANG_CHIEU'),
    ('Chạm vào hạnh phúc', 'Nội dung phim Chạm vào hạnh phúc (dữ liệu mẫu, nhóm cập nhật lại sau).', 116, DATE_ADD(CURDATE(), INTERVAL -19 DAY), 'T16', 'images/tinh-cam/cham-vao-hanh-phuc.jpg', 'DANG_CHIEU'),
    ('Hẹn em ngày nhật thực', 'Nội dung phim Hẹn em ngày nhật thực (dữ liệu mẫu, nhóm cập nhật lại sau).', 123, DATE_ADD(CURDATE(), INTERVAL -20 DAY), 'T13', 'images/tinh-cam/hen-em-ngay-nhat-thuc.jpg', 'DANG_CHIEU'),
    ('Mắt biếc', 'Nội dung phim Mắt biếc (dữ liệu mẫu, nhóm cập nhật lại sau).', 130, DATE_ADD(CURDATE(), INTERVAL 27 DAY), 'T13', 'images/tinh-cam/mat-biec.jpg', 'SAP_CHIEU'),
    ('Nếp gấp', 'Nội dung phim Nếp gấp (dữ liệu mẫu, nhóm cập nhật lại sau).', 137, DATE_ADD(CURDATE(), INTERVAL -2 DAY), 'T16', 'images/tinh-cam/nep-gap.jpg', 'DANG_CHIEU'),
    ('Ngày xưa có một chuyện tình', 'Nội dung phim Ngày xưa có một chuyện tình (dữ liệu mẫu, nhóm cập nhật lại sau).', 94, DATE_ADD(CURDATE(), INTERVAL -3 DAY), 'T13', 'images/tinh-cam/ngay-xua-co-mot-chuyen-tinh.jpg', 'DANG_CHIEU'),
    ('Nobita và nước Nhật thời nguyên thủy', 'Nội dung phim Nobita và nước Nhật thời nguyên thủy (dữ liệu mẫu, nhóm cập nhật lại sau).', 101, DATE_ADD(CURDATE(), INTERVAL -4 DAY), 'T13', 'images/phieu-luu/bobita-va-nuoc-nhat-thoi-nguyen-thuy.jpg', 'DANG_CHIEU'),
    ('Dế Mèn phiêu lưu ký', 'Nội dung phim Dế Mèn phiêu lưu ký (dữ liệu mẫu, nhóm cập nhật lại sau).', 108, DATE_ADD(CURDATE(), INTERVAL -5 DAY), 'T16', 'images/phieu-luu/de-men-phieu-luu.jpg', 'DANG_CHIEU'),
    ('Doraemon', 'Nội dung phim Doraemon (dữ liệu mẫu, nhóm cập nhật lại sau).', 115, DATE_ADD(CURDATE(), INTERVAL -6 DAY), 'T13', 'images/phieu-luu/doremon.jpg', 'DANG_CHIEU'),
    ('Nobita và người khổng lồ xanh', 'Nội dung phim Nobita và người khổng lồ xanh (dữ liệu mẫu, nhóm cập nhật lại sau).', 122, DATE_ADD(CURDATE(), INTERVAL -7 DAY), 'T13', 'images/phieu-luu/nobita-va-nguoi-khong-lo-xanh.jpg', 'DANG_CHIEU'),
    ('Thành phố vàng', 'Nội dung phim Thành phố vàng (dữ liệu mẫu, nhóm cập nhật lại sau).', 129, DATE_ADD(CURDATE(), INTERVAL 34 DAY), 'T16', 'images/phieu-luu/thanh-pho-vang.jpg', 'SAP_CHIEU'),
    ('Vương quốc Nguyệt Ngoạc', 'Nội dung phim Vương quốc Nguyệt Ngoạc (dữ liệu mẫu, nhóm cập nhật lại sau).', 136, DATE_ADD(CURDATE(), INTERVAL -9 DAY), 'T13', 'images/phieu-luu/vuong-quoc-nguyech-ngoac.jpg', 'DANG_CHIEU'),
    ('Hài kịch 2', 'Nội dung phim Hài kịch 2 (dữ liệu mẫu, nhóm cập nhật lại sau).', 93, DATE_ADD(CURDATE(), INTERVAL -10 DAY), 'T13', 'images/hai-kich/hai-kich-1.jpg', 'DANG_CHIEU'),
    ('Hài kịch 1', 'Nội dung phim Hài kịch 1 (dữ liệu mẫu, nhóm cập nhật lại sau).', 100, DATE_ADD(CURDATE(), INTERVAL -11 DAY), 'T16', 'images/hai-kich/hai-kich.jpg', 'DANG_CHIEU'),
    ('Phim hành động 1', 'Nội dung phim Phim hành động 1 (dữ liệu mẫu, nhóm cập nhật lại sau).', 107, DATE_ADD(CURDATE(), INTERVAL -12 DAY), 'T13', 'images/hai-kich/hanh-dong-1.jpg', 'DANG_CHIEU'),
    ('Phim hành động 2', 'Nội dung phim Phim hành động 2 (dữ liệu mẫu, nhóm cập nhật lại sau).', 114, DATE_ADD(CURDATE(), INTERVAL -13 DAY), 'T13', 'images/hai-kich/hanh-dong.jpg', 'DANG_CHIEU'),
    ('Phim viễn tưởng', 'Nội dung phim Phim viễn tưởng (dữ liệu mẫu, nhóm cập nhật lại sau).', 121, DATE_ADD(CURDATE(), INTERVAL -14 DAY), 'T16', 'images/hai-kich/phim-vien-tuong.jpg', 'DANG_CHIEU'),
    ('Sống cùng lịch sử', 'Nội dung phim Sống cùng lịch sử (dữ liệu mẫu, nhóm cập nhật lại sau).', 128, DATE_ADD(CURDATE(), INTERVAL 41 DAY), 'T13', 'images/lich-su/song-cung-lich-su.jpg', 'SAP_CHIEU'),
    ('Đất rừng phương Nam', 'Nội dung phim Đất rừng phương Nam (dữ liệu mẫu, nhóm cập nhật lại sau).', 135, DATE_ADD(CURDATE(), INTERVAL -16 DAY), 'T13', 'images/lich-su/dat-rung-phuong-nam.jpg', 'DANG_CHIEU'),
    ('Địa đạo', 'Nội dung phim Địa đạo (dữ liệu mẫu, nhóm cập nhật lại sau).', 92, DATE_ADD(CURDATE(), INTERVAL -17 DAY), 'T16', 'images/lich-su/dia-dao.jpg', 'DANG_CHIEU'),
    ('Bạch Nhật Đề Đăng', 'Nội dung phim Bạch Nhật Đề Đăng (dữ liệu mẫu, nhóm cập nhật lại sau).', 99, DATE_ADD(CURDATE(), INTERVAL -18 DAY), 'T13', 'images/co-trang/bach-nhat-de-dang.jpg', 'DANG_CHIEU'),
    ('Hồ linh tráng sĩ', 'Nội dung phim Hồ linh tráng sĩ (dữ liệu mẫu, nhóm cập nhật lại sau).', 106, DATE_ADD(CURDATE(), INTERVAL -19 DAY), 'T13', 'images/co-trang/ho-linh-trang-si.jpg', 'DANG_CHIEU'),
    ('Huyền tình Dã Trạch', 'Nội dung phim Huyền tình Dã Trạch (dữ liệu mẫu, nhóm cập nhật lại sau).', 113, DATE_ADD(CURDATE(), INTERVAL -20 DAY), 'T16', 'images/co-trang/huyen-tinh-da-trach.jpg', 'DANG_CHIEU'),
    ('Kiều', 'Nội dung phim Kiều (dữ liệu mẫu, nhóm cập nhật lại sau).', 120, DATE_ADD(CURDATE(), INTERVAL -1 DAY), 'T13', 'images/co-trang/kieu.jpg', 'DANG_CHIEU'),
    ('Mạc Lý', 'Nội dung phim Mạc Lý (dữ liệu mẫu, nhóm cập nhật lại sau).', 127, DATE_ADD(CURDATE(), INTERVAL 48 DAY), 'T13', 'images/co-trang/mac-ly.jpg', 'SAP_CHIEU'),
    ('Mỹ nhân', 'Nội dung phim Mỹ nhân (dữ liệu mẫu, nhóm cập nhật lại sau).', 134, DATE_ADD(CURDATE(), INTERVAL -3 DAY), 'T16', 'images/co-trang/my-nhan.jpg', 'DANG_CHIEU'),
    ('Phim cổ trang A', 'Nội dung phim Phim cổ trang A (dữ liệu mẫu, nhóm cập nhật lại sau).', 91, DATE_ADD(CURDATE(), INTERVAL -4 DAY), 'T13', 'images/co-trang/phim-a.jpg', 'DANG_CHIEU'),
    ('Phim cổ trang B', 'Nội dung phim Phim cổ trang B (dữ liệu mẫu, nhóm cập nhật lại sau).', 98, DATE_ADD(CURDATE(), INTERVAL -5 DAY), 'T13', 'images/co-trang/phim-b.jpg', 'DANG_CHIEU'),
    ('Phim cổ trang D', 'Nội dung phim Phim cổ trang D (dữ liệu mẫu, nhóm cập nhật lại sau).', 105, DATE_ADD(CURDATE(), INTERVAL -6 DAY), 'T16', 'images/co-trang/phim-d.jpg', 'DANG_CHIEU'),
    ('Phim cổ trang E', 'Nội dung phim Phim cổ trang E (dữ liệu mẫu, nhóm cập nhật lại sau).', 112, DATE_ADD(CURDATE(), INTERVAL -7 DAY), 'T13', 'images/co-trang/phim-e.jpg', 'DANG_CHIEU'),
    ('Thương công chúa', 'Nội dung phim Thương công chúa (dữ liệu mẫu, nhóm cập nhật lại sau).', 119, DATE_ADD(CURDATE(), INTERVAL -8 DAY), 'T13', 'images/co-trang/thuong-cong-chua.jpg', 'DANG_CHIEU'),
    ('Trường An 24 kế', 'Nội dung phim Trường An 24 kế (dữ liệu mẫu, nhóm cập nhật lại sau).', 126, DATE_ADD(CURDATE(), INTERVAL 55 DAY), 'T16', 'images/co-trang/truong-an-24-ke.jpg', 'SAP_CHIEU');

-- Gán thể loại cho phim (nhận diện phim qua đường dẫn poster)
INSERT INTO PHIM_THE_LOAI (Ma_phim, Ma_the_loai)
SELECT p.Ma_phim, t.Ma_the_loai
FROM (
    SELECT 'images/hanh-dong/578.jpg' AS poster, 'Hành động' AS the_loai
    UNION ALL SELECT 'images/hanh-dong/doi-san-quy.jpg', 'Hành động'
    UNION ALL SELECT 'images/hanh-dong/hai-phuong.jpg', 'Hành động'
    UNION ALL SELECT 'images/hanh-dong/mua-do.jpg', 'Hành động'
    UNION ALL SELECT 'images/hanh-dong/mua-do.jpg', 'Lịch sử'
    UNION ALL SELECT 'images/hanh-dong/phi-vu-bao-to.jpg', 'Hành động'
    UNION ALL SELECT 'images/hanh-dong/tu-chien-tren-khong.jpg', 'Hành động'
    UNION ALL SELECT 'images/hanh-dong/tu-chien-tren-khong.jpg', 'Lịch sử'
    UNION ALL SELECT 'images/hanh-dong/vay-ham-tren-khong.jpg', 'Hành động'
    UNION ALL SELECT 'images/hoat-hinh/ban-giao-huong-dia-cau.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/ban-giao-huong-dia-cau.jpg', 'Phiêu lưu'
    UNION ALL SELECT 'images/hoat-hinh/big-hero6.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/chuyen-phieu-luu-den-bau-troi.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/conan.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/moana.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/nguoi-dep-toc-may.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/nha-vit-di-cu.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/shin.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/xu-so-cac-nguyen-to.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/hoat-hinh/zootopia.jpg', 'Hoạt hình'
    UNION ALL SELECT 'images/tinh-cam/7-ngay-yeu.jpg', 'Tình cảm'
    UNION ALL SELECT 'images/tinh-cam/cham-vao-hanh-phuc.jpg', 'Tình cảm'
    UNION ALL SELECT 'images/tinh-cam/hen-em-ngay-nhat-thuc.jpg', 'Tình cảm'
    UNION ALL SELECT 'images/tinh-cam/mat-biec.jpg', 'Tình cảm'
    UNION ALL SELECT 'images/tinh-cam/nep-gap.jpg', 'Tình cảm'
    UNION ALL SELECT 'images/tinh-cam/ngay-xua-co-mot-chuyen-tinh.jpg', 'Tình cảm'
    UNION ALL SELECT 'images/phieu-luu/bobita-va-nuoc-nhat-thoi-nguyen-thuy.jpg', 'Phiêu lưu'
    UNION ALL SELECT 'images/phieu-luu/de-men-phieu-luu.jpg', 'Phiêu lưu'
    UNION ALL SELECT 'images/phieu-luu/doremon.jpg', 'Phiêu lưu'
    UNION ALL SELECT 'images/phieu-luu/nobita-va-nguoi-khong-lo-xanh.jpg', 'Phiêu lưu'
    UNION ALL SELECT 'images/phieu-luu/thanh-pho-vang.jpg', 'Phiêu lưu'
    UNION ALL SELECT 'images/phieu-luu/vuong-quoc-nguyech-ngoac.jpg', 'Phiêu lưu'
    UNION ALL SELECT 'images/hai-kich/hai-kich-1.jpg', 'Hài kịch'
    UNION ALL SELECT 'images/hai-kich/hai-kich.jpg', 'Hài kịch'
    UNION ALL SELECT 'images/hai-kich/hanh-dong-1.jpg', 'Hài kịch'
    UNION ALL SELECT 'images/hai-kich/hanh-dong.jpg', 'Hài kịch'
    UNION ALL SELECT 'images/hai-kich/phim-vien-tuong.jpg', 'Hài kịch'
    UNION ALL SELECT 'images/lich-su/song-cung-lich-su.jpg', 'Lịch sử'
    UNION ALL SELECT 'images/lich-su/dat-rung-phuong-nam.jpg', 'Lịch sử'
    UNION ALL SELECT 'images/lich-su/dia-dao.jpg', 'Lịch sử'
    UNION ALL SELECT 'images/co-trang/bach-nhat-de-dang.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/ho-linh-trang-si.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/huyen-tinh-da-trach.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/kieu.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/mac-ly.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/my-nhan.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/phim-a.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/phim-b.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/phim-d.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/phim-e.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/thuong-cong-chua.jpg', 'Cổ trang'
    UNION ALL SELECT 'images/co-trang/truong-an-24-ke.jpg', 'Cổ trang'
) v
JOIN PHIM p ON p.Poster = v.poster
JOIN THE_LOAI t ON t.Ten_the_loai = v.the_loai;

-- 4. Ghế: mỗi phòng 5 hàng (A-B thường, C-D VIP: 6 ghế/hàng; E ghế đôi: 3 ghế)
INSERT INTO GHE (Ma_phong, Ma_loai_ghe, Hang_ghe, So_ghe, Tinh_trang)
SELECT ph.Ma_phong,
       (SELECT lg.Ma_loai_ghe FROM LOAI_GHE lg
         WHERE lg.Ten_loai = CASE WHEN h.n < 2 THEN 'Thường' WHEN h.n < 4 THEN 'VIP' ELSE 'Đôi' END LIMIT 1),
       SUBSTRING('ABCDE', h.n + 1, 1), s.so, 'HOAT_DONG'
FROM PHONG_CHIEU ph
CROSS JOIN (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4) h
CROSS JOIN (SELECT 1 AS so UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6) s
WHERE h.n < 4 OR s.so <= 3;

-- 5. Suất chiếu: mỗi phim đang chiếu có 3 suất liên tiếp (phân đều 4 phòng, không chồng giờ)
INSERT INTO SUAT_CHIEU (Ma_phim, Ma_phong, Thoi_gian_bat_dau, Thoi_gian_ket_thuc, Gia_co_ban, Trang_thai)
SELECT x.Ma_phim, x.Ma_phong, x.bd, DATE_ADD(x.bd, INTERVAL x.Thoi_luong MINUTE), 60000, 'MO_BAN'
FROM (
    SELECT p.Ma_phim, p.Thoi_luong, ph.Ma_phong,
           DATE_ADD(DATE_ADD(CURDATE(), INTERVAL (ngay.d + 3 * ((p.n DIV 4) DIV 5)) DAY),
                    INTERVAL (8 + 3 * ((p.n DIV 4) MOD 5)) HOUR) AS bd
    FROM (SELECT p1.Ma_phim, p1.Thoi_luong,
                 (SELECT COUNT(*) FROM PHIM p2 WHERE p2.Trang_thai = 'DANG_CHIEU' AND p2.Ma_phim < p1.Ma_phim) AS n
          FROM PHIM p1 WHERE p1.Trang_thai = 'DANG_CHIEU') p
    JOIN (SELECT f1.Ma_phong,
                 (SELECT COUNT(*) FROM PHONG_CHIEU f2 WHERE f2.Ma_phong < f1.Ma_phong) AS k
          FROM PHONG_CHIEU f1) ph ON ph.k = p.n MOD 4
    CROSS JOIN (SELECT 1 AS d UNION ALL SELECT 2 UNION ALL SELECT 3) ngay
) x;

-- 6. Khách hàng mẫu: demo@ura.vn / mật khẩu 123456, kèm vài đánh giá
INSERT INTO KHACH_HANG (Ho_ten, Email, So_dien_thoai, Mat_khau_ma_hoa, Ngay_sinh, Khu_vuc, Diem_tich_luy, Tong_chi_tieu, Ma_hang)
VALUES ('Khách Demo', 'demo@ura.vn', '0900000001', '$2b$12$AtECPkzdYvDCTdwC4MDUV.AJUR4Oge4x2MIeJVEFDHEC8c6IIUUIy', '2000-01-01', 'TP.HCM', 0, 0,
        (SELECT Ma_hang FROM HANG_THANH_VIEN ORDER BY Chi_tieu_toi_thieu LIMIT 1));
INSERT INTO DANH_GIA (Ma_khach_hang, Ma_phim, So_sao, Noi_dung, Ngay_danh_gia)
SELECT k.Ma_khach_hang, p.Ma_phim, 5, 'Phim hay, đáng xem!', NOW()
FROM KHACH_HANG k CROSS JOIN (SELECT Ma_phim FROM PHIM WHERE Trang_thai = 'DANG_CHIEU' ORDER BY Ma_phim LIMIT 3) p
WHERE k.Email = 'demo@ura.vn';
