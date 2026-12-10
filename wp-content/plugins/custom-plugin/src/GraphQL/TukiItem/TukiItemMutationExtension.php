<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\TukiItem;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\PostGraphqlHelper;
use GraphQL\Error\UserError;

final class TukiItemMutationExtension
{
    public const string POST_TYPE = 'tuki_item';
    public const string META_KEY_MA_HANG = 'fg_tuki_info_ma_hang';

    /** @var list<string> */
    public const array ALLOWED_LINK_STATUSES = [
        'unlinked',
        'auto_matched',
        'linked',
        'ignored',
    ];

    private const string GROUP_INFO_KEY = 'field_6b10a1c0d1003';
    private const string GROUP_LINK_KEY = 'field_6b10a1c0d1012';
    private const string GROUP_SHOPEE1_KEY = 'field_6b10a1c0d1041';
    private const string GROUP_TIKTOK_KEY = 'field_6b10a1c0d1051';

    /** @var array<string, string> */
    private const array INFO_SUB_KEYS = [
        'ma_hang'      => 'field_6b10a1c0d1004',
        'nhom_hang'    => 'field_6b10a1c0d1005',
        'dvt'          => 'field_6b10a1c0d1007',
        'ten_mat_hang' => 'field_6b10a1c0d1006',
        'gia_ban'      => 'field_6b10a1c0d1008',
        'ton_kho'      => 'field_6b10a1c0d1009',
        'ton_demo'     => 'field_6b10a1c0d1030',
        'is_demo_code' => 'field_6b10a1c0d1031',
        'last_synced_at' => 'field_6b10a1c0d1010',
        'ghi_chu_kho'  => 'field_6b10a1c0d1032',
    ];

    /** @var array<string, string> */
    private const array LINK_SUB_KEYS = [
        'link_status'       => 'field_6b10a1c0d1013',
        'wp_product'        => 'field_6b10a1c0d1014',
        'legacy_product_id' => 'field_6b10a1c0d1015',
        'legacy_color_id'   => 'field_6b10a1c0d1016',
        'legacy_size_id'    => 'field_6b10a1c0d1017',
        'ghi_chu'           => 'field_6b10a1c0d1018',
    ];

    /** @var array<string, string> */
    private const array SHOPEE1_SUB_KEYS = [
        'item_id'             => 'field_6b10a1c0d1042',
        'variation_id'        => 'field_6b10a1c0d1043',
        'ton_kho'             => 'field_6b10a1c0d1044',
        'ten_san_pham'        => 'field_6b10a1c0d1045',
        'thong_tin_phan_loai' => 'field_6b10a1c0d1046',
        'gia_ban'             => 'field_6b10a1c0d1047',
    ];

    /** @var array<string, string> */
    private const array TIKTOK_SUB_KEYS = [
        'product_id'          => 'field_6b10a1c0d1052',
        'sku_id'              => 'field_6b10a1c0d1053',
        'ton_kho'             => 'field_6b10a1c0d1054',
        'ten_san_pham'        => 'field_6b10a1c0d1055',
        'thong_tin_phan_loai' => 'field_6b10a1c0d1056',
        'gia_ban'             => 'field_6b10a1c0d1057',
    ];

    /** @var array<string, array<string, array{key: string, type: 'string'|'int'|'float'|'bool'}>> */
    private const array FALLBACK_FIELD_MAP = [
        'FitgearTukiItemMetaInfo' => [
            'maHang'       => ['key' => 'fg_tuki_info_ma_hang', 'type' => 'string'],
            'nhomHang'     => ['key' => 'fg_tuki_info_nhom_hang', 'type' => 'string'],
            'dvt'          => ['key' => 'fg_tuki_info_dvt', 'type' => 'string'],
            'tenMatHang'   => ['key' => 'fg_tuki_info_ten_mat_hang', 'type' => 'string'],
            'giaBan'       => ['key' => 'fg_tuki_info_gia_ban', 'type' => 'float'],
            'tonKho'       => ['key' => 'fg_tuki_info_ton_kho', 'type' => 'int'],
            'tonDemo'      => ['key' => 'fg_tuki_info_ton_demo', 'type' => 'int'],
            'isDemoCode'   => ['key' => 'fg_tuki_info_is_demo_code', 'type' => 'bool'],
            'lastSyncedAt' => ['key' => 'fg_tuki_info_last_synced_at', 'type' => 'string'],
            'ghiChuKho'    => ['key' => 'fg_tuki_info_ghi_chu_kho', 'type' => 'string'],
        ],
        'FitgearTukiItemMetaLink' => [
            'linkStatus'      => ['key' => 'fg_tuki_link_link_status', 'type' => 'string'],
            'legacyProductId' => ['key' => 'fg_tuki_link_legacy_product_id', 'type' => 'string'],
            'legacyColorId'   => ['key' => 'fg_tuki_link_legacy_color_id', 'type' => 'string'],
            'legacySizeId'    => ['key' => 'fg_tuki_link_legacy_size_id', 'type' => 'string'],
            'ghiChu'          => ['key' => 'fg_tuki_link_ghi_chu', 'type' => 'string'],
        ],
        'FitgearTukiItemMetaShopee1' => [
            'itemId'           => ['key' => 'fg_tuki_shopee1_item_id', 'type' => 'string'],
            'variationId'      => ['key' => 'fg_tuki_shopee1_variation_id', 'type' => 'string'],
            'tonKho'           => ['key' => 'fg_tuki_shopee1_ton_kho', 'type' => 'int'],
            'tenSanPham'       => ['key' => 'fg_tuki_shopee1_ten_san_pham', 'type' => 'string'],
            'thongTinPhanLoai' => ['key' => 'fg_tuki_shopee1_thong_tin_phan_loai', 'type' => 'string'],
            'giaBan'           => ['key' => 'fg_tuki_shopee1_gia_ban', 'type' => 'float'],
        ],
        'FitgearTukiItemMetaTiktok' => [
            'productId'        => ['key' => 'fg_tuki_tiktok_product_id', 'type' => 'string'],
            'skuId'            => ['key' => 'fg_tuki_tiktok_sku_id', 'type' => 'string'],
            'tonKho'           => ['key' => 'fg_tuki_tiktok_ton_kho', 'type' => 'int'],
            'tenSanPham'       => ['key' => 'fg_tuki_tiktok_ten_san_pham', 'type' => 'string'],
            'thongTinPhanLoai' => ['key' => 'fg_tuki_tiktok_thong_tin_phan_loai', 'type' => 'string'],
            'giaBan'           => ['key' => 'fg_tuki_tiktok_gia_ban', 'type' => 'float'],
        ],
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerMutationInputs(...));
        add_action('graphql_post_object_mutation_update_additional_data', $this->saveTukiItemAcfMeta(...), 10, 6);
        add_filter('graphql_resolve_field', $this->resolveTukiItemAcfSubfields(...), 10, 9);
    }

    public function registerMutationInputs(): void
    {
        if (!function_exists('register_graphql_input_type') || !function_exists('register_graphql_fields')) {
            return;
        }

        register_graphql_input_type('FitgearTukiItemMetaInfoInput', [
            'description' => 'Dữ liệu kho Tuki (fg_tuki_info)',
            'fields'      => [
                'maHang'       => ['type' => 'String', 'description' => 'Mã hàng Tuki (bắt buộc khi tạo mới, duy nhất)'],
                'nhomHang'     => ['type' => 'String', 'description' => 'Nhóm hàng trong phần mềm Tuki'],
                'dvt'          => ['type' => 'String', 'description' => 'Đơn vị tính (ĐVT)'],
                'tenMatHang'   => ['type' => 'String', 'description' => 'Tên mặt hàng trong kho Tuki'],
                'giaBan'       => ['type' => 'Float', 'description' => 'Giá bán niêm yết Tuki (đ)'],
                'tonKho'       => ['type' => 'Int', 'description' => 'Số lượng tồn kho thực tế'],
                'tonDemo'      => ['type' => 'Int', 'description' => 'Số lượng hàng trưng bày / demo'],
                'isDemoCode'   => ['type' => 'Boolean', 'description' => 'Đánh dấu mã Demo chuyên biệt (DM*/FG*)'],
                'lastSyncedAt' => ['type' => 'String', 'description' => 'Thời điểm đồng bộ gần nhất'],
                'ghiChuKho'    => ['type' => 'String', 'description' => 'Ghi chú kho Tuki'],
            ],
        ]);

        register_graphql_input_type('FitgearTukiItemMetaLinkInput', [
            'description' => 'Thông tin liên kết với sản phẩm FitgearShop CMS & Website cũ (fg_tuki_link)',
            'fields'      => [
                'linkStatus'      => [
                    'type'        => 'String',
                    'description' => 'Trạng thái liên kết: "unlinked", "auto_matched", "linked", "ignored"',
                ],
                'wpProduct'       => [
                    'type'        => 'Int',
                    'description' => 'ID bài viết sản phẩm (post_type: product) trên FitgearShop CMS (truyền 0 để gỡ liên kết)',
                ],
                'legacyProductId' => ['type' => 'String', 'description' => 'Product ID trên hệ thống web cũ'],
                'legacyColorId'   => ['type' => 'String', 'description' => 'Color ID trên hệ thống web cũ'],
                'legacySizeId'    => ['type' => 'String', 'description' => 'Size ID trên hệ thống web cũ'],
                'ghiChu'          => ['type' => 'String', 'description' => 'Ghi chú nội bộ đối chiếu sản phẩm'],
            ],
        ]);

        register_graphql_input_type('FitgearTukiItemMetaShopee1Input', [
            'description' => 'Thông tin đồng bộ kênh BigSeller Shopee1 (fg_tuki_shopee1)',
            'fields'      => [
                'itemId'           => ['type' => 'String', 'description' => 'Item_ID trên Shopee1'],
                'variationId'      => ['type' => 'String', 'description' => 'Variation_ID trên Shopee1 (để trống nếu không có phân loại)'],
                'tonKho'           => ['type' => 'Int', 'description' => 'Tồn kho đồng bộ Shopee1'],
                'tenSanPham'       => ['type' => 'String', 'description' => 'Tên sản phẩm trên Shopee1'],
                'thongTinPhanLoai' => ['type' => 'String', 'description' => 'Tên phân loại hàng trên Shopee1'],
                'giaBan'           => ['type' => 'Float', 'description' => 'Giá bán trên Shopee1 (đ)'],
            ],
        ]);

        register_graphql_input_type('FitgearTukiItemMetaTiktokInput', [
            'description' => 'Thông tin đồng bộ kênh BigSeller TikTok (fg_tuki_tiktok)',
            'fields'      => [
                'productId'        => ['type' => 'String', 'description' => 'Product_ID trên TikTok Shop'],
                'skuId'            => ['type' => 'String', 'description' => 'Sku_ID trên TikTok Shop (để trống nếu không có phân loại)'],
                'tonKho'           => ['type' => 'Int', 'description' => 'Tồn kho đồng bộ TikTok'],
                'tenSanPham'       => ['type' => 'String', 'description' => 'Tên sản phẩm trên TikTok Shop'],
                'thongTinPhanLoai' => ['type' => 'String', 'description' => 'Tên phân loại hàng trên TikTok'],
                'giaBan'           => ['type' => 'Float', 'description' => 'Giá bán trên TikTok Shop (đ)'],
            ],
        ]);

        register_graphql_input_type('FitgearTukiItemMetaInput', [
            'description' => 'Input cập nhật ACF Fitgear Tuki Item Meta',
            'fields'      => [
                'info'    => ['type' => 'FitgearTukiItemMetaInfoInput', 'description' => 'Nhóm dữ liệu kho Tuki (fg_tuki_info)'],
                'link'    => ['type' => 'FitgearTukiItemMetaLinkInput', 'description' => 'Nhóm liên kết Website (fg_tuki_link)'],
                'shopee1' => ['type' => 'FitgearTukiItemMetaShopee1Input', 'description' => 'Nhóm liên kết BigSeller Shopee1 (fg_tuki_shopee1)'],
                'tiktok'  => ['type' => 'FitgearTukiItemMetaTiktokInput', 'description' => 'Nhóm liên kết BigSeller TikTok (fg_tuki_tiktok)'],
            ],
        ]);

        foreach (['CreateTukiItemInput', 'UpdateTukiItemInput'] as $inputType) {
            register_graphql_fields($inputType, [
                'fitgearTukiItemMeta' => [
                    'type'        => 'FitgearTukiItemMetaInput',
                    'description' => 'Dữ liệu ACF meta của mã hàng kho Tuki',
                ],
            ]);
        }
    }

    /**
     * @param array<string, mixed> $input
     * @throws UserError
     */
    public function saveTukiItemAcfMeta(
        int $postId,
        array $input,
        mixed $postTypeObject,
        string $mutationName,
        mixed $context,
        mixed $info
    ): void {
        $postTypeName = is_object($postTypeObject) ? ($postTypeObject->name ?? '') : (string) $postTypeObject;
        if ($postTypeName !== self::POST_TYPE) {
            return;
        }

        $isCreate = $mutationName === 'createTukiItem';
        $hasMeta = isset($input['fitgearTukiItemMeta']) && is_array($input['fitgearTukiItemMeta']);

        if (!$hasMeta) {
            if ($isCreate) {
                throw new UserError(
                    'Trường bắt buộc "fitgearTukiItemMeta.info.maHang" không được để trống khi tạo mới mã hàng kho.'
                );
            }
            return;
        }

        if (!function_exists('update_field')) {
            throw new UserError('Plugin Advanced Custom Fields (ACF) chưa được kích hoạt trên hệ thống.');
        }

        $metaInput = $input['fitgearTukiItemMeta'];

        try {
            $infoInput = isset($metaInput['info']) && is_array($metaInput['info']) ? $metaInput['info'] : [];
            if ($isCreate || $infoInput !== []) {
                $this->persistInfoFields($postId, $infoInput, $isCreate);
            }

            $linkInput = isset($metaInput['link']) && is_array($metaInput['link']) ? $metaInput['link'] : [];
            if ($isCreate || $linkInput !== []) {
                $this->persistLinkFields($postId, $linkInput, $isCreate);
            }

            if (isset($metaInput['shopee1']) && is_array($metaInput['shopee1'])) {
                $this->persistChannelFields(
                    $postId,
                    $metaInput['shopee1'],
                    self::GROUP_SHOPEE1_KEY,
                    'fg_tuki_shopee1',
                    self::SHOPEE1_SUB_KEYS,
                    [
                        'itemId'           => 'item_id',
                        'variationId'      => 'variation_id',
                        'tenSanPham'       => 'ten_san_pham',
                        'thongTinPhanLoai' => 'thong_tin_phan_loai',
                    ],
                    'fitgearTukiItemMeta.shopee1'
                );
            }

            if (isset($metaInput['tiktok']) && is_array($metaInput['tiktok'])) {
                $this->persistChannelFields(
                    $postId,
                    $metaInput['tiktok'],
                    self::GROUP_TIKTOK_KEY,
                    'fg_tuki_tiktok',
                    self::TIKTOK_SUB_KEYS,
                    [
                        'productId'        => 'product_id',
                        'skuId'            => 'sku_id',
                        'tenSanPham'       => 'ten_san_pham',
                        'thongTinPhanLoai' => 'thong_tin_phan_loai',
                    ],
                    'fitgearTukiItemMeta.tiktok'
                );
            }
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(
                sprintf('[Fitgear Custom Plugin] Lỗi lưu ACF tuki_item (post_id=%d): %s', $postId, $e->getMessage())
            );
            throw new UserError('Không thể lưu dữ liệu fitgearTukiItemMeta vào hệ thống.');
        }
    }

    public function resolveTukiItemAcfSubfields(
        mixed $result,
        mixed $source,
        array $args,
        mixed $context,
        mixed $info,
        string $typeName,
        string $fieldKey,
        mixed $field,
        mixed $fieldResolver
    ): mixed {
        return PostGraphqlHelper::resolveMetaSubfield(
            $result,
            $source,
            $typeName,
            $fieldKey,
            self::FALLBACK_FIELD_MAP
        );
    }

    /**
     * @param array<string, mixed> $infoInput
     * @throws UserError
     */
    private function persistInfoFields(int $postId, array $infoInput, bool $isCreate): void
    {
        $toSave = [];

        if (array_key_exists('maHang', $infoInput)) {
            $maHang = InputSanitizer::sanitizeText($infoInput['maHang'], 'fitgearTukiItemMeta.info.maHang');
            if ($maHang === '') {
                throw new UserError('Trường "fitgearTukiItemMeta.info.maHang" không được để trống.');
            }
            PostGraphqlHelper::assertUniqueMetaValue(
                self::POST_TYPE,
                self::META_KEY_MA_HANG,
                $maHang,
                'fitgearTukiItemMeta.info.maHang',
                $postId
            );
            $toSave['ma_hang'] = $maHang;
        } elseif ($isCreate) {
            throw new UserError(
                'Trường bắt buộc "fitgearTukiItemMeta.info.maHang" không được để trống khi tạo mới mã hàng kho.'
            );
        }

        $textFields = [
            'nhomHang'     => 'nhom_hang',
            'dvt'          => 'dvt',
            'tenMatHang'   => 'ten_mat_hang',
            'lastSyncedAt' => 'last_synced_at',
            'ghiChuKho'    => 'ghi_chu_kho',
        ];

        foreach ($textFields as $gqlKey => $acfName) {
            if (array_key_exists($gqlKey, $infoInput)) {
                $toSave[$acfName] = InputSanitizer::sanitizeText(
                    $infoInput[$gqlKey],
                    'fitgearTukiItemMeta.info.' . $gqlKey
                );
            }
        }

        if (array_key_exists('giaBan', $infoInput)) {
            $giaBan = InputSanitizer::sanitizeFloat($infoInput['giaBan'], 'fitgearTukiItemMeta.info.giaBan');
            $toSave['gia_ban'] = $giaBan ?? '';
        }

        foreach (['tonKho' => 'ton_kho', 'tonDemo' => 'ton_demo'] as $gqlKey => $acfName) {
            if (array_key_exists($gqlKey, $infoInput)) {
                $qty = InputSanitizer::sanitizeInt($infoInput[$gqlKey], 'fitgearTukiItemMeta.info.' . $gqlKey);
                $toSave[$acfName] = $qty ?? '';
            }
        }

        if (array_key_exists('isDemoCode', $infoInput)) {
            $isDemo = InputSanitizer::sanitizeBool($infoInput['isDemoCode'], 'fitgearTukiItemMeta.info.isDemoCode');
            $toSave['is_demo_code'] = $isDemo ? '1' : '0';
        } elseif ($isCreate) {
            $toSave['is_demo_code'] = '0';
        }

        $this->writeGroupMeta($postId, self::GROUP_INFO_KEY, 'fg_tuki_info', self::INFO_SUB_KEYS, $toSave);
    }

    /**
     * @param array<string, mixed> $linkInput
     * @throws UserError
     */
    private function persistLinkFields(int $postId, array $linkInput, bool $isCreate): void
    {
        $toSave = [];

        if (array_key_exists('linkStatus', $linkInput)) {
            $status = InputSanitizer::sanitizeEnum(
                $linkInput['linkStatus'],
                self::ALLOWED_LINK_STATUSES,
                'fitgearTukiItemMeta.link.linkStatus'
            );
            $toSave['link_status'] = $status !== '' ? $status : 'unlinked';
        } elseif ($isCreate) {
            $toSave['link_status'] = 'unlinked';
        }

        if (array_key_exists('wpProduct', $linkInput)) {
            $productId = InputSanitizer::sanitizeInt(
                $linkInput['wpProduct'],
                'fitgearTukiItemMeta.link.wpProduct'
            );

            if ($productId === null || $productId === 0) {
                $toSave['wp_product'] = '';
            } else {
                if (get_post_type($productId) !== 'product') {
                    throw new UserError(
                        sprintf(
                            'Sản phẩm liên kết "wpProduct" (ID: %d) không tồn tại hoặc không thuộc post_type "product".',
                            $productId
                        )
                    );
                }
                $toSave['wp_product'] = $productId;
            }
        }

        $textFields = [
            'legacyProductId' => 'legacy_product_id',
            'legacyColorId'   => 'legacy_color_id',
            'legacySizeId'    => 'legacy_size_id',
        ];

        foreach ($textFields as $gqlKey => $acfName) {
            if (array_key_exists($gqlKey, $linkInput)) {
                $toSave[$acfName] = InputSanitizer::sanitizeText(
                    $linkInput[$gqlKey],
                    'fitgearTukiItemMeta.link.' . $gqlKey
                );
            }
        }

        if (array_key_exists('ghiChu', $linkInput)) {
            $toSave['ghi_chu'] = InputSanitizer::sanitizeTextarea(
                $linkInput['ghiChu'],
                'fitgearTukiItemMeta.link.ghiChu'
            );
        }

        $this->writeGroupMeta($postId, self::GROUP_LINK_KEY, 'fg_tuki_link', self::LINK_SUB_KEYS, $toSave);
    }

    /**
     * Lưu dữ liệu đồng bộ kênh thương mại điện tử (Shopee1 / TikTok).
     *
     * @param array<string, mixed>  $channelInput
     * @param array<string, string> $subKeys
     * @param array<string, string> $textFieldMap
     * @throws UserError
     */
    private function persistChannelFields(
        int $postId,
        array $channelInput,
        string $groupKey,
        string $groupPrefix,
        array $subKeys,
        array $textFieldMap,
        string $errorPrefix
    ): void {
        $toSave = [];

        foreach ($textFieldMap as $gqlKey => $acfName) {
            if (array_key_exists($gqlKey, $channelInput)) {
                $toSave[$acfName] = InputSanitizer::sanitizeText(
                    $channelInput[$gqlKey],
                    $errorPrefix . '.' . $gqlKey
                );
            }
        }

        if (array_key_exists('tonKho', $channelInput)) {
            $qty = InputSanitizer::sanitizeInt($channelInput['tonKho'], $errorPrefix . '.tonKho');
            $toSave['ton_kho'] = $qty ?? '';
        }

        if (array_key_exists('giaBan', $channelInput)) {
            $price = InputSanitizer::sanitizeFloat($channelInput['giaBan'], $errorPrefix . '.giaBan');
            $toSave['gia_ban'] = $price ?? '';
        }

        $this->writeGroupMeta($postId, $groupKey, $groupPrefix, $subKeys, $toSave);
    }

    /**
     * Ghi đồng bộ dữ liệu nhóm trường ACF và các bản ghi postmeta tương ứng.
     *
     * @param array<string, string> $subKeys
     * @param array<string, mixed>  $toSave
     */
    private function writeGroupMeta(
        int $postId,
        string $groupKey,
        string $groupPrefix,
        array $subKeys,
        array $toSave
    ): void {
        if ($toSave === []) {
            return;
        }

        update_post_meta($postId, $groupPrefix, '');
        update_post_meta($postId, '_' . $groupPrefix, $groupKey);

        foreach ($toSave as $acfName => $cleanValue) {
            $subKey = $subKeys[$acfName];
            update_field($subKey, $cleanValue, $postId);
            update_post_meta($postId, $groupPrefix . '_' . $acfName, $cleanValue);
            update_post_meta($postId, '_' . $groupPrefix . '_' . $acfName, $subKey);
        }
    }
}