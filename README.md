# URA CINEMA – website đặt vé xem phim (PHP thuần, hướng đối tượng)

## Cài đặt
1. Cần PHP 8.0 trở lên (bật mysqli) và MySQL / MariaDB (ví dụ XAMPP).
2. Tạo database `cinema`, nhập file `sql/cinema.sql`.
3. Nếu mật khẩu MySQL khác rỗng: sửa 4 dòng hằng số đầu file `ma_nguon/nen/CoSoDuLieu.php`.
4. Đặt thư mục dự án vào `htdocs`, mở:
   - Khách xem phim: `/index.php`
   - Quản trị: `/quantri/index.php` (tài khoản `cam` hoặc `phuc`)
   - Nhân viên bán vé: `/nhanvien/index.php` (tài khoản `hao`, `khang`, `huy`)
   - Mật khẩu của các tài khoản nhân viên trong file SQL: `123456`

Muốn xem lỗi chi tiết khi đang làm bài: trong `ma_nguon/khoidong.php`, đặt dòng `set_exception_handler(...)` thành chú thích.

## Cấu trúc thư mục
```
index.php            cổng vào của khách        (index.php?trang=chi_tiet_phim&id=3)
quantri/index.php    cổng vào quản trị         (quantri/index.php?trang=phim)
nhanvien/index.php   cổng vào nhân viên        (nhanvien/index.php?trang=ban_ve)
css/                 các file CSS
images/              ảnh (poster, ảnh đại diện)
sql/                 cơ sở dữ liệu
ma_nguon/
  khoidong.php       tự nạp lớp + tiêu đề bảo mật
  nen/               lớp nền: CoSoDuLieu, Phien, DieuKhien, MauHtml, BoLoc
  dulieu/            lớp làm việc với bảng (SQL): Phim, TheLoai, SuatChieu, KhachHang, NhanVien, DonHang, Ve, Voucher, GioVe
  dieukhien/         DieuKhienKhach, DieuKhienQuanTri, DieuKhienNhanVien (mỗi hàm = một trang)
  giaodien/          các file .html (khach/, quantri/, nhanvien/, chung/)
```
Luồng chạy: `index.php` → bộ điều khiển (đọc `?trang=...`) → lớp dữ liệu (SQL) → file `.html` hiển thị.

## Quy ước đặt tên
- Tên lớp, tên file lớp: `ChuHoaDauTu` (ví dụ `DonHang.php`). Tên hàm: `chuThuongDauTu` (ví dụ `layTheoRap`).
- Biến, khóa mảng, tên trang, tên file `.html`: `chu_thuong_gach_duoi` (ví dụ `ma_phim`, `chi_tiet_phim.html`).
- Tên bảng trong SQL: chữ thường (`phim`, `don_dat_ve`). Tên cột trong SQL giữ như file SQL (`Ma_phim`), nhưng dữ liệu lấy ra
  từ `CoSoDuLieu` luôn có khóa chữ thường (`$phim['ma_phim']`).
- Hằng số: `CHU_HOA`. Mã trạng thái trong CSDL: `CHU_HOA` (`DANG_CHIEU`, `DA_THANH_TOAN`).

## Viết file giao diện .html
```
{{ten}}                   in giá trị (tự chống XSS);  {{phim.ten_phim}} lấy phần tử con
{{gia|tien}}              in sau khi định dạng: tien, ngay, ngay_gio, gio, chu_hoa, ten_tt, mau_tt, phuong_thuc, anh_quan_tri
{{#ds}} ... {{/ds}}       ds là danh sách: lặp từng phần tử;  ds là giá trị đúng: hiện 1 lần
{{^ds}} ... {{/ds}}       hiện khi ds rỗng / sai / không có
{{> khach/the_phim}}      chèn file giaodien/khach/the_phim.html
{{{noi_dung_trang}}}      in nguyên văn (chỉ dùng cho HTML do chính mình tạo)
```
Mọi form `POST` phải có `<input type="hidden" name="csrf" value="{{csrf}}">`.

## Thêm một trang mới (ví dụ trang "Liên hệ" cho khách)
1. Trong `DieuKhienKhach.php`: thêm `'lien_he'` vào `$cac_trang`, viết hàm `public function lienHe()` gọi `$this->hienThi('lien_he', [...])`.
2. Tạo `ma_nguon/giaodien/khach/lien_he.html`.
3. Mở `index.php?trang=lien_he`.

## Các biện pháp bảo mật
- SQL luôn dùng tham số `?` (chống SQL injection); chống XSS tự động khi in dữ liệu; mật khẩu băm bằng `password_hash`.
- Mọi form POST kiểm tra mã `csrf`; thao tác làm thay đổi dữ liệu chỉ nhận bằng POST.
- Dữ liệu GET/POST luôn ép về đúng kiểu qua các hàm `get`, `getSo`, `post`, `postSo`, `postMang` của `DieuKhien`.
- Phiên làm việc: cookie `HttpOnly` + `SameSite`, đổi mã phiên sau khi đăng nhập; sai mật khẩu 5 lần thì khóa 5 phút.
- Tải ảnh: kiểm tra bằng nội dung thật của file, giới hạn dung lượng, đặt tên ngẫu nhiên, cấm chạy PHP trong thư mục ảnh.
- Thư mục `ma_nguon/` và `sql/` bị chặn truy cập trực tiếp bằng `.htaccess`.
