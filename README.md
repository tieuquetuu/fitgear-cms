# FitgearShop Backend CMS (`fitgear-cms`)

Hệ thống quản trị nội dung (CMS), quản lý tồn kho đồng bộ đa kênh và API GraphQL cho **FitgearShop**, vận hành trên nền tảng WordPress, WooCommerce, Advanced Custom Fields (ACF) và hệ sinh thái WPGraphQL.

---

## 1. Yêu cầu kỹ thuật & Plugins bắt buộc

### Môi trường máy chủ
- **PHP:** `>= 8.3` (bắt buộc — plugin sử dụng `declare(strict_types=1)`, typed class constants và first-class callable syntax).
- **WordPress:** `>= 6.4`
- **Cơ sở dữ liệu:** MySQL `8.0+` hoặc MariaDB `10.11+`

### Plugins WordPress phụ thuộc
| Plugin | Vai trò trong hệ thống |
| :--- | :--- |
| **WooCommerce** | Quản lý sản phẩm (`product`), danh mục (`product_cat`), đơn hàng và biến thể |
| **Advanced Custom Fields (ACF)** | Quản lý các nhóm metadata kế thừa và dữ liệu đồng bộ kho Tuki |
| **Custom Post Type UI (CPT UI)** | Đăng ký Custom Post Type `tuki_item` (*Mã hàng kho*) |
| **WPGraphQL** | Cung cấp lõi GraphQL API (`/graphql`) |
| **WPGraphQL for ACF** | Ánh xạ các Field Group của ACF vào GraphQL Schema |
| **WPGraphQL WooCommerce (WooGraphQL)** | Mở rộng schema cho `Product`, `ProductCategory`, `ProductBrand` |
| **Fitgear Custom Plugin** (`custom-plugin`) | Plugin mở rộng custom mutations, bộ lọc `where`, tra cứu `idType` và fallback resolvers |

---

## 2. Cấu trúc thư mục Backend & Plugin

Repository `backend/` là Git submodule `fitgear-cms` của dự án `fitgear`. Toàn bộ mã nguồn mở rộng nghiệp vụ được đóng gói tại `wp-content/plugins/custom-plugin`:

```text
backend/
├── README.md                                       # Tài liệu kỹ thuật hệ thống Backend CMS
└── wp-content/
    ├── themes/
    │   └── custom-theme/                           # Theme tùy chỉnh tối giản phục vụ Headless CMS
    └── plugins/
        └── custom-plugin/                          # Fitgear Custom Plugin
            ├── index.php                           # Kiểm tra phiên bản PHP >= 8.3, PSR-4 Autoloader (Fitgear\Cms\ -> src/) & bootstrap
            ├── config/
            │   ├── acf-fields.json                 # Cấu hình export 6 nhóm trường ACF
            │   └── cpt.json                        # Cấu hình export Custom Post Type tuki_item
            └── src/
                ├── Plugin.php                      # Điều phối đăng ký toàn bộ 18 GraphQL extensions
                ├── Support/
                │   ├── InputSanitizer.php          # Chuẩn hóa & kiểm tra tính hợp lệ dữ liệu đầu vào GraphQL
                │   ├── TermGraphqlHelper.php       # Fallback resolver wp_termmeta, meta_query & tra cứu Legacy ID (Taxonomy)
                │   └── PostGraphqlHelper.php       # Fallback resolver wp_postmeta, meta_query & tra cứu/kiểm tra trùng Unique Meta (Post/CPT)
                └── GraphQL/
                    ├── Category/                   # Mở rộng taxonomy category (fitgearLegacyNewCategoryMeta)
                    │   ├── NewCategoryIdTypeExtension.php
                    │   ├── NewCategoryMutationExtension.php
                    │   └── NewCategoryWhereExtension.php
                    ├── Post/                       # Mở rộng post_type post (fitgearLegacyNewMeta)
                    │   ├── NewIdTypeExtension.php
                    │   ├── NewMutationExtension.php
                    │   └── NewWhereExtension.php
                    ├── Product/                    # Mở rộng post_type product (fitgearLegacyProductMeta)
                    │   ├── ProductIdTypeExtension.php
                    │   ├── ProductMutationExtension.php
                    │   └── ProductWhereExtension.php
                    ├── ProductBrand/               # Mở rộng taxonomy product_brand (fitgearLegacyProductBrandMeta)
                    │   ├── BrandIdTypeExtension.php
                    │   ├── BrandMutationExtension.php
                    │   └── BrandWhereExtension.php
                    ├── ProductCategory/            # Mở rộng taxonomy product_cat (fitgearLegacyProductCategoryMeta)
                    │   ├── CategoryIdTypeExtension.php
                    │   ├── CategoryMutationExtension.php
                    │   └── CategoryWhereExtension.php
                    └── TukiItem/                   # Mở rộng CPT tuki_item (fitgearTukiItemMeta)
                        ├── TukiItemIdTypeExtension.php
                        ├── TukiItemMutationExtension.php
                        └── TukiItemWhereExtension.php
```

---

## 3. Quy trình cài đặt, cấu hình & làm mới Schema

### Bước 1: Kích hoạt Theme & Plugin
1. Đảm bảo toàn bộ các plugin phụ thuộc ở Mục 1 đã được cài đặt và kích hoạt.
2. Vào **WP Admin → Appearance → Themes**, kích hoạt **Custom Theme**.
3. Vào **WP Admin → Plugins**, kích hoạt **Fitgear Custom Plugin**. Nếu máy chủ chạy phiên bản PHP thấp hơn `8.3`, plugin sẽ tự động dừng nạp và hiển thị cảnh báo trong trang quản trị.

### Bước 2: Import cấu hình Custom Post Type & ACF
1. **Import CPT `tuki_item`:** Vào **CPT UI → Tools → Import Post Types**, dán nội dung tệp `config/cpt.json` và nhấn **Import**.
2. **Import ACF Field Groups:** Vào **ACF → Tools → Import Field Groups**, chọn tệp `config/acf-fields.json` và nhấn **Import JSON**.

### Bước 3: Kiểm tra ánh xạ GraphQL trong ACF
Đảm bảo cả 6 nhóm trường ACF đều đã bật **Show in GraphQL** và ánh xạ đúng kiểu GraphQL tương ứng trong giao diện chỉnh sửa Field Group:

| Field Group | Key | Đối tượng gắn | GraphQL Field Name | GraphQL Type |
| :--- | :--- | :--- | :--- | :--- |
| **Fitgear Legacy New Category Meta** | `group_6b1b20c0a0001` | Taxonomy: `category` | `fitgearLegacyNewCategoryMeta` | `Category` |
| **Fitgear Legacy New Meta** | `group_6b1c30a0b0001` | Post Type: `post` | `fitgearLegacyNewMeta` | `Post` |
| **Fitgear Legacy Product Brand Meta** | `group_6b0b8a2609179` | Taxonomy: `product_brand` | `fitgearLegacyProductBrandMeta` | `ProductBrand` |
| **Fitgear Legacy Product Category Meta** | `group_6b0b930bd208e` | Taxonomy: `product_cat` | `fitgearLegacyProductCategoryMeta` | `ProductCategory` |
| **Fitgear Legacy Product Meta** | `group_6b0435c2d7e0a` | Post Type: `product` | `fitgearLegacyProductMeta` | `Product` |
| **Fitgear Tuki Item Meta** | `group_6b10a1c0d1001` | Post Type: `tuki_item` | `fitgearTukiItemMeta` | `TukiItem` |

### Bước 4: Làm mới GraphQL Schema
Sau mỗi lần cập nhật mã nguồn PHP, chỉnh sửa ACF Field Group hoặc import cấu hình mới:
1. Vào **WP Admin → GraphQL → Settings** và nhấn **Save Changes** để tái tạo Schema.
2. Nếu hệ thống có bật **WPGraphQL Smart Cache**, thực hiện xóa cache trước khi kiểm thử trên **GraphiQL IDE**.

---

## 4. Tài liệu API WPGraphQL mở rộng

Tất cả các mutation đều hỗ trợ **cập nhật từng phần (partial update)**: chỉ những trường có mặt trong payload gửi lên mới được ghi đè, các trường còn lại giữ nguyên giá trị hiện có trong cơ sở dữ liệu.

---

### 4.1. Danh mục bài viết / tin tức (`category` — `fitgearLegacyNewCategoryMeta`)

#### Cấu trúc dữ liệu
- **Nhóm `info` (`fg_info`):**
  - `name` (`String` — `fg_info_name`): Tên danh mục bài viết trên hệ thống cũ.
  - `id` (`String` — `fg_info_id`): ID danh mục từ hệ thống cũ (**duy nhất trong taxonomy `category`**).
  - `key` (`String` — `fg_info_key`): Slug/Key hiện tại trên hệ thống cũ.
  - `oldKey` (`String` — `fg_info_old_key`): Old Key điều hướng cũ.
  - `oldKeyRoot` (`String` — `fg_info_old_key_root`): Old Key Root gốc.
  - `type` (`String` — `fg_info_type`): Loại danh mục (VD: `"2"`).
  - `parent` (`String` — `fg_info_parent`): ID danh mục cha trên hệ thống cũ.
  - `ordering` (`String` — `fg_info_ordering`): Thứ tự sắp xếp.
  - `published` (`String` — `fg_info_published`): Trạng thái hiển thị (`"0"`: Ẩn, `"1"`: Hiện).
  - `isSale` (`String` — `fg_info_is_sale`): Trạng thái khuyến mãi (`"0"`: Không, `"1"`: Có).
  - `home` (`String` — `fg_info_home`): Hiển thị trang chủ (`"0"`: Ẩn, `"1"`: Hiện).
  - `image` (`String` — `fg_info_image`): URL hình ảnh đại diện.
  - `banner` (`String` — `fg_info_banner`): URL hình banner.
  - `link` (`String` — `fg_info_link`): URL liên kết điều hướng.
  - `icon` (`String` — `fg_info_icon`): URL icon chính.
  - `icon2` (`String` — `fg_info_icon2`): URL icon phụ.
  - `ads` (`String` — `fg_info_ads`): URL hình quảng cáo.
- **Nhóm `google` (`fg_google`):**
  - `title` (`String` — `fg_google_title`): Tiêu đề Google SEO.
  - `keywords` (`String` — `fg_google_keywords`): Từ khóa Google SEO.
  - `description` (`String` — `fg_google_description`): Mô tả Google SEO.

#### Các thao tác GraphQL hỗ trợ
1. **Mutation (`createCategory`, `updateCategory`):** Nhận trường `fitgearLegacyNewCategoryMeta: { info, google }`, tự động sanitize, kiểm tra trùng lặp `fg_info_id`, ghi đồng bộ `wp_termmeta` + ACF và xóa cache term.
2. **Lọc danh sách (`categories(where: { fitgearLegacyNewCategoryMeta })`):**
   - Áp dụng trên `RootQuery -> Category` và `Post -> Category`.
   - Tham số lọc: `home` (`"0"` | `"1"`), `published` (`"0"` | `"1"`), `include` (`[String]` khớp `fg_info_id`), `exclude` (`[String]` loại trừ theo `fg_info_id`), `name` (`[String]` khớp chính xác `fg_info_name`), `parent` (`[String]`), `type` (`[String]`), `search` (`String` tìm mờ `LIKE` trên `fg_info_name`).
3. **Tra cứu đơn (`category(id, idType: LEGACY_NEW_CATEGORY_ID)`):** Tra cứu danh mục bài viết theo `fg_info_id`.

```graphql
query GetAndFilterNewCategories {
  singleCategory: category(id: "12", idType: LEGACY_NEW_CATEGORY_ID) {
    databaseId
    name
    slug
    fitgearLegacyNewCategoryMeta {
      info {
        id
        name
        key
        oldKey
        published
        home
      }
      google {
        title
        keywords
        description
      }
    }
  }

  filteredCategories: categories(
    where: {
      hideEmpty: false
      fitgearLegacyNewCategoryMeta: {
        published: "1"
        home: "1"
      }
    }
  ) {
    nodes {
      databaseId
      name
      fitgearLegacyNewCategoryMeta {
        info {
          id
          name
          ordering
        }
      }
    }
  }
}
```

---

### 4.2. Bài viết / tin tức (`post` — `fitgearLegacyNewMeta`)

#### Cấu trúc dữ liệu
- **Nhóm `info` (`fg_info`):**
  - `id` (`String` — `fg_info_id`): ID bài viết từ hệ thống cũ (**duy nhất trong `post_type: post`**).
  - `userId` (`String` — `fg_info_user_id`): ID tác giả trên hệ thống cũ.
  - `key` (`String` — `fg_info_key`): Slug/Key định danh bài viết trên hệ thống cũ.
  - `published` (`String` — `fg_info_published`): Trạng thái hiển thị (`"0"`: Ẩn, `"1"`: Hiện).
  - `createAt` (`String` — `fg_info_create_at`): Ngày tạo trên hệ thống cũ.
  - `updateAt` (`String` — `fg_info_update_at`): Thời điểm cập nhật trên hệ thống cũ.
  - `url` (`String` — `fg_info_url`): Đường dẫn URL bài viết cũ.
- **Nhóm `description` (`fg_desc`):**
  - `title` (`String` — `fg_desc_title`): Tiêu đề bài viết hệ thống cũ.
  - `categoryId` (`String` — `fg_desc_category_id`): ID danh mục bài viết trên hệ thống cũ.
  - `image` (`String` — `fg_desc_image`): Tên file hình ảnh đại diện (không yêu cầu URL đầy đủ).
  - `thumbnailSrc` (`String` — `fg_desc_thumbnail_src`): Đường dẫn URL hình ảnh đại diện.
  - `description` (`String` — `fg_desc_description`): Mô tả ngắn bài viết.
  - `content` (`String` — `fg_desc_content`): Nội dung chi tiết bài viết (HTML).
- **Nhóm `google` (`fg_google`):**
  - `title` (`String` — `fg_google_title`): Tiêu đề Google SEO.
  - `keywords` (`String` — `fg_google_keywords`): Từ khóa Google SEO.
  - `description` (`String` — `fg_google_description`): Mô tả Google SEO.

#### Các thao tác GraphQL hỗ trợ (`NewIdTypeExtension`, `NewMutationExtension`, `NewWhereExtension`)
1. **Mutation (`createPost`, `updatePost`):** Nhận trường `fitgearLegacyNewMeta: { info, description, google }`, tự động sanitize dữ liệu đầu vào (cho phép HTML sạch ở `content`, tên file ở `image`, kiểm tra URL ở `url`/`thumbnailSrc`), kiểm tra trùng lặp `fg_info_id`, ghi đồng bộ `wp_postmeta` + ACF và xóa cache bài viết.
2. **Lọc danh sách (`posts(where: { fitgearLegacyNewMeta })`):**
   - Áp dụng trên `RootQueryToPostConnectionWhereArgs`, `CategoryToPostConnectionWhereArgs`, `TagToPostConnectionWhereArgs` và `UserToPostConnectionWhereArgs`.
   - Tham số lọc:
     - `include` (`[String]`): Khớp danh sách `fg_info_id` (`IN`).
     - `exclude` (`[String]`): Loại trừ danh sách `fg_info_id` (`NOT IN`).
     - `published` (`"0"` | `"1"`): Lọc trạng thái hiển thị `fg_info_published`.
     - `categoryId` (`[String]`): Lọc theo danh sách ID danh mục cũ `fg_desc_category_id` (`IN`).
     - `userId` (`[String]`): Lọc theo danh sách ID tác giả cũ `fg_info_user_id` (`IN`).
     - `key` (`[String]`): Lọc theo danh sách slug/key bài viết cũ `fg_info_key` (`IN`).
     - `search` (`String`): Tìm kiếm mờ (`LIKE %...%`) đồng thời trên `fg_desc_title`, `fg_desc_description` và `fg_desc_content`.
3. **Tra cứu đơn (`post(id, idType: LEGACY_NEW_ID)`):** Tra cứu bài viết/tin tức theo `fg_info_id`.

```graphql
query GetAndFilterLegacyNews {
  singlePost: post(id: "17925", idType: LEGACY_NEW_ID) {
    databaseId
    title
    fitgearLegacyNewMeta {
      info {
        id
        userId
        key
        published
        createAt
        updateAt
        url
      }
      description {
        title
        categoryId
        image
        thumbnailSrc
        description
        content
      }
      google {
        title
        keywords
        description
      }
    }
  }

  filteredPosts: posts(
    where: {
      fitgearLegacyNewMeta: {
        published: "1"
        categoryId: ["30"]
        search: "FiiO R7"
      }
    }
  ) {
    nodes {
      databaseId
      title
      fitgearLegacyNewMeta {
        info {
          id
          published
        }
        description {
          categoryId
          thumbnailSrc
        }
      }
    }
  }
}
```

---

### 4.3. Thương hiệu sản phẩm (`product_brand` — `fitgearLegacyProductBrandMeta`)

#### Cấu trúc dữ liệu
- **Nhóm `info` (`fg_info`):**
  - `name` (`String` — `fg_info_name`): Tên thương hiệu.
  - `id` (`String` — `fg_info_id`): ID thương hiệu từ hệ thống cũ.
  - `key` (`String` — `fg_info_key`): Key/slug định danh thương hiệu.
  - `published` (`String` — `fg_info_published`): Trạng thái hiển thị (`"0"`: Ẩn, `"1"`: Hiện).
  - `isSale` (`String` — `fg_info_is_sale`): Trạng thái khuyến mãi (`"0"`: Không, `"1"`: Có).
  - `image` (`String` — `fg_info_image`): URL hình ảnh đại diện thương hiệu.
  - `link` (`String` — `fg_info_link`): URL liên kết thương hiệu.
  - `parent` (`String` — `fg_info_parent`): ID thương hiệu cha.
- **Nhóm `google` (`fg_google`):**
  - `title` (`String` — `fg_google_title`): Tiêu đề SEO.
  - `keywords` (`String` — `fg_google_keywords`): Từ khóa SEO.
  - `description` (`String` — `fg_google_description`): Mô tả SEO.

#### Các thao tác GraphQL hỗ trợ
1. **Mutation (`createProductBrand`, `updateProductBrand`):** Nhận trường `fitgearLegacyProductBrandMeta: { info, google }`.
2. **Lọc danh sách (`productBrands(where: { fitgearLegacyProductBrandMeta })`):**
   - Áp dụng trên `RootQuery -> ProductBrand` và `Product -> ProductBrand`.
   - Tham số lọc: `search` (LIKE trên `fg_info_name`), `name` (`[String]`), `nameLike` (`String`), `parent` (`[String]`), `slug` (`[String]` khớp `fg_info_key`), `include` (`[String]` khớp `fg_info_id`), `exclude` (`[String]` loại trừ theo `fg_info_id`).
3. **Tra cứu đơn (`productBrand(id, idType: LEGACY_BRAND_ID)`):** Tra cứu thương hiệu theo `fg_info_id`.

```graphql
query GetBrandByLegacyId {
  productBrand(id: "210", idType: LEGACY_BRAND_ID) {
    databaseId
    name
    fitgearLegacyProductBrandMeta {
      info {
        id
        name
        key
        published
        isSale
      }
      google {
        title
      }
    }
  }
}
```

---

### 4.4. Danh mục sản phẩm (`product_cat` — `fitgearLegacyProductCategoryMeta`)

#### Cấu trúc dữ liệu
- **Nhóm `info` (`fg_info`):**
  - `name` (`String` — `fg_info_name`), `id` (`String` — `fg_info_id`), `key` (`String` — `fg_info_key`), `type` (`String` — `fg_info_type`), `parent` (`String` — `fg_info_parent`), `ordering` (`String` — `fg_info_ordering`).
  - `published` (`String` — `fg_info_published`: `"0"` | `"1"`), `isSale` (`String` — `fg_info_is_sale`: `"0"` | `"1"`), `home` (`String` — `fg_info_home`: `"0"` | `"1"`).
  - `image` (`String` — `fg_info_image`), `ads` (`String` — `fg_info_ads`), `icon` (`String` — `fg_info_icon`), `icon2` (`String` — `fg_info_icon2`).
- **Nhóm `google` (`fg_google`):** `title`, `keywords`, `description`.

#### Các thao tác GraphQL hỗ trợ
1. **Mutation (`createProductCategory`, `updateProductCategory`):** Nhận trường `fitgearLegacyProductCategoryMeta: { info, google }`.
2. **Lọc danh sách (`productCategories(where: { fitgearLegacyProductCategoryMeta })`):**
   - Áp dụng trên `RootQuery -> ProductCategory`, `Product -> ProductCategory` và `ProductCategory -> ProductCategory`.
   - Tham số lọc: `search`, `name`, `nameLike`, `parent`, `slug`, `include`, `exclude`, `type` (`[String]`), `published` (`"0"` | `"1"`), `home` (`"0"` | `"1"`), `isSale` (`"0"` | `"1"`).
3. **Tra cứu đơn (`productCategory(id, idType: LEGACY_CATEGORY_ID)`):** Tra cứu danh mục theo `fg_info_id`.

```graphql
query FilterCategories {
  productCategories(
    where: {
      fitgearLegacyProductCategoryMeta: {
        published: "1"
        home: "1"
        type: ["audio"]
      }
    }
  ) {
    nodes {
      databaseId
      name
      fitgearLegacyProductCategoryMeta {
        info {
          id
          name
          ordering
          home
        }
      }
    }
  }
}
```

---

### 4.5. Sản phẩm (`product` — `fitgearLegacyProductMeta`)

#### Cấu trúc dữ liệu
- **Nhóm `info` (`fg_info`):** `id`, `userId`, `stock`, `showSize`, `price`, `priceRegular`, `priceSale`, `url`, `thumbnailSrc`, `published`, `hot`, `homeSale`, `homeSapve`.
- **Nhóm `description` (`fg_desc`):** `title`, `title2`, `categoryId`, `brandId`, `warranty`, `status`, `gift`, `linkYt`, `content`, `contentKt`.
- **Nhóm `google` (`fg_google`):** `title`, `keywords`, `description`.
- **Nhóm `sizes` (`fg_size` — Repeater):** `name`, `id`, `productId`, `default`, `kho`, `price`, `priceRegular`, `priceSale`, `thumbnailSrc`, `tukiCode`.
- **Nhóm `colors` (`fg_color` — Repeater):** `name`, `id`, `productId`, `color`, `default`, `stock`, `kho`, `tukiCode`, `price`, `priceRegular`, `priceSale`, kèm nested repeater `files` (`id`, `name`, `colorId`, `src`, `ordering`).

#### Các thao tác GraphQL hỗ trợ (`ProductIdTypeExtension`, `ProductMutationExtension`, `ProductWhereExtension`)
1. **Mutation (`createProduct`, `updateProduct`):** Nhận trường `fitgearLegacyProductMeta: { info, description, google, sizes, colors }`, hỗ trợ đồng bộ repeater biến thể size/màu sắc và thư viện ảnh con.
2. **Lọc danh sách (`products(where: { fitgearLegacyProductMeta })`):** Lọc sản phẩm theo metadata kế thừa (`search`, `id`, `categoryId`, `brandId`, `stock`, `published`, `hot`, `homeSale`, `homeSapve`, `showSize`, `status`, `tukiCode`).
3. **Tra cứu đơn (`product(id, idType: LEGACY_PRODUCT_ID)`):** Tra cứu sản phẩm theo `fg_info_id`.

---

### 4.6. Mã hàng kho Tuki (`tuki_item` — `fitgearTukiItemMeta`)

Custom Post Type `tuki_item` lưu trữ danh mục mã hàng tồn kho từ phần mềm quản lý bán hàng Tuki để đối chiếu với sản phẩm trên FitgearShop CMS, Shopee1 và TikTok Shop.

#### Cấu trúc dữ liệu
1. **Nhóm `info` (`fg_tuki_info` — Dữ liệu kho Tuki):**
   - `maHang` (`String` — `fg_tuki_info_ma_hang`): **Bắt buộc khi tạo mới & duy nhất toàn bảng `tuki_item`**.
   - `nhomHang` (`String` — `fg_tuki_info_nhom_hang`): Nhóm hàng Tuki.
   - `dvt` (`String` — `fg_tuki_info_dvt`): Đơn vị tính.
   - `tenMatHang` (`String` — `fg_tuki_info_ten_mat_hang`): Tên mặt hàng trong kho Tuki.
   - `giaBan` (`Float` — `fg_tuki_info_gia_ban`): Giá bán niêm yết (`>= 0`).
   - `tonKho` (`Int` — `fg_tuki_info_ton_kho`): Tồn kho thực tế (`>= 0`).
   - `tonDemo` (`Int` — `fg_tuki_info_ton_demo`): Tồn hàng demo/trưng bày (`>= 0`).
   - `isDemoCode` (`Boolean` — `fg_tuki_info_is_demo_code`): Đánh dấu mã Demo chuyên biệt (`DM*`/`FG*`).
   - `lastSyncedAt` (`String` — `fg_tuki_info_last_synced_at`): Dấu thời gian lần đồng bộ gần nhất.
   - `ghiChuKho` (`String` — `fg_tuki_info_ghi_chu_kho`): Ghi chú nội bộ kho.
2. **Nhóm `link` (`fg_tuki_link` — Liên kết sản phẩm Web):**
   - `linkStatus` (`String` — `fg_tuki_link_link_status`): Chỉ chấp nhận `"unlinked"`, `"auto_matched"`, `"linked"`, `"ignored"`.
   - `wpProduct` (`Int` — `fg_tuki_link_wp_product`): ID bài viết thuộc `post_type: product` trên FitgearShop CMS (truyền `0` hoặc `null` để gỡ liên kết).
   - `legacyProductId` (`String` — `fg_tuki_link_legacy_product_id`): Product ID trên hệ thống web cũ.
   - `legacyColorId` (`String` — `fg_tuki_link_legacy_color_id`): Color ID trên hệ thống web cũ.
   - `legacySizeId` (`String` — `fg_tuki_link_legacy_size_id`): Size ID trên hệ thống web cũ.
   - `ghiChu` (`String` — `fg_tuki_link_ghi_chu`): Ghi chú đối chiếu.
3. **Nhóm `shopee1` (`fg_tuki_shopee1` — BigSeller Shopee1):**
   - `itemId` (`String`), `variationId` (`String`), `tonKho` (`Int`), `tenSanPham` (`String`), `thongTinPhanLoai` (`String`), `giaBan` (`Float`).
4. **Nhóm `tiktok` (`fg_tuki_tiktok` — BigSeller TikTok):**
   - `productId` (`String`), `skuId` (`String`), `tonKho` (`Int`), `tenSanPham` (`String`), `thongTinPhanLoai` (`String`), `giaBan` (`Float`).

#### Các thao tác GraphQL hỗ trợ
1. **Mutation (`createTukiItem`, `updateTukiItem`):** Nhận trường `fitgearTukiItemMeta: { info, link, shopee1, tiktok }`.
2. **Lọc danh sách (`tukiItems(where: { fitgearTukiItemMeta })`):**
   - `search` (`String`): Tìm mờ (`LIKE`) đồng thời trên `maHang` và `tenMatHang`.
   - `maHang` (`[String]`), `maHangLike` (`String`), `nhomHang` (`[String]`).
   - `isDemoCode` (`Boolean`), `linkStatus` (`[String]`), `wpProduct` (`[Int]`), `legacyProductId` (`[String]`).
   - `shopee1ItemId` (`[String]`), `tiktokProductId` (`[String]`), `hasShopee1` (`Boolean`), `hasTiktok` (`Boolean`).
3. **Tra cứu đơn (`tukiItem(id, idType: MA_HANG)`):** Tra cứu trực tiếp mã hàng kho theo `fg_tuki_info_ma_hang`.

```graphql
query GetAndFilterTukiItems {
  singleItem: tukiItem(id: "STAX000001", idType: MA_HANG) {
    databaseId
    title
    fitgearTukiItemMeta {
      info {
        maHang
        tenMatHang
        tonKho
        tonDemo
        giaBan
        isDemoCode
      }
      link {
        linkStatus
        legacyProductId
      }
      shopee1 {
        itemId
        tonKho
      }
      tiktok {
        productId
        tonKho
      }
    }
  }

  matchedItems: tukiItems(
    where: {
      fitgearTukiItemMeta: {
        linkStatus: ["linked", "auto_matched"]
        isDemoCode: false
        hasShopee1: true
      }
    }
  ) {
    nodes {
      databaseId
      fitgearTukiItemMeta {
        info {
          maHang
          tonKho
        }
      }
    }
  }
}
```

---

## 5. Quy ước kiến trúc & Xử lý lỗi

- **Cơ chế ghi song song (Dual-Write):** Mọi mutation đều cập nhật đồng thời qua `update_field($fieldKey, ...)` của ACF và `update_term_meta` / `update_post_meta` cho cả meta key thực (`fg_*`) lẫn meta reference key (`_fg_*`), đảm bảo dữ liệu hiển thị đồng nhất trên WP Admin lẫn GraphQL.
- **Fallback Resolver (`graphql_resolve_field`):** `TermGraphqlHelper`, `PostGraphqlHelper` và các class `*MutationExtension::resolveFallbackFields` tự động đọc trực tiếp từ bảng `wp_termmeta` / `wp_postmeta` nếu `wp-graphql-acf` trả về `null` hoặc trả về cấu trúc mảng cho trường Radio/Select.
- **Xử lý lỗi chuẩn GraphQL:**
  - Các lỗi vi phạm dữ liệu đầu vào (thiếu trường bắt buộc, trùng `maHang` hoặc trùng `fg_info_id`, sai định dạng URL, số âm, sai enum, sai `wpProduct`) ném `GraphQL\Error\UserError` với thông báo tiếng Việt rõ ràng cho client.
  - Các ngoại lệ hệ thống bất ngờ được ghi chi tiết vào PHP error log với tiền tố `[Fitgear Custom Plugin]` và trả về thông báo an toàn cho client.

---

## 6. Quy trình Git Workflow (Submodule `fitgear-cms`)

Khi có thay đổi mã nguồn hoặc cấu hình trong thư mục `backend/`:

```bash
# 1. Commit & push tại submodule backend (fitgear-cms)
cd backend
git status
git add -A
git commit -m "feat(graphql-post): add legacy new meta support and update docs"
git push

# 2. Quay về thư mục gốc fitgear để cập nhật tham chiếu submodule
cd ..
git add backend
git commit -m "chore(cms): update backend submodule pointer"
git push
```