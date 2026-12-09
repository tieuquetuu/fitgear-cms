# Fitgear CMS (WordPress Backend)

Repository quản lý mã nguồn mở rộng (`wp-content`) cho hệ thống WordPress Headless của FitgearShop, cung cấp dữ liệu cho Frontend và pipeline đồng bộ `fitgear-manage` thông qua WPGraphQL.

## Cấu trúc thư mục

- `wp-content/plugins/custom-plugin/`
    - `index.php`: Plugin tùy chỉnh đăng ký hook và mở rộng chức năng CMS.
    - `acf-fields.json`: Tệp xuất (export) toàn bộ cấu hình Field Groups của Advanced Custom Fields (ACF), bao gồm các meta field cho sản phẩm, thương hiệu (`Fitgear Legacy Product Brand Meta`), danh mục và bài viết.
- `wp-content/themes/custom-theme/`: Theme tối giản phục vụ headless CMS.

## Quy trình cập nhật & đồng bộ ACF Fields

1. **Khi dựng môi trường mới (Import):**
    - Truy cập **WP Admin → ACF → Tools → Import Field Groups**.
    - Chọn tệp `wp-content/plugins/custom-plugin/acf-fields.json` và nhấn **Import JSON**.
2. **Khi chỉnh sửa trường dữ liệu (Export):**
    - Truy cập **WP Admin → ACF → Tools → Export Field Groups**, chọn tất cả các nhóm trường liên quan và xuất ra JSON.
    - Ghi đè vào `wp-content/plugins/custom-plugin/acf-fields.json`.
    - Commit và push thay đổi lên `fitgear-cms` trước, sau đó cập nhật tham chiếu submodule `backend` ở repo gốc `fitgear`.