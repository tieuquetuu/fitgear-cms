# Fitgear CMS (WordPress Headless Backend)

Repository quản lý mã nguồn mở rộng (`wp-content`) cho hệ thống WordPress Headless của **FitgearShop**, đóng vai trò cung cấp dữ liệu qua WPGraphQL cho Frontend và các dịch vụ đồng bộ dữ liệu (`fitgear-manage`).

## Yêu cầu hệ thống

- **PHP:** `>= 8.3` (bắt buộc `declare(strict_types=1)` và typed class constants)
- **WordPress:** `>= 6.4`
- **Plugins cốt lõi:**
    - WooCommerce
    - WPGraphQL
    - WPGraphQL for WooCommerce (WooGraphQL)
    - Advanced Custom Fields (ACF)
    - WPGraphQL for ACF
    - Custom Post Type UI (CPT UI — dùng khi import `cpt.json`)

## Cấu trúc thư mục

```text
backend/
├── README.md
└── wp-content/
    ├── plugins/
    │   └── custom-plugin/
    │       ├── index.php                                   # Entrypoint, kiểm tra PHP >= 8.3 & PSR-4 autoloader
    │       ├── config/
    │       │   ├── acf-fields.json                         # Export cấu hình toàn bộ ACF Field Groups
    │       │   └── cpt.json                                # Export cấu hình Custom Post Types (tuki_item)
    │       └── src/
    │           ├── Plugin.php                              # Điều phối khởi tạo các module mở rộng
    │           ├── Support/
    │           │   ├── InputSanitizer.php                  # Chuẩn hóa & validate dữ liệu đầu vào GraphQL
    │           │   └── TermGraphqlHelper.php               # Tiện ích dùng chung cho Taxonomy (resolver, where, lookup)
    │           └── GraphQL/
    │               ├── ProductBrand/                       # Mở rộng WPGraphQL cho taxonomy product_brand
    │               │   ├── BrandMutationExtension.php
    │               │   ├── BrandWhereExtension.php
    │               │   └── BrandIdTypeExtension.php
    │               ├── ProductCategory/                    # [Kế hoạch] Mở rộng WPGraphQL cho taxonomy product_cat
    │               └── Product/                            # [Kế hoạch] Mở rộng WPGraphQL cho post_type product
    └── themes/
        └── custom-theme/                                   # Theme tối giản phục vụ kiến trúc Headless CMS