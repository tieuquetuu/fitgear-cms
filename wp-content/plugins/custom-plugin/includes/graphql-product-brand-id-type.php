<?php
/**
 * Mở rộng enum ProductBrandIdType với giá trị LEGACY_BRAND_ID
 * và bọc resolver của RootQuery.productBrand để tra cứu theo meta fg_info_id.
 */

if (!defined('ABSPATH')) {
    exit;
}

use GraphQL\Error\UserError;

add_filter('graphql_ProductBrandIdType_values', 'fitgear_register_legacy_brand_id_type_enum_value', 10, 1);
add_filter('graphql_RootQuery_fields', 'fitgear_wrap_product_brand_root_query_resolver', 99, 1);

/**
 * Thêm LEGACY_BRAND_ID vào danh sách giá trị của enum ProductBrandIdType.
 *
 * @param array $values
 * @return array
 */
function fitgear_register_legacy_brand_id_type_enum_value(array $values): array
{
    $values['LEGACY_BRAND_ID'] = [
        'value'       => 'legacy_brand_id',
        'description' => 'Tra cứu thương hiệu theo ID hệ thống cũ (fitgearLegacyProductBrandMeta.info.id / fg_info_id)',
    ];

    return $values;
}

/**
 * Bọc trực tiếp closure resolve của RootQuery.productBrand để xử lý idType = LEGACY_BRAND_ID
 * trước khi resolver mặc định (Relay::fromGlobalId) của WPGraphQL chạy.
 *
 * @param array $fields
 * @return array
 */
function fitgear_wrap_product_brand_root_query_resolver(array $fields): array
{
    foreach (['productBrand', 'productbrand'] as $field_name) {
        if (!isset($fields[$field_name]['resolve']) || !is_callable($fields[$field_name]['resolve'])) {
            continue;
        }

        $original_resolver = $fields[$field_name]['resolve'];

        $fields[$field_name]['resolve'] = static function ($source, array $args, $context, $info) use ($original_resolver) {
            $raw_id_type = isset($args['idType']) ? strtolower(trim((string) $args['idType'])) : '';

            if ($raw_id_type !== 'legacy_brand_id') {
                return $original_resolver($source, $args, $context, $info);
            }

            return fitgear_execute_legacy_brand_id_lookup($args, $context);
        };
    }

    return $fields;
}

/**
 * Thực thi truy vấn tìm term product_brand theo meta fg_info_id.
 *
 * @param array $args
 * @param mixed $context
 * @return mixed
 * @throws UserError
 */
function fitgear_execute_legacy_brand_id_lookup(array $args, $context)
{
    if (!isset($args['id']) || !is_scalar($args['id'])) {
        throw new UserError('Tham số "id" bắt buộc phải là chuỗi hoặc số hợp lệ khi dùng idType: LEGACY_BRAND_ID.');
    }

    $legacy_id = sanitize_text_field(trim((string) $args['id']));
    if ($legacy_id === '') {
        return null;
    }

    try {
        $term_ids = get_terms([
            'taxonomy'               => 'product_brand',
            'hide_empty'             => false,
            'fields'                 => 'ids',
            'orderby'                => 'term_id',
            'order'                  => 'ASC',
            'update_term_meta_cache' => false,
            'meta_query'             => [
                [
                    'key'     => 'fg_info_id',
                    'value'   => $legacy_id,
                    'compare' => '=',
                ],
            ],
        ]);

        if (is_wp_error($term_ids)) {
            error_log(
                sprintf(
                    '[Fitgear Custom Plugin] Lỗi get_terms khi tra cứu LEGACY_BRAND_ID="%s": %s',
                    $legacy_id,
                    $term_ids->get_error_message()
                )
            );
            throw new UserError('Không thể truy vấn thương hiệu theo LEGACY_BRAND_ID.');
        }

        if (function_exists('graphql_debug')) {
            graphql_debug([
                'resolver'        => 'fitgear_execute_legacy_brand_id_lookup',
                'legacy_id'       => $legacy_id,
                'matched_term_id' => !empty($term_ids) ? (int) $term_ids[0] : null,
            ]);
        }

        if (empty($term_ids) || !is_array($term_ids)) {
            return null;
        }

        if (count($term_ids) > 1) {
            error_log(
                sprintf(
                    '[Fitgear Custom Plugin] Cảnh báo trùng lặp fg_info_id="%s" trên các term_id: %s. Ưu tiên term_id đầu tiên.',
                    $legacy_id,
                    implode(', ', array_map('intval', $term_ids))
                )
            );
        }

        $matched_term_id = (int) $term_ids[0];
        if ($matched_term_id <= 0) {
            return null;
        }

        return $context->get_loader('term')->load_deferred($matched_term_id);
    } catch (UserError $e) {
        throw $e;
    } catch (\Throwable $e) {
        error_log(
            sprintf(
                '[Fitgear Custom Plugin] Ngoại lệ khi phân giải LEGACY_BRAND_ID="%s": %s',
                $legacy_id,
                $e->getMessage()
            )
        );
        throw new UserError('Đã xảy ra lỗi hệ thống khi tìm kiếm thương hiệu theo LEGACY_BRAND_ID.');
    }
}