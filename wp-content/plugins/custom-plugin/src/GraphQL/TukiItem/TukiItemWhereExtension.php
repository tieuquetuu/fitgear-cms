<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\TukiItem;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\PostGraphqlHelper;
use GraphQL\Error\UserError;

final class TukiItemWhereExtension
{
    private const string POST_TYPE = TukiItemMutationExtension::POST_TYPE;
    private const string WHERE_INPUT_TYPE = 'FitgearTukiItemMetaWhereArgs';
    private const string WHERE_ARG_NAME = 'fitgearTukiItemMeta';

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerWhereSchema(...), 99);
        add_filter('graphql_post_object_connection_query_args', $this->applyWhereQuery(...), 10, 5);
    }

    public function registerWhereSchema(): void
    {
        if (!function_exists('register_graphql_input_type')) {
            return;
        }

        register_graphql_input_type(self::WHERE_INPUT_TYPE, [
            'description' => 'Bộ lọc truy vấn danh sách mã hàng kho theo dữ liệu ACF Fitgear Tuki Item Meta',
            'fields'      => [
                'search'          => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Tìm kiếm mờ (LIKE %...%) theo mã hàng (maHang) hoặc tên mặt hàng (tenMatHang).',
                ],
                'maHang'          => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Danh sách mã hàng Tuki (info.maHang) cần khớp chính xác.',
                ],
                'maHangLike'      => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Tìm kiếm mờ (LIKE %...%) trên trường info.maHang.',
                ],
                'nhomHang'        => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Danh sách nhóm hàng (info.nhomHang) cần lọc.',
                ],
                'isDemoCode'      => [
                    'type'        => 'Boolean',
                    'description' => 'Lọc theo mã Demo chuyên biệt (info.isDemoCode: true / false).',
                ],
                'linkStatus'      => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Danh sách trạng thái liên kết (link.linkStatus): "unlinked", "auto_matched", "linked", "ignored".',
                ],
                'wpProduct'       => [
                    'type'         => ['list_of' => 'Int'],
                    'defaultValue' => [],
                    'description'  => 'Danh sách ID sản phẩm FitgearShop CMS (link.wpProduct) cần lọc.',
                ],
                'legacyProductId' => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Danh sách Product ID web cũ (link.legacyProductId) cần lọc.',
                ],
                'shopee1ItemId'   => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Danh sách Item_ID Shopee1 (shopee1.itemId) cần lọc.',
                ],
                'tiktokProductId' => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Danh sách Product_ID TikTok (tiktok.productId) cần lọc.',
                ],
                'hasShopee1'      => [
                    'type'        => 'Boolean',
                    'description' => 'Lọc mã hàng đã gắn Item_ID Shopee1 (true) hoặc chưa gắn (false).',
                ],
                'hasTiktok'       => [
                    'type'        => 'Boolean',
                    'description' => 'Lọc mã hàng đã gắn Product_ID TikTok (true) hoặc chưa gắn (false).',
                ],
            ],
        ]);

        if (function_exists('register_graphql_connection_where_arg')) {
            register_graphql_connection_where_arg('RootQuery', 'TukiItem', self::WHERE_ARG_NAME, [
                'type'        => self::WHERE_INPUT_TYPE,
                'description' => 'Lọc mã hàng kho Tuki theo metadata ACF (fitgearTukiItemMeta)',
            ]);
        }
    }

    /**
     * @param array<string, mixed> $queryArgs
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     * @throws UserError
     */
    public function applyWhereQuery(
        array $queryArgs,
        mixed $source,
        array $args,
        mixed $context,
        mixed $info
    ): array {
        $postTypes = isset($queryArgs['post_type']) ? (array) $queryArgs['post_type'] : [];
        if (!in_array(self::POST_TYPE, $postTypes, true)) {
            return $queryArgs;
        }

        $metaWhere = $args['where'][self::WHERE_ARG_NAME] ?? null;
        if (!is_array($metaWhere) || $metaWhere === []) {
            return $queryArgs;
        }

        try {
            $clauses = $this->buildWhereClauses($metaWhere);

            return PostGraphqlHelper::mergeMetaQuery($queryArgs, $clauses);
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(sprintf('[Fitgear Custom Plugin] Lỗi lọc where tukiItems: %s', $e->getMessage()));
            throw new UserError('Không thể thực thi bộ lọc fitgearTukiItemMeta trên tukiItems.');
        }
    }

    /**
     * @param array<string, mixed> $metaWhere
     * @return list<array<string, mixed>>
     * @throws UserError
     */
    private function buildWhereClauses(array $metaWhere): array
    {
        $clauses = [];

        if (isset($metaWhere['search']) && $metaWhere['search'] !== null) {
            $searchTerm = InputSanitizer::sanitizeText($metaWhere['search'], 'fitgearTukiItemMeta.search');
            if ($searchTerm !== '') {
                $clauses[] = [
                    'relation' => 'OR',
                    [
                        'key'     => 'fg_tuki_info_ma_hang',
                        'value'   => $searchTerm,
                        'compare' => 'LIKE',
                    ],
                    [
                        'key'     => 'fg_tuki_info_ten_mat_hang',
                        'value'   => $searchTerm,
                        'compare' => 'LIKE',
                    ],
                ];
            }
        }

        if (array_key_exists('maHang', $metaWhere)) {
            $codes = InputSanitizer::sanitizeStringList($metaWhere['maHang'], 'maHang', self::WHERE_ARG_NAME);
            if ($codes !== []) {
                $clauses[] = [
                    'key'     => 'fg_tuki_info_ma_hang',
                    'value'   => $codes,
                    'compare' => 'IN',
                ];
            }
        }

        if (isset($metaWhere['maHangLike']) && $metaWhere['maHangLike'] !== null) {
            $codeLike = InputSanitizer::sanitizeText($metaWhere['maHangLike'], 'fitgearTukiItemMeta.maHangLike');
            if ($codeLike !== '') {
                $clauses[] = [
                    'key'     => 'fg_tuki_info_ma_hang',
                    'value'   => $codeLike,
                    'compare' => 'LIKE',
                ];
            }
        }

        if (array_key_exists('nhomHang', $metaWhere)) {
            $groups = InputSanitizer::sanitizeStringList($metaWhere['nhomHang'], 'nhomHang', self::WHERE_ARG_NAME);
            if ($groups !== []) {
                $clauses[] = [
                    'key'     => 'fg_tuki_info_nhom_hang',
                    'value'   => $groups,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('isDemoCode', $metaWhere) && $metaWhere['isDemoCode'] !== null) {
            $isDemo = InputSanitizer::sanitizeBool($metaWhere['isDemoCode'], 'fitgearTukiItemMeta.isDemoCode');
            if ($isDemo) {
                $clauses[] = [
                    'key'     => 'fg_tuki_info_is_demo_code',
                    'value'   => '1',
                    'compare' => '=',
                ];
            } else {
                $clauses[] = [
                    'relation' => 'OR',
                    [
                        'key'     => 'fg_tuki_info_is_demo_code',
                        'value'   => '0',
                        'compare' => '=',
                    ],
                    [
                        'key'     => 'fg_tuki_info_is_demo_code',
                        'compare' => 'NOT EXISTS',
                    ],
                ];
            }
        }

        if (array_key_exists('linkStatus', $metaWhere)) {
            $statuses = InputSanitizer::sanitizeStringList($metaWhere['linkStatus'], 'linkStatus', self::WHERE_ARG_NAME);
            if ($statuses !== []) {
                foreach ($statuses as $status) {
                    InputSanitizer::sanitizeEnum(
                        $status,
                        TukiItemMutationExtension::ALLOWED_LINK_STATUSES,
                        'fitgearTukiItemMeta.linkStatus'
                    );
                }
                $clauses[] = [
                    'key'     => 'fg_tuki_link_link_status',
                    'value'   => $statuses,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('wpProduct', $metaWhere)) {
            $productIds = InputSanitizer::sanitizeIntList($metaWhere['wpProduct'], 'wpProduct', self::WHERE_ARG_NAME);
            if ($productIds !== []) {
                $clauses[] = [
                    'key'     => 'fg_tuki_link_wp_product',
                    'value'   => array_map('strval', $productIds),
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('legacyProductId', $metaWhere)) {
            $legacyIds = InputSanitizer::sanitizeStringList(
                $metaWhere['legacyProductId'],
                'legacyProductId',
                self::WHERE_ARG_NAME
            );
            if ($legacyIds !== []) {
                $clauses[] = [
                    'key'     => 'fg_tuki_link_legacy_product_id',
                    'value'   => $legacyIds,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('shopee1ItemId', $metaWhere)) {
            $shopeeIds = InputSanitizer::sanitizeStringList(
                $metaWhere['shopee1ItemId'],
                'shopee1ItemId',
                self::WHERE_ARG_NAME
            );
            if ($shopeeIds !== []) {
                $clauses[] = [
                    'key'     => 'fg_tuki_shopee1_item_id',
                    'value'   => $shopeeIds,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('tiktokProductId', $metaWhere)) {
            $tiktokIds = InputSanitizer::sanitizeStringList(
                $metaWhere['tiktokProductId'],
                'tiktokProductId',
                self::WHERE_ARG_NAME
            );
            if ($tiktokIds !== []) {
                $clauses[] = [
                    'key'     => 'fg_tuki_tiktok_product_id',
                    'value'   => $tiktokIds,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('hasShopee1', $metaWhere) && $metaWhere['hasShopee1'] !== null) {
            $hasShopee1 = InputSanitizer::sanitizeBool($metaWhere['hasShopee1'], 'fitgearTukiItemMeta.hasShopee1');
            $clauses[] = $this->buildNonEmptyMetaClause('fg_tuki_shopee1_item_id', $hasShopee1);
        }

        if (array_key_exists('hasTiktok', $metaWhere) && $metaWhere['hasTiktok'] !== null) {
            $hasTiktok = InputSanitizer::sanitizeBool($metaWhere['hasTiktok'], 'fitgearTukiItemMeta.hasTiktok');
            $clauses[] = $this->buildNonEmptyMetaClause('fg_tuki_tiktok_product_id', $hasTiktok);
        }

        return $clauses;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildNonEmptyMetaClause(string $metaKey, bool $mustExist): array
    {
        if ($mustExist) {
            return [
                'relation' => 'AND',
                [
                    'key'     => $metaKey,
                    'compare' => 'EXISTS',
                ],
                [
                    'key'     => $metaKey,
                    'value'   => '',
                    'compare' => '!=',
                ],
            ];
        }

        return [
            'relation' => 'OR',
            [
                'key'     => $metaKey,
                'compare' => 'NOT EXISTS',
            ],
            [
                'key'     => $metaKey,
                'value'   => '',
                'compare' => '=',
            ],
        ];
    }
}