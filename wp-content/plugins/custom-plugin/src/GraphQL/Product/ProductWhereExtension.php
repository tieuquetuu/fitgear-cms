<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Product;

use Fitgear\Cms\Support\InputSanitizer;
use WP_Query;

final class ProductWhereExtension
{
    private const string WHERE_INPUT_TYPE = 'FitgearLegacyProductMetaWhereArgs';

    private const array TARGET_WHERE_TYPES = [
        'RootQueryToProductConnectionWhereArgs',
        'ProductCategoryToProductConnectionWhereArgs',
        'ProductBrandToProductConnectionWhereArgs',
        'ProductTagToProductConnectionWhereArgs',
    ];

    /**
     * @var array<int, string>
     */
    private array $pendingTukiCodes = [];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerWhereInputType(...), 10);
        add_filter('graphql_input_fields', $this->injectWhereField(...), 10, 2);
        add_filter('graphql_post_object_connection_query_args', $this->applyProductWhereQueryArgs(...), 10, 5);
        add_filter('graphql_product_connection_query_args', $this->applyWooProductWhereQueryArgs(...), 10, 5);
    }

    public function registerWhereInputType(): void
    {
        if (!function_exists('register_graphql_input_type')) {
            return;
        }

        register_graphql_input_type(
            self::WHERE_INPUT_TYPE,
            [
                'description' => 'Bộ lọc sản phẩm theo metadata kế thừa Fitgear (fitgearLegacyProductMeta).',
                'fields' => [
                    'search' => [
                        'type' => 'String',
                        'description' => 'Tìm mờ (LIKE) trên fg_desc_title, fg_desc_title_2 hoặc fg_info_id.',
                    ],
                    'id' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo danh sách ID sản phẩm hệ thống cũ (fg_info_id).',
                    ],
                    'categoryId' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo danh sách ID danh mục cũ (fg_desc_category_id).',
                    ],
                    'brandId' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo danh sách ID thương hiệu cũ (fg_desc_brand_id).',
                    ],
                    'stock' => [
                        'type' => 'String',
                        'description' => 'Lọc tình trạng kho ("0" hoặc "1").',
                    ],
                    'published' => [
                        'type' => 'String',
                        'description' => 'Lọc trạng thái hiển thị ("0" hoặc "1").',
                    ],
                    'hot' => [
                        'type' => 'String',
                        'description' => 'Lọc sản phẩm nổi bật ("0" hoặc "1").',
                    ],
                    'homeSale' => [
                        'type' => 'String',
                        'description' => 'Lọc khuyến mãi trang chủ ("0" hoặc "1").',
                    ],
                    'homeSapve' => [
                        'type' => 'String',
                        'description' => 'Lọc hàng sắp về trang chủ ("0" hoặc "1").',
                    ],
                    'showSize' => [
                        'type' => 'String',
                        'description' => 'Lọc trạng thái hiện Size ("0" hoặc "1").',
                    ],
                    'status' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo tình trạng ("1", "2", "3").',
                    ],
                    'tukiCode' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo mã hàng kho Tuki trong biến thể sizes hoặc colors.',
                    ],
                ],
            ]
        );
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function injectWhereField(array $fields, string $typeName): array
    {
        if (!in_array($typeName, self::TARGET_WHERE_TYPES, true)) {
            return $fields;
        }

        $fields['fitgearLegacyProductMeta'] = [
            'type' => self::WHERE_INPUT_TYPE,
            'description' => 'Lọc sản phẩm theo trường ACF Fitgear Legacy Product Meta.',
        ];

        return $fields;
    }

    /**
     * @param array<string, mixed> $queryArgs
     * @param array<string, mixed> $whereArgs
     * @return array<string, mixed>
     */
    public function applyProductWhereQueryArgs(
        array $queryArgs,
        mixed $source,
        array $whereArgs,
        mixed $context,
        mixed $info
    ): array {
        $postTypes = (array) ($queryArgs['post_type'] ?? []);
        if (!in_array('product', $postTypes, true)) {
            return $queryArgs;
        }

        return $this->buildMetaQueryFromWhere($queryArgs, $whereArgs);
    }

    /**
     * @param array<string, mixed> $queryArgs
     * @param array<string, mixed> $whereArgs
     * @return array<string, mixed>
     */
    public function applyWooProductWhereQueryArgs(
        array $queryArgs,
        mixed $source,
        array $whereArgs,
        mixed $context,
        mixed $info
    ): array {
        return $this->buildMetaQueryFromWhere($queryArgs, $whereArgs);
    }

    /**
     * @param array<string, mixed> $queryArgs
     * @param array<string, mixed> $whereArgs
     * @return array<string, mixed>
     */
    private function buildMetaQueryFromWhere(array $queryArgs, array $whereArgs): array
    {
        if (!empty($queryArgs['_fitgear_product_meta_applied'])) {
            return $queryArgs;
        }

        $filter = $whereArgs['fitgearLegacyProductMeta'] ?? null;
        if (!is_array($filter) || $filter === []) {
            return $queryArgs;
        }

        $queryArgs['_fitgear_product_meta_applied'] = true;
        $clauses = [];

        if (isset($filter['search']) && $filter['search'] !== '') {
            $search = InputSanitizer::sanitizeText($filter['search'], 'where.search');
            if ($search !== '') {
                $clauses[] = [
                    'relation' => 'OR',
                    [
                        'key' => 'fg_desc_title',
                        'value' => $search,
                        'compare' => 'LIKE',
                    ],
                    [
                        'key' => 'fg_desc_title_2',
                        'value' => $search,
                        'compare' => 'LIKE',
                    ],
                    [
                        'key' => 'fg_info_id',
                        'value' => $search,
                        'compare' => 'LIKE',
                    ],
                ];
            }
        }

        $inFilters = [
            'id' => 'fg_info_id',
            'categoryId' => 'fg_desc_category_id',
            'brandId' => 'fg_desc_brand_id',
        ];

        foreach ($inFilters as $argKey => $metaKey) {
            if (!array_key_exists($argKey, $filter) || $filter[$argKey] === null) {
                continue;
            }
            $values = InputSanitizer::sanitizeStringList($filter[$argKey], 'where.' . $argKey);
            if ($values !== []) {
                $clauses[] = [
                    'key' => $metaKey,
                    'value' => $values,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('status', $filter) && $filter['status'] !== null) {
            $statuses = InputSanitizer::sanitizeStringList($filter['status'], 'where.status');
            $validStatuses = [];
            foreach ($statuses as $st) {
                $validStatuses[] = InputSanitizer::sanitizeEnum($st, ['1', '2', '3'], 'where.status');
            }
            if ($validStatuses !== []) {
                $clauses[] = [
                    'key' => 'fg_desc_status',
                    'value' => $validStatuses,
                    'compare' => 'IN',
                ];
            }
        }

        $binaryRadioFilters = [
            'stock' => 'fg_info_stock',
            'published' => 'fg_info_published',
            'hot' => 'fg_info_hot',
            'homeSale' => 'fg_info_home_sale',
            'homeSapve' => 'fg_info_home_sapve',
            'showSize' => 'fg_info_show_size',
        ];

        foreach ($binaryRadioFilters as $argKey => $metaKey) {
            if (!array_key_exists($argKey, $filter) || $filter[$argKey] === null || $filter[$argKey] === '') {
                continue;
            }
            $binaryVal = InputSanitizer::sanitizeBinaryRadio($filter[$argKey], 'where.' . $argKey);
            $clauses[] = [
                'key' => $metaKey,
                'value' => $binaryVal,
                'compare' => '=',
            ];
        }

        if (array_key_exists('tukiCode', $filter) && $filter['tukiCode'] !== null) {
            $tukiCodes = InputSanitizer::sanitizeStringList($filter['tukiCode'], 'where.tukiCode');
            if ($tukiCodes !== []) {
                $this->pendingTukiCodes = $tukiCodes;
                add_filter('posts_where', $this->injectTukiCodeWhereSql(...), 10, 2);
            }
        }

        if ($clauses !== []) {
            $existingMetaQuery = is_array($queryArgs['meta_query'] ?? null) ? $queryArgs['meta_query'] : [];
            $merged = ['relation' => 'AND'];
            if ($existingMetaQuery !== []) {
                $merged[] = $existingMetaQuery;
            }
            foreach ($clauses as $clause) {
                $merged[] = $clause;
            }
            $queryArgs['meta_query'] = $merged;
        }

        return $queryArgs;
    }

    public function injectTukiCodeWhereSql(string $where, WP_Query $query): string
    {
        if ($this->pendingTukiCodes === []) {
            return $where;
        }

        $postTypes = (array) $query->get('post_type');
        if (!in_array('product', $postTypes, true)) {
            return $where;
        }

        global $wpdb;

        $codes = $this->pendingTukiCodes;
        $this->pendingTukiCodes = [];
        remove_filter('posts_where', $this->injectTukiCodeWhereSql(...), 10);

        $placeholders = implode(', ', array_fill(0, count($codes), '%s'));
        $sql = $wpdb->prepare(
            " AND EXISTS (
                SELECT 1 FROM {$wpdb->postmeta} fg_pm_tuki
                WHERE fg_pm_tuki.post_id = {$wpdb->posts}.ID
                  AND (
                      fg_pm_tuki.meta_key LIKE 'fg\\_size\\_%%\\_tuki\\_code'
                      OR fg_pm_tuki.meta_key LIKE 'fg\\_color\\_%%\\_tuki\\_code'
                  )
                  AND fg_pm_tuki.meta_value IN ({$placeholders})
            )",
            ...$codes
        );

        return $where . $sql;
    }
}