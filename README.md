# FitgearShop Backend CMS (`fitgear-cms`)

Hệ thống quản trị nội dung và API GraphQL cho FitgearShop, xây dựng trên nền tảng WordPress, WooCommerce, Advanced Custom Fields (ACF) và WPGraphQL.

## Yêu cầu môi trường
- **PHP:** `>= 8.3` (bật `declare(strict_types=1)` và typed class constants)
- **WordPress & Plugins:**
    - WooCommerce
    - Advanced Custom Fields (ACF)
    - WPGraphQL
    - WPGraphQL for ACF
    - WPGraphQL WooCommerce (WooGraphQL)

## Cấu trúc Plugin mở rộng (`wp-content/plugins/custom-plugin`)

```text
custom-plugin/
├── config/
│   ├── acf-fields.json                 # Cấu hình nhóm trường ACF (Brand, Category, Product, Tuki Item)
│   └── cpt.json                        # Cấu hình Custom Post Type (tuki_item)
├── src/
│   ├── Plugin.php                      # Điểm đăng ký tập trung các module mở rộng
│   ├── Support/
│   │   ├── InputSanitizer.php          # Chuẩn hóa & kiểm tra dữ liệu đầu vào (Radio "0"/"1", URL, chuỗi, mảng)
│   │   └── TermGraphqlHelper.php       # Fallback resolver wp_termmeta, tạo meta_query và tra cứu Legacy ID
│   ├── GraphQL/
│   │   ├── ProductBrand/
│   │   │   ├── BrandMutationExtension.php
│   │   │   ├── BrandWhereExtension.php
│   │   │   └── BrandIdTypeExtension.php
│   │   └── ProductCategory/
│   │       ├── CategoryMutationExtension.php
│   │       ├── CategoryWhereExtension.php
│   │       └── CategoryIdTypeExtension.php
└── index.php                           # Autoloader PSR-4 (Fitgear\Cms\ -> src/) và khởi chạy Plugin