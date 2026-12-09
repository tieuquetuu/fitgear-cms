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

## WPGraphQL Custom Extensions

### Product Brand ACF Mutations (`product_brand`)
- **Module:** `wp-content/plugins/custom-plugin/includes/graphql-product-brand-mutations.php` (nạp qua `index.php`).
- **Schema mở rộng:** Thêm input `fitgearLegacyProductBrandMeta` (`info`, `google`) vào `CreateProductBrandInput` và `UpdateProductBrandInput`.
- **Chuẩn hóa dữ liệu:**
    - Các trường Radio nhị phân (`published`, `isSale`) chỉ chấp nhận giá trị `"0"` hoặc `"1"` (`"0"`: Ẩn / Không, `"1"`: Hiện / Có), đồng bộ với `choices` dạng key-value trong `acf-fields.json`.
    - Hỗ trợ cập nhật từng phần (partial update): chỉ ghi các trường con được truyền trong payload, giữ nguyên các trường còn lại.
- **Lưu trữ & Resolver:**
    - Ghi đồng thời qua ACF sub-field keys (`group_6b0b8a2609179`) và `wp_termmeta` (`fg_info_*`, `fg_google_*`).
    - Đăng ký fallback resolver qua hook `graphql_resolve_field` cho `FitgearLegacyProductBrandMetaInfo` và `FitgearLegacyProductBrandMetaGoogle` để đảm bảo trả về đầy đủ dữ liệu khi `wp-graphql-woocommerce` resolve đối tượng `ProductBrand`.

### Product Brand ACF Query Filters (`productBrands`)
- **Module:** `wp-content/plugins/custom-plugin/includes/graphql-product-brand-where.php` (nạp qua `index.php`).
- **Schema mở rộng:** Thêm `fitgearLegacyProductBrandMeta: Fitgear9yMnTm4NSzvG9rrwjM2ec8xZgh1cafXH8` vào `*ToPr9yMnTm4NSzvG9rrwjM2ec8xZgh1cafXH8`.
- **Các tham số hỗ trợ (mặc định chuỗi rỗng `""` hoặc mảng rỗng `[]`):**
    - `search` (`String`): Lọc `LIKE %...%` trên `fg_info_name`.
    - `name` (`[String]`): Lọc chính xác (`IN`) trên `fg_info_name`.
    - `nameLike` (`String`): Lọc `LIKE %...%` trên `fg_info_name`.
    - `parent` (`[String]`): Lọc chính xác (`IN`) trên `fg_info_parent`.
    - `slug` (`[String]`): Lọc chính xác (`IN`) trên `fg_info_key`.
    - `include` (`[String]`): Bao gồm các term có `fg_info_id` nằm trong danh sách (`IN`).
    - `exclude` (`[String]`): Loại trừ các term có `fg_info_id` nằm trong danh sách (`NOT IN` hoặc `NOT EXISTS`).