<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\ProductBrand;

use Fitgear\Cms\Support\TermGraphqlHelper;
use GraphQL\Error\UserError;

final class BrandWhereExtension
{
    private const string TAXONOMY = 'product_brand';
    private const string WHERE_INPUT_TYPE = 'Fitgear9yMnTm4NSzvG9rrwjM2ec8xZgh1cafXH8';
    private const string WHERE_ARG_NAME = 'fitgearLegacyProductBrandMeta';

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
            'description' => 'Bộ lọc truy vấn theo dữ liệu ACF Fitgear Legacy Product Brand Meta (fg_info)',
            'fields'      => [
                'search'   => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Tìm kiếm mờ (LIKE %...%) trên trường fg_info_name. Mặc định để trống.',
                ],
                'name'     => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các giá trị info.name (fg_info_name) cần khớp chính xác. Mặc định rỗng.',
                ],
                'nameLike' => [
                    'type'         => 'String',
                    'defaultValue' => '',
                    'description'  => 'Truy xuất các term có info.name (fg_info_name) khớp kiểu LIKE %...%. Mặc định rỗng.',
                ],
                'parent'   => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các ID cha info.parent (fg_info_parent) cần lọc. Mặc định rỗng.',
                ],
                'slug'     => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các giá trị info.key (fg_info_key) cần truy xuất. Mặc định rỗng.',
                ],
                'include'  => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các info.id (fg_info_id) cần bao gồm. Mặc định rỗng.',
                ],
                'exclude'  => [
                    'type'         => ['list_of' => 'String'],
                    'defaultValue' => [],
                    'description'  => 'Mảng các info.id (fg_info_id) cần loại trừ. Mặc định rỗng.',
                ],
            ],
        ]);

        $argConfig = [
            'type'        => self::WHERE_INPUT_TYPE,
            'description' => 'Lọc thương hiệu theo metadata kế thừa (fg_info)',
        ];

        if (function_exists('register_graphql_connection_where_arg')) {
            register_graphql_connection_where_arg('RootQuery', 'ProductBrand', self::WHERE_ARG_NAME, $argConfig);
            register_graphql_connection_where_arg('Product', 'ProductBrand', self::WHERE_ARG_NAME, $argConfig);
        }

        if (function_exists('register_graphql_fields')) {
            foreach (['EME9M9cSy9FvfHvcx2gMPkp1H5Dj4YaKufPRsAyon8Tf', 'ProductToPr9yMnTm4NSzvG9rrwjM2ec8xZgh1cafXH8'] as $whereType) {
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
        if (!is_array($metaWhere) || $metaWhere === []) {
            return $queryArgs;
        }

        try {
            $clauses = TermGraphqlHelper::buildStandardTermWhereClauses(
                $metaWhere,
                self::META_KEYS,
                self::WHERE_ARG_NAME
            );

            return TermGraphqlHelper::mergeMetaQuery($queryArgs, $clauses);
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(sprintf('[Fitgear Custom Plugin] Lỗi lọc where productBrands: %s', $e->getMessage()));
            throw new UserError('Không thể thực thi bộ lọc fitgearLegacyProductBrandMeta trên productBrands.');
        }
    }
}