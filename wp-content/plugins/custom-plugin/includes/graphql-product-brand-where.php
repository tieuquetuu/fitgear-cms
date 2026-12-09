<?php
/**
 * Mở rộng WPGraphQL WhereArgs cho kết nối productBrands
 * để lọc theo các trường ACF thuộc nhóm Fitgear Legacy Product Brand Meta (fg_info).
 */

if (!defined('ABSPATH')) {
    exit;
}

use GraphQL\Error\UserError;

add_action('graphql_register_types', 'fitgear_register_product_brand_meta_where_type');
add_filter('graphql_input_fields', 'fitgear_attach_product_brand_meta_where_arg', 10, 4);
add_filter('graphql_term_object_connection_query_args', 'fitgear_apply_product_brand_meta_where_query', 10, 5);

/**
 * Đăng ký Input Object Type FitgearLegacyProductBrandMetaWhereArgs.
 */
function fitgear_register_product_brand_meta_where_type(): void
{
    if (!function_exists('register_graphql_input_type')) {
        return;
    }

    register_graphql_input_type('FitgearLegacyProductBrandMetaWhereArgs', [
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
}

/**
 * Gắn tham số fitgearLegacyProductBrandMeta vào tất cả ConnectionWhereArgs của ProductBrand
 * (ví dụ: RootQueryToProductBrandConnectionWhereArgs, ProductToProductBrandConnectionWhereArgs).
 *
 * @param array  $fields
 * @param string $type_name
 * @param array  $config
 * @param mixed  $type_registry
 * @return array
 */
function fitgear_attach_product_brand_meta_where_arg(array $fields, string $type_name, array $config, $type_registry): array
{
    $suffix = 'ToProductBrandConnectionWhereArgs';
    if (substr($type_name, -strlen($suffix)) !== $suffix) {
        return $fields;
    }

    $fields['fitgearLegacyProductBrandMeta'] = [
        'type'        => 'FitgearLegacyProductBrandMetaWhereArgs',
        'description' => 'Lọc thương hiệu theo metadata kế thừa (fg_info)',
    ];

    return $fields;
}

/**
 * Làm sạch danh sách chuỗi đầu vào và loại bỏ các phần tử rỗng.
 *
 * @param mixed  $raw_list
 * @param string $field_name
 * @return string[]
 * @throws UserError
 */
function fitgear_sanitize_where_string_list($raw_list, string $field_name): array
{
    if ($raw_list === null || $raw_list === '') {
        return [];
    }

    if (!is_array($raw_list)) {
        throw new UserError(
            sprintf('Tham số "%s" trong fitgearLegacyProductBrandMeta phải là một mảng chuỗi.', $field_name)
        );
    }

    $cleaned = [];
    foreach ($raw_list as $item) {
        if ($item === null) {
            continue;
        }
        if (!is_scalar($item)) {
            throw new UserError(
                sprintf('Phần tử trong mảng "%s" của fitgearLegacyProductBrandMeta không hợp lệ.', $field_name)
            );
        }
        $value = sanitize_text_field((string) $item);
        if ($value !== '') {
            $cleaned[] = $value;
        }
    }

    return array_values(array_unique($cleaned));
}

/**
 * Chuyển đổi bộ lọc where.fitgearLegacyProductBrandMeta thành WP_Term_Query meta_query.
 *
 * @param array $query_args
 * @param mixed $source
 * @param array $args
 * @param mixed $context
 * @param mixed $info
 * @return array
 * @throws UserError
 */
function fitgear_apply_product_brand_meta_where_query(array $query_args, $source, array $args, $context, $info): array
{
    $taxonomies = isset($query_args['taxonomy']) ? (array) $query_args['taxonomy'] : [];
    if (!in_array('product_brand', $taxonomies, true)) {
        return $query_args;
    }

    $meta_where = $args['where']['fitgearLegacyProductBrandMeta'] ?? null;
    if (!is_array($meta_where) || empty($meta_where)) {
        return $query_args;
    }

    try {
        $clauses = [];

        // 1. search: LIKE %...% trên trường fg_info_name
        if (isset($meta_where['search']) && $meta_where['search'] !== null) {
            if (!is_scalar($meta_where['search'])) {
                throw new UserError('Tham số "search" trong fitgearLegacyProductBrandMeta phải là chuỗi.');
            }
            $search_term = sanitize_text_field((string) $meta_where['search']);
            if ($search_term !== '') {
                $clauses[] = [
                    'key'     => 'fg_info_name',
                    'value'   => $search_term,
                    'compare' => 'LIKE',
                ];
            }
        }

        // 2. name: Mảng fg_info_name khớp chính xác
        if (array_key_exists('name', $meta_where)) {
            $names = fitgear_sanitize_where_string_list($meta_where['name'], 'name');
            if (!empty($names)) {
                $clauses[] = [
                    'key'     => 'fg_info_name',
                    'value'   => $names,
                    'compare' => 'IN',
                ];
            }
        }

        // 3. nameLike: LIKE %...% trên trường fg_info_name
        if (isset($meta_where['nameLike']) && $meta_where['nameLike'] !== null) {
            if (!is_scalar($meta_where['nameLike'])) {
                throw new UserError('Tham số "nameLike" trong fitgearLegacyProductBrandMeta phải là chuỗi.');
            }
            $name_like = sanitize_text_field((string) $meta_where['nameLike']);
            if ($name_like !== '') {
                $clauses[] = [
                    'key'     => 'fg_info_name',
                    'value'   => $name_like,
                    'compare' => 'LIKE',
                ];
            }
        }

        // 4. parent: Mảng fg_info_parent
        if (array_key_exists('parent', $meta_where)) {
            $parents = fitgear_sanitize_where_string_list($meta_where['parent'], 'parent');
            if (!empty($parents)) {
                $clauses[] = [
                    'key'     => 'fg_info_parent',
                    'value'   => $parents,
                    'compare' => 'IN',
                ];
            }
        }

        // 5. slug: Mảng fg_info_key
        if (array_key_exists('slug', $meta_where)) {
            $slugs = fitgear_sanitize_where_string_list($meta_where['slug'], 'slug');
            if (!empty($slugs)) {
                $clauses[] = [
                    'key'     => 'fg_info_key',
                    'value'   => $slugs,
                    'compare' => 'IN',
                ];
            }
        }

        // 6. include: Mảng fg_info_id cần bao gồm
        if (array_key_exists('include', $meta_where)) {
            $include_ids = fitgear_sanitize_where_string_list($meta_where['include'], 'include');
            if (!empty($include_ids)) {
                $clauses[] = [
                    'key'     => 'fg_info_id',
                    'value'   => $include_ids,
                    'compare' => 'IN',
                ];
            }
        }

        // 7. exclude: Mảng fg_info_id cần bỏ qua (giữ lại cả term chưa có meta fg_info_id)
        if (array_key_exists('exclude', $meta_where)) {
            $exclude_ids = fitgear_sanitize_where_string_list($meta_where['exclude'], 'exclude');
            if (!empty($exclude_ids)) {
                $clauses[] = [
                    'relation' => 'OR',
                    [
                        'key'     => 'fg_info_id',
                        'value'   => $exclude_ids,
                        'compare' => 'NOT IN',
                    ],
                    [
                        'key'     => 'fg_info_id',
                        'compare' => 'NOT EXISTS',
                    ],
                ];
            }
        }

        if (empty($clauses)) {
            return $query_args;
        }

        $new_meta_query = array_merge(['relation' => 'AND'], $clauses);

        if (!empty($query_args['meta_query']) && is_array($query_args['meta_query'])) {
            $query_args['meta_query'] = [
                'relation' => 'AND',
                $query_args['meta_query'],
                $new_meta_query,
            ];
        } else {
            $query_args['meta_query'] = $new_meta_query;
        }
    } catch (UserError $e) {
        throw $e;
    } catch (\Throwable $e) {
        error_log(sprintf('[Fitgear Custom Plugin] Lỗi lọc where productBrands: %s', $e->getMessage()));
        throw new UserError('Không thể thực thi bộ lọc fitgearLegacyProductBrandMeta trên productBrands.');
    }

    return $query_args;
}