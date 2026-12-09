<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\ProductCategory;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\TermGraphqlHelper;
use GraphQL\Error\UserError;

final class CategoryWhereExtension
{
    private const string TAXONOMY = 'product_cat';
    private const string WHERE_INPUT_TYPE = 'FitgearLegacyProductCategoryMetaWhereArgs';
    private const string WHERE_ARG_NAME = 'fitgearLegacyProductCategoryMeta';

    /** @var array<string, string> */
    private const array META_KEYS = [
        'name'   => 'fg_info_name',
        'parent' => 'fg_info_parent',
        'key'    => 'fg_info_key',
        'id'     => 'fg_info_id',
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerWhereSchema(...), 99);
        add_filter('graphql_term_object_connection_query_args', $this->applyWhereQuery(...), 10, 5);
    }

    public function registerWhereSchema(): void
    {
        if (!function_exists('register_graphql_input_type')) {
            return;
        }

        register_graphql_input_type(self::WHERE_INPUT_TYPE, [
            'description' => 'Bộ lọc truy vấn theo dữ liệu ACF Fitgear Legacy Product Category Meta (fg_info)',
            'fields'      => [
                'search'    => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Tìm kiếm mờ (LIKE %...%) trên trường fg_info_name. Mặc định để trống.',
                ],
                'name'      => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các giá trị info.name (fg_info_name) cần khớp chính xác. Mặc định rỗng.',
                ],
                'nameLike'  => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Truy xuất các danh mục có info.name (fg_info_name) khớp kiểu LIKE %...%. Mặc định rỗng.',
                ],
                'parent'    => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các ID danh mục cha info.parent (fg_info_parent) cần lọc. Mặc định rỗng.',
                ],
                'slug'      => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các giá trị info.key (fg_info_key) cần truy xuất. Mặc định rỗng.',
                ],
                'include'   => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các info.id (fg_info_id) cần bao gồm. Mặc định rỗng.',
                ],
                'exclude'   => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các info.id (fg_info_id) cần loại trừ. Mặc định rỗng.',
                ],
                'type'      => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các phân loại danh mục info.type (fg_info_type) cần lọc. Mặc định rỗng.',
                ],
                'published' => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Lọc theo trạng thái hiển thị info.published ("0" hoặc "1"). Mặc định để trống.',
                ],
                'home'      => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Lọc theo trạng thái trang chủ info.home ("0" hoặc "1"). Mặc định để trống.',
                ],
                'isSale'    => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Lọc theo trạng thái khuyến mãi info.isSale ("0" hoặc "1"). Mặc định để trống.',
                ],
            ],
        ]);

        $argConfig = [
            'type'        => self::WHERE_INPUT_TYPE,
            'description' => 'Lọc danh mục sản phẩm theo metadata kế thừa (fg_info)',
        ];

        if (function_exists('register_graphql_connection_where_arg')) {
            register_graphql_connection_where_arg('RootQuery', 'ProductCategory', self::WHERE_ARG_NAME, $argConfig);
            register_graphql_connection_where_arg('Product', 'ProductCategory', self::WHERE_ARG_NAME, $argConfig);
            register_graphql_connection_where_arg('ProductCategory', 'ProductCategory', self::WHERE_ARG_NAME, $argConfig);
        }

        if (function_exists('register_graphql_fields')) {
            $whereTypes = [
                'RootQueryToProductCategoryConnectionWhereArgs',
                'ProductToProductCategoryConnectionWhereArgs',
                'ProductCategoryToProductCategoryConnectionWhereArgs',
            ];

            foreach ($whereTypes as $whereType) {
                register_graphql_fields($whereType, [
                    self::WHERE_ARG_NAME => $argConfig,
                ]);
            }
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
        $taxonomies = isset($queryArgs['taxonomy']) ? (array) $queryArgs['taxonomy'] : [];
        if (!in_array(self::TAXONOMY, $taxonomies, true)) {
            return $queryArgs;
        }

        $metaWhere = $args['where'][self::WHERE_ARG_NAME] ?? null;
        if (!is_array($metaWhere)) {
            return $queryArgs;
        }
        if ($metaWhere === []) {
            return $queryArgs;
        }

        try {
            $clauses = TermGraphqlHelper::buildStandardTermWhereClauses(
                $metaWhere,
                self::META_KEYS,
                self::WHERE_ARG_NAME
            );

            $clauses = $this->appendCategorySpecificClauses($clauses, $metaWhere);

            return TermGraphqlHelper::mergeMetaQuery($queryArgs, $clauses);
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(sprintf('[Fitgear Custom Plugin] Lỗi lọc where productCategories: %s', $e->getMessage()));
            throw new UserError('Không thể thực thi bộ lọc fitgearLegacyProductCategoryMeta trên productCategories.');
        }
    }

    /**
     * Bổ sung các điều kiện lọc riêng của product_cat (type, published, home, isSale).
     *
     * @param list<array<string, mixed>> $clauses
     * @param array<string, mixed>       $metaWhere
     * @return list<array<string, mixed>>
     * @throws UserError
     */
    private function appendCategorySpecificClauses(array $clauses, array $metaWhere): array
    {
        if (array_key_exists('type', $metaWhere)) {
            $types = InputSanitizer::sanitizeStringList($metaWhere['type'], 'type', self::WHERE_ARG_NAME);
            if ($types !== []) {
                $clauses[] = [
                    'key'     => 'fg_info_type',
                    'value'   => $types,
                    'compare' => 'IN',
                ];
            }
        }

        $binaryFilters = [
            'published' => 'fg_info_published',
            'home'      => 'fg_info_home',
            'isSale'    => 'fg_info_is_sale',
        ];

        foreach ($binaryFilters as $argKey => $metaKey) {
            if (!array_key_exists($argKey, $metaWhere)) {
                continue;
            }
            $normalized = InputSanitizer::sanitizeBinaryRadio(
                $metaWhere[$argKey],
                self::WHERE_ARG_NAME . '.' . $argKey
            );
            if ($normalized !== '') {
                $clauses[] = [
                    'key'     => $metaKey,
                    'value'   => $normalized,
                    'compare' => '=',
                ];
            }
        }

        return $clauses;
    }
}