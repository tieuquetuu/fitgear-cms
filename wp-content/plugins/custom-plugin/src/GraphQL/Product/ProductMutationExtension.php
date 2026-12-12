<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Product;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\PostGraphqlHelper;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use Throwable;
use WC_Product;
use WP_Error;
use WP_Post;
use WPGraphQL\AppContext;

final class ProductMutationExtension
{
    private const string BRAND_TAXONOMY = 'product_brand';

    private const string ROOT_INPUT_TYPE = 'FitgearLegacyProductMetaInput';
    private const string INFO_INPUT_TYPE = 'FitgearLegacyProductInfoInput';
    private const string DESC_INPUT_TYPE = 'FitgearLegacyProductDescriptionInput';
    private const string GOOGLE_INPUT_TYPE = 'FitgearLegacyProductGoogleInput';
    private const string SIZE_INPUT_TYPE = 'FitgearLegacyProductSizeInput';
    private const string COLOR_INPUT_TYPE = 'FitgearLegacyProductColorInput';
    private const string COLOR_FILE_INPUT_TYPE = 'FitgearLegacyProductColorFileInput';

    private const string GROUP_INFO_FIELD_KEY = 'field_6b06c0dbee16a';
    private const string GROUP_DESC_FIELD_KEY = 'field_6b06c2444294f';
    private const string GROUP_GOOGLE_FIELD_KEY = 'field_6b06c0027fd4f';
    private const string REPEATER_SIZE_FIELD_KEY = 'field_6b06b7f893d86';
    private const string REPEATER_COLOR_FIELD_KEY = 'field_6b0962c4b0389';
    private const string REPEATER_COLOR_FILES_FIELD_KEY = 'field_6b0a983e09ad2';

    private const array TARGET_INPUT_TYPES = [
        'CreateProductInput',
        'UpdateProductInput',
    ];

    private const array TARGET_MUTATION_NAMES = [
        'createProduct',
        'updateProduct',
    ];

    /**
     * @var array<string, array{acf_key: string, meta_key: string, type: string}>
     */
    private const array INFO_FIELD_MAP = [
        'id' => ['acf_key' => 'field_6b0435c4a1fd9', 'meta_key' => 'fg_info_id', 'type' => 'text'],
        'userId' => ['acf_key' => 'field_6b0436e2a1fdc', 'meta_key' => 'fg_info_user_id', 'type' => 'text'],
        'stock' => ['acf_key' => 'field_6b0568428edf0', 'meta_key' => 'fg_info_stock', 'type' => 'radio'],
        'price' => ['acf_key' => 'field_6b09705bea1f5', 'meta_key' => 'fg_info_price', 'type' => 'float'],
        'priceRegular' => ['acf_key' => 'field_6b0970baea1f6', 'meta_key' => 'fg_info_price_regular', 'type' => 'float'],
        'priceSale' => ['acf_key' => 'field_6b0970bbea1f7', 'meta_key' => 'fg_info_price_sale', 'type' => 'float'],
        'url' => ['acf_key' => 'field_6b056c5719619', 'meta_key' => 'fg_info_url', 'type' => 'url'],
        'thumbnailSrc' => ['acf_key' => 'field_6b056d269cf21', 'meta_key' => 'fg_info_thumbnail_src', 'type' => 'url'],
        'published' => ['acf_key' => 'field_6b055622d9680', 'meta_key' => 'fg_info_published', 'type' => 'radio'],
        'hot' => ['acf_key' => 'field_6b05694450648', 'meta_key' => 'fg_info_hot', 'type' => 'radio'],
        'homeSale' => ['acf_key' => 'field_6b056aec8727f', 'meta_key' => 'fg_info_home_sale', 'type' => 'radio'],
        'homeSapve' => ['acf_key' => 'field_6b056b2a87280', 'meta_key' => 'fg_info_home_sapve', 'type' => 'radio'],
        'showSize' => ['acf_key' => 'field_6b1a93266dc92', 'meta_key' => 'fg_info_show_size', 'type' => 'radio'],
    ];

    /**
     * @var array<string, array{acf_key: string, meta_key: string, type: string}>
     */
    private const array DESC_FIELD_MAP = [
        'title' => ['acf_key' => 'field_6b043752a1fe0', 'meta_key' => 'fg_desc_title', 'type' => 'text'],
        'title2' => ['acf_key' => 'field_6b0534d4588a6', 'meta_key' => 'fg_desc_title_2', 'type' => 'textarea'],
        'categoryId' => ['acf_key' => 'field_6b0567d78edef', 'meta_key' => 'fg_desc_category_id', 'type' => 'text'],
        'brandId' => ['acf_key' => 'field_6b055fc3b3a9d', 'meta_key' => 'fg_desc_brand_id', 'type' => 'text'],
        'warranty' => ['acf_key' => 'field_6b0563b889fa9', 'meta_key' => 'fg_desc_warranty', 'type' => 'int'],
        'status' => ['acf_key' => 'field_6b0557b429a41', 'meta_key' => 'fg_desc_status', 'type' => 'status'],
        'gift' => ['acf_key' => 'field_6b056c2819618', 'meta_key' => 'fg_desc_gift', 'type' => 'textarea'],
        'linkYt' => ['acf_key' => 'field_6b055942f3b21', 'meta_key' => 'fg_desc_link_yt', 'type' => 'url'],
        'content' => ['acf_key' => 'field_6b043736a1fdf', 'meta_key' => 'fg_desc_content', 'type' => 'html'],
        'contentKt' => ['acf_key' => 'field_6b043777a1fe1', 'meta_key' => 'fg_desc_content_kt', 'type' => 'html'],
    ];

    /**
     * @var array<string, array{acf_key: string, meta_key: string, type: string}>
     */
    private const array GOOGLE_FIELD_MAP = [
        'title' => ['acf_key' => 'field_6b05347a2b5ef', 'meta_key' => 'fg_google_title', 'type' => 'text'],
        'keywords' => ['acf_key' => 'field_6b05348e2b5f0', 'meta_key' => 'fg_google_keywords', 'type' => 'textarea'],
        'description' => ['acf_key' => 'field_6b05349f2b5f1', 'meta_key' => 'fg_google_description', 'type' => 'textarea'],
    ];

    /**
     * @var array<string, array{acf_key: string, sub_name: string, type: string}>
     */
    private const array SIZE_SUBFIELD_MAP = [
        'name' => ['acf_key' => 'field_6b06b96d93d89', 'sub_name' => 'name', 'type' => 'text'],
        'id' => ['acf_key' => 'field_6b06b8d593d87', 'sub_name' => 'id', 'type' => 'text'],
        'productId' => ['acf_key' => 'field_6b06b92893d88', 'sub_name' => 'product_id', 'type' => 'text'],
        'default' => ['acf_key' => 'field_6b06bac793d8d', 'sub_name' => 'default', 'type' => 'radio'],
        'kho' => ['acf_key' => 'field_6b06bb2593d8e', 'sub_name' => 'kho', 'type' => 'int'],
        'price' => ['acf_key' => 'field_6b06ba9693d8c', 'sub_name' => 'price', 'type' => 'float'],
        'priceRegular' => ['acf_key' => 'field_6b06b9a993d8a', 'sub_name' => 'price_regular', 'type' => 'float'],
        'priceSale' => ['acf_key' => 'field_6b06ba0293d8b', 'sub_name' => 'price_sale', 'type' => 'float'],
        'thumbnailSrc' => ['acf_key' => 'field_6b06bb6493d8f', 'sub_name' => 'thumbnail_src', 'type' => 'url'],
        'tukiCode' => ['acf_key' => 'field_6b0ff52c596b4', 'sub_name' => 'tuki_code', 'type' => 'text'],
    ];

    /**
     * @var array<string, array{acf_key: string, sub_name: string, type: string}>
     */
    private const array COLOR_SUBFIELD_MAP = [
        'name' => ['acf_key' => 'field_6b0962c4b038a', 'sub_name' => 'name', 'type' => 'text'],
        'id' => ['acf_key' => 'field_6b0962c4b038b', 'sub_name' => 'id', 'type' => 'text'],
        'productId' => ['acf_key' => 'field_6b0a947cfef59', 'sub_name' => 'product_id', 'type' => 'text'],
        'color' => ['acf_key' => 'field_6b0963a6b0393', 'sub_name' => 'color', 'type' => 'color'],
        'default' => ['acf_key' => 'field_6b0962c4b0390', 'sub_name' => 'default', 'type' => 'radio'],
        'stock' => ['acf_key' => 'field_6b0962c4b0391', 'sub_name' => 'stock', 'type' => 'radio'],
        'kho' => ['acf_key' => 'field_6b096ef769cc1', 'sub_name' => 'kho', 'type' => 'int'],
        'tukiCode' => ['acf_key' => 'field_6b0ff4b5596b3', 'sub_name' => 'tuki_code', 'type' => 'text'],
        'price' => ['acf_key' => 'field_6b0962c4b038d', 'sub_name' => 'price', 'type' => 'float'],
        'priceRegular' => ['acf_key' => 'field_6b0962c4b038e', 'sub_name' => 'price_regular', 'type' => 'float'],
        'priceSale' => ['acf_key' => 'field_6b0962c4b038f', 'sub_name' => 'price_sale', 'type' => 'float'],
    ];

    /**
     * @var array<string, array{acf_key: string, sub_name: string, type: string}>
     */
    private const array COLOR_FILE_SUBFIELD_MAP = [
        'id' => ['acf_key' => 'field_6b0a989509ad3', 'sub_name' => 'id', 'type' => 'text'],
        'name' => ['acf_key' => 'field_6b0a98bb09ad4', 'sub_name' => 'name', 'type' => 'text'],
        'colorId' => ['acf_key' => 'field_6b0a98dd7a09a', 'sub_name' => 'color_id', 'type' => 'text'],
        'src' => ['acf_key' => 'field_6b0a98f27a09b', 'sub_name' => 'src', 'type' => 'url'],
        'ordering' => ['acf_key' => 'field_6b0a99027a09c', 'sub_name' => 'ordering', 'type' => 'text'],
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerInputTypes(...), 10);
        add_filter('graphql_input_fields', $this->injectMutationInputField(...), 10, 2);
        add_filter('graphql_RootMutation_fields', $this->wrapProductMutations(...), 20);
        add_filter('graphql_resolve_field', $this->resolveFallbackFields(...), 20, 9);
    }

    public function registerInputTypes(): void
    {
        if (!function_exists('register_graphql_input_type')) {
            return;
        }

        register_graphql_input_type(
            self::INFO_INPUT_TYPE,
            [
                'description' => 'Thông tin sản phẩm kế thừa (fg_info).',
                'fields' => [
                    'id' => ['type' => 'String', 'description' => 'ID sản phẩm từ hệ thống cũ (duy nhất).'],
                    'userId' => ['type' => 'String', 'description' => 'ID tác giả.'],
                    'stock' => ['type' => 'String', 'description' => 'Tình trạng kho ("0": Hết hàng, "1": Còn hàng).'],
                    'price' => ['type' => 'Float', 'description' => 'Giá niêm yết.'],
                    'priceRegular' => ['type' => 'Float', 'description' => 'Giá thường.'],
                    'priceSale' => ['type' => 'Float', 'description' => 'Giá khuyến mãi.'],
                    'url' => ['type' => 'String', 'description' => 'Link sản phẩm.'],
                    'thumbnailSrc' => ['type' => 'String', 'description' => 'Link hình ảnh đại diện.'],
                    'published' => ['type' => 'String', 'description' => 'Hiển thị ("0": Ẩn, "1": Hiện).'],
                    'hot' => ['type' => 'String', 'description' => 'Nổi bật ("0": Không, "1": Nổi bật).'],
                    'homeSale' => ['type' => 'String', 'description' => 'Khuyến mãi trang chủ ("0": Ẩn, "1": Hiện).'],
                    'homeSapve' => ['type' => 'String', 'description' => 'Sắp về trang chủ ("0": Ẩn, "1": Hiện).'],
                    'showSize' => ['type' => 'String', 'description' => 'Hiện Size ("0": Không, "1": Có).'],
                ],
            ]
        );

        register_graphql_input_type(
            self::DESC_INPUT_TYPE,
            [
                'description' => 'Nhóm nội dung & thông số sản phẩm (fg_desc).',
                'fields' => [
                    'title' => ['type' => 'String', 'description' => 'Tiêu đề sản phẩm.'],
                    'title2' => ['type' => 'String', 'description' => 'Từ khóa phụ.'],
                    'categoryId' => ['type' => 'String', 'description' => 'ID danh mục hệ thống cũ.'],
                    'brandId' => ['type' => 'String', 'description' => 'ID thương hiệu hệ thống cũ (VD: "210").'],
                    'warranty' => ['type' => 'Int', 'description' => 'Thời gian bảo hành (tháng).'],
                    'status' => ['type' => 'String', 'description' => 'Tình trạng ("1": Không chọn, "2": Hàng mới, "3": Hàng sắp về).'],
                    'gift' => ['type' => 'String', 'description' => 'Quà tặng kèm theo.'],
                    'linkYt' => ['type' => 'String', 'description' => 'Link video mở hộp YouTube.'],
                    'content' => ['type' => 'String', 'description' => 'Mô tả chi tiết sản phẩm (HTML).'],
                    'contentKt' => ['type' => 'String', 'description' => 'Thông số kỹ thuật sản phẩm (HTML).'],
                ],
            ]
        );

        register_graphql_input_type(
            self::GOOGLE_INPUT_TYPE,
            [
                'description' => 'Thông tin SEO Google (fg_google).',
                'fields' => [
                    'title' => ['type' => 'String', 'description' => 'Tiêu đề Google SEO.'],
                    'keywords' => ['type' => 'String', 'description' => 'Từ khóa Google SEO.'],
                    'description' => ['type' => 'String', 'description' => 'Mô tả Google SEO.'],
                ],
            ]
        );

        register_graphql_input_type(
            self::SIZE_INPUT_TYPE,
            [
                'description' => 'Biến thể kích thước sản phẩm (fg_size).',
                'fields' => [
                    'name' => ['type' => 'String', 'description' => 'Tên kích thước.'],
                    'id' => ['type' => 'String', 'description' => 'ID kích thước hệ thống cũ.'],
                    'productId' => ['type' => 'String', 'description' => 'ID sản phẩm hệ thống cũ.'],
                    'default' => ['type' => 'String', 'description' => 'Mặc định ("0": Không, "1": Mặc định).'],
                    'kho' => ['type' => 'Int', 'description' => 'Số lượng tồn kho.'],
                    'price' => ['type' => 'Float', 'description' => 'Giá niêm yết.'],
                    'priceRegular' => ['type' => 'Float', 'description' => 'Giá thường.'],
                    'priceSale' => ['type' => 'Float', 'description' => 'Giá khuyến mãi.'],
                    'thumbnailSrc' => ['type' => 'String', 'description' => 'Link hình ảnh theo size.'],
                    'tukiCode' => ['type' => 'String', 'description' => 'Mã hàng kho Tuki.'],
                ],
            ]
        );

        register_graphql_input_type(
            self::COLOR_FILE_INPUT_TYPE,
            [
                'description' => 'Ảnh trong thư viện của biến thể màu (fg_color[].files).',
                'fields' => [
                    'id' => ['type' => 'String', 'description' => 'ID ảnh.'],
                    'name' => ['type' => 'String', 'description' => 'Tên ảnh.'],
                    'colorId' => ['type' => 'String', 'description' => 'ID màu liên kết.'],
                    'src' => ['type' => 'String', 'description' => 'Đường dẫn URL ảnh.'],
                    'ordering' => ['type' => 'String', 'description' => 'Thứ tự sắp xếp.'],
                ],
            ]
        );

        register_graphql_input_type(
            self::COLOR_INPUT_TYPE,
            [
                'description' => 'Biến thể màu sắc sản phẩm (fg_color).',
                'fields' => [
                    'name' => ['type' => 'String', 'description' => 'Tên màu sắc.'],
                    'id' => ['type' => 'String', 'description' => 'ID màu hệ thống cũ.'],
                    'productId' => ['type' => 'String', 'description' => 'ID sản phẩm hệ thống cũ.'],
                    'color' => ['type' => 'String', 'description' => 'Mã màu hex (#RGB hoặc #RRGGBB).'],
                    'default' => ['type' => 'String', 'description' => 'Mặc định ("0": Không, "1": Mặc định).'],
                    'stock' => ['type' => 'String', 'description' => 'Tình trạng kho ("0": Hết hàng, "1": Còn hàng).'],
                    'kho' => ['type' => 'Int', 'description' => 'Số lượng tồn kho.'],
                    'tukiCode' => ['type' => 'String', 'description' => 'Mã hàng kho Tuki.'],
                    'price' => ['type' => 'Float', 'description' => 'Giá niêm yết.'],
                    'priceRegular' => ['type' => 'Float', 'description' => 'Giá thường.'],
                    'priceSale' => ['type' => 'Float', 'description' => 'Giá khuyến mãi.'],
                    'files' => [
                        'type' => ['list_of' => self::COLOR_FILE_INPUT_TYPE],
                        'description' => 'Danh sách thư viện ảnh của màu.',
                    ],
                ],
            ]
        );

        register_graphql_input_type(
            self::ROOT_INPUT_TYPE,
            [
                'description' => 'Dữ liệu ACF Fitgear Legacy Product Meta (group_6b0435c2d7e0a).',
                'fields' => [
                    'info' => ['type' => self::INFO_INPUT_TYPE, 'description' => 'Nhóm thông tin liên kết (fg_info).'],
                    'description' => ['type' => self::DESC_INPUT_TYPE, 'description' => 'Nhóm nội dung (fg_desc).'],
                    'google' => ['type' => self::GOOGLE_INPUT_TYPE, 'description' => 'Nhóm SEO Google (fg_google).'],
                    'sizes' => [
                        'type' => ['list_of' => self::SIZE_INPUT_TYPE],
                        'description' => 'Danh sách kích thước sản phẩm (fg_size).',
                    ],
                    'colors' => [
                        'type' => ['list_of' => self::COLOR_INPUT_TYPE],
                        'description' => 'Danh sách màu sắc sản phẩm (fg_color).',
                    ],
                ],
            ]
        );
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function injectMutationInputField(array $fields, string $typeName): array
    {
        if (!in_array($typeName, self::TARGET_INPUT_TYPES, true)) {
            return $fields;
        }

        $fields['fitgearLegacyProductMeta'] = [
            'type' => self::ROOT_INPUT_TYPE,
            'description' => 'Dữ liệu ACF Fitgear Legacy Product Meta.',
        ];

        $fields['brands'] = [
            'type' => ['list_of' => 'Int'],
            'description' => 'Danh sách WordPress Term ID của thương hiệu (product_brand).',
        ];

        return $fields;
    }

    /**
     * Bọc trực tiếp resolver của createProduct và updateProduct để validate trước và ghi ACF/postmeta + product_brand ngay sau khi sản phẩm được tạo/cập nhật.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapProductMutations(array $fields): array
    {
        foreach (self::TARGET_MUTATION_NAMES as $mutationName) {
            if (!isset($fields[$mutationName]['resolve']) || !is_callable($fields[$mutationName]['resolve'])) {
                continue;
            }

            $originalResolve = $fields[$mutationName]['resolve'];
            $self = $this;

            $fields[$mutationName]['resolve'] = static function (
                mixed $source,
                array $args,
                AppContext $context,
                ResolveInfo $info
            ) use ($originalResolve, $self): mixed {
                $input = is_array($args['input'] ?? null) ? $args['input'] : [];
                $hasMeta = array_key_exists('fitgearLegacyProductMeta', $input)
                    && $input['fitgearLegacyProductMeta'] !== null;
                $hasBrands = array_key_exists('brands', $input)
                    && $input['brands'] !== null;

                $excludePostId = $self->extractTargetPostIdFromInput($input);
                $sanitized = $hasMeta
                    ? $self->sanitizePayload($input['fitgearLegacyProductMeta'], $excludePostId)
                    : [];
                $sanitizedBrandIds = $hasBrands
                    ? $self->sanitizeBrandIds($input['brands'])
                    : [];

                $capturedPostId = 0;
                $captureId = static function (int $postId) use (&$capturedPostId): void {
                    if ($postId > 0 && get_post_type($postId) === 'product') {
                        $capturedPostId = $postId;
                    }
                };

                add_action('woocommerce_new_product', $captureId, 10, 1);
                add_action('woocommerce_update_product', $captureId, 10, 1);
                add_action('save_post_product', $captureId, 10, 1);

                try {
                    $result = $originalResolve($source, $args, $context, $info);
                } finally {
                    remove_action('woocommerce_new_product', $captureId, 10);
                    remove_action('woocommerce_update_product', $captureId, 10);
                    remove_action('save_post_product', $captureId, 10);
                }

                if ($hasMeta || $hasBrands) {
                    $postId = $self->resolveProductIdFromMutationResult($result);
                    if ($postId <= 0) {
                        $postId = $capturedPostId > 0 ? $capturedPostId : $excludePostId;
                    }

                    if ($postId <= 0) {
                        throw new UserError('Không xác định được ID sản phẩm sau khi lưu để cập nhật dữ liệu mở rộng.');
                    }

                    if ($hasBrands) {
                        $self->persistBrandTerms($postId, $sanitizedBrandIds);
                    }

                    if ($hasMeta) {
                        $self->persistSanitizedPayload($postId, $sanitized);
                    }
                }

                return $result;
            };
        }

        return $fields;
    }

    /**
     * Fallback resolver khi wp-graphql-acf trả về null hoặc mảng select (return_format: array).
     *
     * @param array<string, mixed> $args
     */
    public function resolveFallbackFields(
        mixed $result,
        mixed $source,
        array $args,
        AppContext $context,
        ResolveInfo $info,
        string $typeName,
        string $fieldName,
        mixed $parent,
        mixed $root
    ): mixed {
        if ($fieldName === 'brandId' && is_array($result) && array_key_exists('value', $result)) {
            return (string) $result['value'];
        }

        if ($fieldName !== 'fitgearLegacyProductMeta') {
            return $result;
        }

        $postId = $this->extractPostIdFromSource($source);
        if ($postId <= 0 || get_post_type($postId) !== 'product') {
            return $result;
        }

        $hydrated = $this->hydrateFullProductMetaFromPostMeta($postId);

        if (!is_array($result)) {
            return $hydrated;
        }

        foreach (['info', 'description', 'google'] as $groupKey) {
            if (!is_array($result[$groupKey] ?? null)) {
                $result[$groupKey] = $hydrated[$groupKey];
                continue;
            }

            foreach ($hydrated[$groupKey] as $subField => $fallbackValue) {
                $currentVal = $result[$groupKey][$subField] ?? null;
                if ($currentVal === null) {
                    $result[$groupKey][$subField] = $fallbackValue;
                } elseif (is_array($currentVal) && array_key_exists('value', $currentVal)) {
                    $result[$groupKey][$subField] = (string) $currentVal['value'];
                }
            }
        }

        if (!is_array($result['sizes'] ?? null)) {
            $result['sizes'] = $hydrated['sizes'];
        }

        if (!is_array($result['colors'] ?? null)) {
            $result['colors'] = $hydrated['colors'];
        }

        return $result;
    }

    /**
     * @return array<int, int>
     */
    private function sanitizeBrandIds(mixed $rawBrands): array
    {
        if (!is_array($rawBrands)) {
            throw new UserError('Trường brands phải là danh sách số nguyên Term ID của product_brand.');
        }

        if (!taxonomy_exists(self::BRAND_TAXONOMY)) {
            throw new UserError(sprintf('Taxonomy "%s" chưa được đăng ký trên hệ thống.', self::BRAND_TAXONOMY));
        }

        $cleanIds = [];
        foreach ($rawBrands as $index => $rawId) {
            $brandId = InputSanitizer::sanitizeInt($rawId, sprintf('brands[%d]', $index), true);
            if ($brandId === null || $brandId <= 0) {
                throw new UserError(sprintf('Giá trị brands[%d] phải là số nguyên dương hợp lệ.', $index));
            }

            $term = term_exists($brandId, self::BRAND_TAXONOMY);
            if ($term === 0 || $term === null) {
                throw new UserError(sprintf('Thương hiệu với Term ID %d không tồn tại trong %s.', $brandId, self::BRAND_TAXONOMY));
            }

            $cleanIds[$brandId] = $brandId;
        }

        return array_values($cleanIds);
    }

    /**
     * @param array<int, int> $brandIds
     */
    private function persistBrandTerms(int $postId, array $brandIds): void
    {
        $result = wp_set_object_terms($postId, $brandIds, self::BRAND_TAXONOMY, false);
        if ($result instanceof WP_Error) {
            error_log(sprintf(
                '[Fitgear Custom Plugin] Lỗi khi gán product_brand cho product ID %d: %s',
                $postId,
                $result->get_error_message()
            ));
            throw new UserError(sprintf('Không thể gán thương hiệu cho sản phẩm: %s', $result->get_error_message()));
        }

        clean_object_term_cache($postId, 'product');
    }

    /**
     * @param array<string, mixed> $sanitized
     */
    private function persistSanitizedPayload(int $postId, array $sanitized): void
    {
        try {
            if (array_key_exists('info', $sanitized)) {
                $this->saveFlatGroup($postId, self::GROUP_INFO_FIELD_KEY, self::INFO_FIELD_MAP, $sanitized['info']);
            }

            if (array_key_exists('description', $sanitized)) {
                $this->saveFlatGroup($postId, self::GROUP_DESC_FIELD_KEY, self::DESC_FIELD_MAP, $sanitized['description']);
            }

            if (array_key_exists('google', $sanitized)) {
                $this->saveFlatGroup($postId, self::GROUP_GOOGLE_FIELD_KEY, self::GOOGLE_FIELD_MAP, $sanitized['google']);
            }

            if (array_key_exists('sizes', $sanitized)) {
                $this->saveSizesRepeater($postId, $sanitized['sizes']);
            }

            if (array_key_exists('colors', $sanitized)) {
                $this->saveColorsRepeater($postId, $sanitized['colors']);
            }

            clean_post_cache($postId);
        } catch (UserError $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log(sprintf(
                '[Fitgear Custom Plugin] Lỗi khi lưu fitgearLegacyProductMeta cho product ID %d: %s',
                $postId,
                $e->getMessage()
            ));
            throw new UserError('Không thể lưu dữ liệu fitgearLegacyProductMeta do lỗi hệ thống nội bộ.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizePayload(mixed $rawPayload, int $excludePostId): array
    {
        if (!is_array($rawPayload)) {
            throw new UserError('Dữ liệu fitgearLegacyProductMeta phải là một đối tượng hợp lệ.');
        }

        $clean = [];

        if (array_key_exists('info', $rawPayload) && $rawPayload['info'] !== null) {
            if (!is_array($rawPayload['info'])) {
                throw new UserError('Nhóm fitgearLegacyProductMeta.info không hợp lệ.');
            }
            $clean['info'] = $this->sanitizeFlatGroup($rawPayload['info'], self::INFO_FIELD_MAP, 'info');

            if (array_key_exists('id', $clean['info']) && $clean['info']['id'] !== '') {
                PostGraphqlHelper::assertUniqueMetaValue(
                    'product',
                    'fg_info_id',
                    (string) $clean['info']['id'],
                    'info.id',
                    $excludePostId
                );
            }
        }

        if (array_key_exists('description', $rawPayload) && $rawPayload['description'] !== null) {
            if (!is_array($rawPayload['description'])) {
                throw new UserError('Nhóm fitgearLegacyProductMeta.description không hợp lệ.');
            }
            $clean['description'] = $this->sanitizeFlatGroup($rawPayload['description'], self::DESC_FIELD_MAP, 'description');
        }

        if (array_key_exists('google', $rawPayload) && $rawPayload['google'] !== null) {
            if (!is_array($rawPayload['google'])) {
                throw new UserError('Nhóm fitgearLegacyProductMeta.google không hợp lệ.');
            }
            $clean['google'] = $this->sanitizeFlatGroup($rawPayload['google'], self::GOOGLE_FIELD_MAP, 'google');
        }

        if (array_key_exists('sizes', $rawPayload) && $rawPayload['sizes'] !== null) {
            if (!is_array($rawPayload['sizes'])) {
                throw new UserError('Trường fitgearLegacyProductMeta.sizes phải là danh sách.');
            }
            $clean['sizes'] = $this->sanitizeSizes($rawPayload['sizes']);
        }

        if (array_key_exists('colors', $rawPayload) && $rawPayload['colors'] !== null) {
            if (!is_array($rawPayload['colors'])) {
                throw new UserError('Trường fitgearLegacyProductMeta.colors phải là danh sách.');
            }
            $clean['colors'] = $this->sanitizeColors($rawPayload['colors']);
        }

        return $clean;
    }

    /**
     * @param array<string, mixed> $inputGroup
     * @param array<string, array{acf_key: string, meta_key: string, type: string}> $fieldMap
     * @return array<string, mixed>
     */
    private function sanitizeFlatGroup(array $inputGroup, array $fieldMap, string $groupPrefix): array
    {
        $sanitized = [];
        foreach ($fieldMap as $graphqlField => $spec) {
            if (!array_key_exists($graphqlField, $inputGroup)) {
                continue;
            }
            $sanitized[$graphqlField] = $this->sanitizeScalarByType(
                $inputGroup[$graphqlField],
                $spec['type'],
                $groupPrefix . '.' . $graphqlField
            );
        }

        return $sanitized;
    }

    /**
     * @param array<int, mixed> $rawSizes
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeSizes(array $rawSizes): array
    {
        $rows = [];
        foreach ($rawSizes as $index => $rawRow) {
            if (!is_array($rawRow)) {
                throw new UserError(sprintf('Phần tử sizes[%d] phải là một đối tượng hợp lệ.', $index));
            }

            $cleanRow = [];
            foreach (self::SIZE_SUBFIELD_MAP as $graphqlField => $spec) {
                $val = $rawRow[$graphqlField] ?? null;
                $cleanRow[$graphqlField] = $this->sanitizeScalarByType(
                    $val,
                    $spec['type'],
                    sprintf('sizes[%d].%s', $index, $graphqlField)
                );
            }
            $rows[] = $cleanRow;
        }

        return $rows;
    }

    /**
     * @param array<int, mixed> $rawColors
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeColors(array $rawColors): array
    {
        $rows = [];
        foreach ($rawColors as $index => $rawRow) {
            if (!is_array($rawRow)) {
                throw new UserError(sprintf('Phần tử colors[%d] phải là một đối tượng hợp lệ.', $index));
            }

            $cleanRow = [];
            foreach (self::COLOR_SUBFIELD_MAP as $graphqlField => $spec) {
                $val = $rawRow[$graphqlField] ?? null;
                $cleanRow[$graphqlField] = $this->sanitizeScalarByType(
                    $val,
                    $spec['type'],
                    sprintf('colors[%d].%s', $index, $graphqlField)
                );
            }

            $rawFiles = $rawRow['files'] ?? [];
            if (!is_array($rawFiles)) {
                throw new UserError(sprintf('Trường colors[%d].files phải là danh sách.', $index));
            }

            $cleanFiles = [];
            foreach ($rawFiles as $fileIndex => $rawFile) {
                if (!is_array($rawFile)) {
                    throw new UserError(sprintf('Phần tử colors[%d].files[%d] phải là đối tượng hợp lệ.', $index, $fileIndex));
                }

                $cleanFile = [];
                foreach (self::COLOR_FILE_SUBFIELD_MAP as $fileField => $fileSpec) {
                    $fileVal = $rawFile[$fileField] ?? null;
                    $cleanFile[$fileField] = $this->sanitizeScalarByType(
                        $fileVal,
                        $fileSpec['type'],
                        sprintf('colors[%d].files[%d].%s', $index, $fileIndex, $fileField)
                    );
                }
                $cleanFiles[] = $cleanFile;
            }

            $cleanRow['files'] = $cleanFiles;
            $rows[] = $cleanRow;
        }

        return $rows;
    }

    private function sanitizeScalarByType(mixed $value, string $type, string $label): mixed
    {
        return match ($type) {
            'text' => InputSanitizer::sanitizeText($value, $label),
            'textarea' => InputSanitizer::sanitizeTextarea($value, $label),
            'html' => InputSanitizer::sanitizeHtml($value, $label),
            'url' => InputSanitizer::sanitizeUrl($value, $label),
            'color' => InputSanitizer::sanitizeHexColor($value, $label),
            'radio' => InputSanitizer::sanitizeBinaryRadio($value, $label),
            'int' => InputSanitizer::sanitizeInt($value, $label, false),
            'float' => InputSanitizer::sanitizeFloat($value, $label, false),
            'status' => InputSanitizer::sanitizeEnum($value, ['1', '2', '3'], $label, true),
            default => InputSanitizer::sanitizeText($value, $label),
        };
    }

    /**
     * @param array<string, array{acf_key: string, meta_key: string, type: string}> $fieldMap
     * @param array<string, mixed> $cleanValues
     */
    private function saveFlatGroup(int $postId, string $groupFieldKey, array $fieldMap, array $cleanValues): void
    {
        if ($cleanValues === []) {
            return;
        }

        $acfPayload = [];
        foreach ($cleanValues as $graphqlField => $val) {
            $spec = $fieldMap[$graphqlField];
            $metaVal = $val ?? '';
            $acfPayload[$spec['acf_key']] = $metaVal;

            update_post_meta($postId, $spec['meta_key'], $metaVal);
            update_post_meta($postId, '_' . $spec['meta_key'], $spec['acf_key']);
        }

        if (function_exists('update_field')) {
            update_field($groupFieldKey, $acfPayload, $postId);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $cleanSizes
     */
    private function saveSizesRepeater(int $postId, array $cleanSizes): void
    {
        $oldCount = (int) get_post_meta($postId, 'fg_size', true);
        $newCount = count($cleanSizes);

        $acfRows = [];
        foreach ($cleanSizes as $index => $row) {
            $acfRow = [];
            foreach (self::SIZE_SUBFIELD_MAP as $graphqlField => $spec) {
                $val = $row[$graphqlField] ?? '';
                $metaVal = $val ?? '';
                $acfRow[$spec['acf_key']] = $metaVal;

                $metaKey = sprintf('fg_size_%d_%s', $index, $spec['sub_name']);
                update_post_meta($postId, $metaKey, $metaVal);
                update_post_meta($postId, '_' . $metaKey, $spec['acf_key']);
            }
            $acfRows[] = $acfRow;
        }

        if (function_exists('update_field')) {
            update_field(self::REPEATER_SIZE_FIELD_KEY, $acfRows, $postId);
        }

        update_post_meta($postId, 'fg_size', $newCount);
        update_post_meta($postId, '_fg_size', self::REPEATER_SIZE_FIELD_KEY);

        for ($staleIdx = $newCount; $staleIdx < $oldCount; $staleIdx++) {
            foreach (self::SIZE_SUBFIELD_MAP as $spec) {
                $staleKey = sprintf('fg_size_%d_%s', $staleIdx, $spec['sub_name']);
                delete_post_meta($postId, $staleKey);
                delete_post_meta($postId, '_' . $staleKey);
            }
        }
    }

    /**
     * @param array<int, array<string, mixed>> $cleanColors
     */
    private function saveColorsRepeater(int $postId, array $cleanColors): void
    {
        $oldColorCount = (int) get_post_meta($postId, 'fg_color', true);
        $newColorCount = count($cleanColors);

        $acfColorRows = [];
        foreach ($cleanColors as $colorIdx => $row) {
            $oldFileCount = (int) get_post_meta($postId, sprintf('fg_color_%d_files', $colorIdx), true);
            $files = is_array($row['files'] ?? null) ? $row['files'] : [];
            $newFileCount = count($files);

            $acfRow = [];
            foreach (self::COLOR_SUBFIELD_MAP as $graphqlField => $spec) {
                $val = $row[$graphqlField] ?? '';
                $metaVal = $val ?? '';
                $acfRow[$spec['acf_key']] = $metaVal;

                $metaKey = sprintf('fg_color_%d_%s', $colorIdx, $spec['sub_name']);
                update_post_meta($postId, $metaKey, $metaVal);
                update_post_meta($postId, '_' . $metaKey, $spec['acf_key']);
            }

            $acfFileRows = [];
            foreach ($files as $fileIdx => $fileRow) {
                $acfFileRow = [];
                foreach (self::COLOR_FILE_SUBFIELD_MAP as $fileField => $fileSpec) {
                    $fVal = $fileRow[$fileField] ?? '';
                    $fMetaVal = $fVal ?? '';
                    $acfFileRow[$fileSpec['acf_key']] = $fMetaVal;

                    $fMetaKey = sprintf('fg_color_%d_files_%d_%s', $colorIdx, $fileIdx, $fileSpec['sub_name']);
                    update_post_meta($postId, $fMetaKey, $fMetaVal);
                    update_post_meta($postId, '_' . $fMetaKey, $fileSpec['acf_key']);
                }
                $acfFileRows[] = $acfFileRow;
            }

            $acfRow[self::REPEATER_COLOR_FILES_FIELD_KEY] = $acfFileRows;
            $acfColorRows[] = $acfRow;

            $filesCountKey = sprintf('fg_color_%d_files', $colorIdx);
            update_post_meta($postId, $filesCountKey, $newFileCount);
            update_post_meta($postId, '_' . $filesCountKey, self::REPEATER_COLOR_FILES_FIELD_KEY);

            for ($staleFileIdx = $newFileCount; $staleFileIdx < $oldFileCount; $staleFileIdx++) {
                foreach (self::COLOR_FILE_SUBFIELD_MAP as $fileSpec) {
                    $staleFileKey = sprintf('fg_color_%d_files_%d_%s', $colorIdx, $staleFileIdx, $fileSpec['sub_name']);
                    delete_post_meta($postId, $staleFileKey);
                    delete_post_meta($postId, '_' . $staleFileKey);
                }
            }
        }

        if (function_exists('update_field')) {
            update_field(self::REPEATER_COLOR_FIELD_KEY, $acfColorRows, $postId);
        }

        update_post_meta($postId, 'fg_color', $newColorCount);
        update_post_meta($postId, '_fg_color', self::REPEATER_COLOR_FIELD_KEY);

        for ($staleColorIdx = $newColorCount; $staleColorIdx < $oldColorCount; $staleColorIdx++) {
            foreach (self::COLOR_SUBFIELD_MAP as $spec) {
                $staleKey = sprintf('fg_color_%d_%s', $staleColorIdx, $spec['sub_name']);
                delete_post_meta($postId, $staleKey);
                delete_post_meta($postId, '_' . $staleKey);
            }

            $staleFilesCountKey = sprintf('fg_color_%d_files', $staleColorIdx);
            $staleFilesCount = (int) get_post_meta($postId, $staleFilesCountKey, true);
            delete_post_meta($postId, $staleFilesCountKey);
            delete_post_meta($postId, '_' . $staleFilesCountKey);

            for ($staleFileIdx = 0; $staleFileIdx < $staleFilesCount; $staleFileIdx++) {
                foreach (self::COLOR_FILE_SUBFIELD_MAP as $fileSpec) {
                    $staleFileKey = sprintf('fg_color_%d_files_%d_%s', $staleColorIdx, $staleFileIdx, $fileSpec['sub_name']);
                    delete_post_meta($postId, $staleFileKey);
                    delete_post_meta($postId, '_' . $staleFileKey);
                }
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrateFullProductMetaFromPostMeta(int $postId): array
    {
        return [
            'info' => $this->hydrateFlatGroup($postId, self::INFO_FIELD_MAP),
            'description' => $this->hydrateFlatGroup($postId, self::DESC_FIELD_MAP),
            'google' => $this->hydrateFlatGroup($postId, self::GOOGLE_FIELD_MAP),
            'sizes' => $this->hydrateSizes($postId),
            'colors' => $this->hydrateColors($postId),
        ];
    }

    /**
     * @param array<string, array{acf_key: string, meta_key: string, type: string}> $fieldMap
     * @return array<string, mixed>
     */
    private function hydrateFlatGroup(int $postId, array $fieldMap): array
    {
        $result = [];
        foreach ($fieldMap as $graphqlField => $spec) {
            $raw = get_post_meta($postId, $spec['meta_key'], true);
            $result[$graphqlField] = $this->castStoredMetaValue($raw, $spec['type']);
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function hydrateSizes(int $postId): array
    {
        $count = (int) get_post_meta($postId, 'fg_size', true);
        if ($count <= 0) {
            return [];
        }

        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $row = [];
            foreach (self::SIZE_SUBFIELD_MAP as $graphqlField => $spec) {
                $raw = get_post_meta($postId, sprintf('fg_size_%d_%s', $i, $spec['sub_name']), true);
                $row[$graphqlField] = $this->castStoredMetaValue($raw, $spec['type']);
            }
            $items[] = $row;
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function hydrateColors(int $postId): array
    {
        $count = (int) get_post_meta($postId, 'fg_color', true);
        if ($count <= 0) {
            return [];
        }

        $items = [];
        for ($i = 0; $i < $count; $i++) {
            $row = [];
            foreach (self::COLOR_SUBFIELD_MAP as $graphqlField => $spec) {
                $raw = get_post_meta($postId, sprintf('fg_color_%d_%s', $i, $spec['sub_name']), true);
                $row[$graphqlField] = $this->castStoredMetaValue($raw, $spec['type']);
            }

            $fileCount = (int) get_post_meta($postId, sprintf('fg_color_%d_files', $i), true);
            $files = [];
            for ($j = 0; $j < $fileCount; $j++) {
                $fileRow = [];
                foreach (self::COLOR_FILE_SUBFIELD_MAP as $fileField => $fileSpec) {
                    $rawFileVal = get_post_meta($postId, sprintf('fg_color_%d_files_%d_%s', $i, $j, $fileSpec['sub_name']), true);
                    $fileRow[$fileField] = $this->castStoredMetaValue($rawFileVal, $fileSpec['type']);
                }
                $files[] = $fileRow;
            }
            $row['files'] = $files;

            $items[] = $row;
        }

        return $items;
    }

    private function castStoredMetaValue(mixed $raw, string $type): mixed
    {
        if (is_array($raw) && array_key_exists('value', $raw)) {
            $raw = $raw['value'];
        }

        if ($raw === '' || $raw === null || $raw === false) {
            return match ($type) {
                'int', 'float' => null,
                default => '',
            };
        }

        return match ($type) {
            'int' => is_numeric($raw) ? (int) $raw : null,
            'float' => is_numeric($raw) ? (float) $raw : null,
            default => (string) $raw,
        };
    }

    private function resolveProductIdFromMutationResult(mixed $result): int
    {
        if (is_array($result)) {
            if (isset($result['product'])) {
                $id = $this->resolveProductId($result['product']);
                if ($id > 0) {
                    return $id;
                }
            }
            if (isset($result['id'])) {
                $id = $this->resolveProductId($result['id']);
                if ($id > 0) {
                    return $id;
                }
            }
        }

        if (is_object($result) && isset($result->product)) {
            return $this->resolveProductId($result->product);
        }

        return $this->resolveProductId($result);
    }

    private function resolveProductId(mixed $product): int
    {
        if ($product instanceof WC_Product) {
            return (int) $product->get_id();
        }

        if ($product instanceof WP_Post) {
            return (int) $product->ID;
        }

        if (is_int($product)) {
            return $product;
        }

        if (is_string($product)) {
            return $this->decodeGlobalOrNumericId($product);
        }

        if (is_object($product)) {
            if (isset($product->databaseId) && is_numeric($product->databaseId)) {
                return (int) $product->databaseId;
            }
            if (isset($product->ID) && is_numeric($product->ID)) {
                return (int) $product->ID;
            }
            if (method_exists($product, 'get_id')) {
                return (int) $product->get_id();
            }
        }

        return 0;
    }

    private function extractPostIdFromSource(mixed $source): int
    {
        if (!is_object($source)) {
            return 0;
        }

        if (isset($source->databaseId) && is_numeric($source->databaseId)) {
            return (int) $source->databaseId;
        }

        if (isset($source->ID) && is_numeric($source->ID)) {
            return (int) $source->ID;
        }

        if (method_exists($source, 'get_id')) {
            return (int) $source->get_id();
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function extractTargetPostIdFromInput(array $input): int
    {
        $rawId = $input['id'] ?? null;
        if ($rawId === null || $rawId === '') {
            return 0;
        }

        if (is_int($rawId)) {
            return $rawId;
        }

        if (is_string($rawId)) {
            return $this->decodeGlobalOrNumericId($rawId);
        }

        return 0;
    }

    private function decodeGlobalOrNumericId(string $rawId): int
    {
        if (is_numeric($rawId)) {
            return (int) $rawId;
        }

        if (class_exists('\GraphQLRelay\Relay')) {
            $decoded = \GraphQLRelay\Relay::fromGlobalId($rawId);
            if (is_array($decoded) && isset($decoded['id']) && is_numeric($decoded['id'])) {
                return (int) $decoded['id'];
            }
        }

        $decodedStr = base64_decode($rawId, true);
        if (is_string($decodedStr) && str_contains($decodedStr, ':')) {
            $parts = explode(':', $decodedStr, 2);
            if (isset($parts[1]) && is_numeric($parts[1])) {
                return (int) $parts[1];
            }
        }

        return 0;
    }
}