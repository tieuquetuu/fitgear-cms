<?php
/**
 * Mở rộng WPGraphQL Mutations (createProductBrand, updateProductBrand)
 * và Resolver cho ACF Group: Fitgear Legacy Product Brand Meta (group_6b0b8a2609179).
 */

if (!defined('ABSPATH')) {
    exit;
}

use GraphQL\Error\UserError;

add_action('graphql_register_types', 'fitgear_register_product_brand_acf_mutation_inputs');
add_action('graphql_term_object_mutation_update_additional_data', 'fitgear_save_product_brand_acf_meta', 10, 6);
add_filter('graphql_resolve_field', 'fitgear_resolve_product_brand_acf_subfields', 10, 9);

/**
 * Đăng ký các Input Object Types cho fitgearLegacyProductBrandMeta
 * và gắn vào CreateProductBrandInput, UpdateProductBrandInput.
 */
function fitgear_register_product_brand_acf_mutation_inputs(): void
{
    if (!function_exists('register_graphql_input_type') || !function_exists('register_graphql_fields')) {
        return;
    }

    register_graphql_input_type('FitgearLegacyProductBrandMetaInfoInput', [
        'description' => 'Dữ liệu nhóm thông tin thương hiệu legacy (fg_info)',
        'fields'      => [
            'name'      => ['type' => 'String', 'description' => 'Tên thương hiệu'],
            'id'        => ['type' => 'String', 'description' => 'ID thương hiệu từ hệ thống cũ'],
            'key'       => ['type' => 'String', 'description' => 'Key định danh thương hiệu'],
            'published' => ['type' => 'String', 'description' => 'Trạng thái hiển thị ("0": Ẩn, "1": Hiện)'],
            'isSale'    => ['type' => 'String', 'description' => 'Trạng thái khuyến mãi ("0": Không, "1": Có)'],
            'image'     => ['type' => 'String', 'description' => 'URL hình ảnh đại diện thương hiệu'],
            'link'      => ['type' => 'String', 'description' => 'URL liên kết thương hiệu'],
            'parent'    => ['type' => 'String', 'description' => 'ID thương hiệu cha'],
        ],
    ]);

    register_graphql_input_type('FitgearLegacyProductBrandMetaGoogleInput', [
        'description' => 'Dữ liệu nhóm SEO thương hiệu legacy (fg_google)',
        'fields'      => [
            'title'       => ['type' => 'String', 'description' => 'Tiêu đề SEO'],
            'keywords'    => ['type' => 'String', 'description' => 'Từ khóa SEO'],
            'description' => ['type' => 'String', 'description' => 'Mô tả SEO'],
        ],
    ]);

    register_graphql_input_type('FitgearLegacyProductBrandMetaInput', [
        'description' => 'Input cập nhật ACF Fitgear Legacy Product Brand Meta',
        'fields'      => [
            'info'   => ['type' => 'FitgearLegacyProductBrandMetaInfoInput', 'description' => 'Nhóm thông tin (fg_info)'],
            'google' => ['type' => 'FitgearLegacyProductBrandMetaGoogleInput', 'description' => 'Nhóm SEO (fg_google)'],
        ],
    ]);

    foreach (['CreateProductBrandInput', 'UpdateProductBrandInput'] as $input_type) {
        register_graphql_fields($input_type, [
            'fitgearLegacyProductBrandMeta' => [
                'type'        => 'FitgearLegacyProductBrandMetaInput',
                'description' => 'Dữ liệu ACF meta của thương hiệu sản phẩm',
            ],
        ]);
    }
}

/**
 * Chuẩn hóa và kiểm tra giá trị trường Radio nhị phân ("0" hoặc "1").
 *
 * @param mixed  $value
 * @param string $field_label
 * @return string
 * @throws UserError
 */
function fitgear_sanitize_binary_radio_value($value, string $field_label): string
{
    if ($value === null || $value === '') {
        return '';
    }

    if (is_bool($value)) {
        return $value ? '1' : '0';
    }

    if (is_int($value)) {
        $value = (string) $value;
    }

    if (is_string($value)) {
        $normalized = trim($value);
        if ($normalized === '0' || $normalized === '1') {
            return $normalized;
        }
    }

    throw new UserError(
        sprintf('Giá trị trường "%s" không hợp lệ. Chỉ chấp nhận "0" hoặc "1".', $field_label)
    );
}

/**
 * Làm sạch và kiểm tra URL.
 *
 * @param mixed  $value
 * @param string $field_label
 * @return string
 * @throws UserError
 */
function fitgear_sanitize_acf_url_value($value, string $field_label): string
{
    if ($value === null) {
        return '';
    }

    $trimmed = trim((string) $value);
    if ($trimmed === '') {
        return '';
    }

    $sanitized = esc_url_raw($trimmed);
    if ($sanitized === '' || filter_var($sanitized, FILTER_VALIDATE_URL) === false) {
        throw new UserError(sprintf('Giá trị URL của trường "%s" không hợp lệ.', $field_label));
    }

    return $sanitized;
}

/**
 * Lưu dữ liệu fitgearLegacyProductBrandMeta vào ACF khi chạy createProductBrand hoặc updateProductBrand.
 *
 * @param int          $term_id
 * @param array        $input
 * @param \WP_Taxonomy $taxonomy
 * @param string       $mutation_name
 * @param mixed        $context
 * @param mixed        $info
 * @throws UserError
 */
function fitgear_save_product_brand_acf_meta(int $term_id, array $input, $taxonomy, string $mutation_name, $context, $info): void
{
    $taxonomy_name = is_object($taxonomy) ? ($taxonomy->name ?? '') : (string) $taxonomy;
    if ($taxonomy_name !== 'product_brand') {
        return;
    }

    if (!isset($input['fitgearLegacyProductBrandMeta']) || !is_array($input['fitgearLegacyProductBrandMeta'])) {
        return;
    }

    if (!function_exists('update_field')) {
        throw new UserError('Plugin Advanced Custom Fields (ACF) chưa được kích hoạt trên hệ thống.');
    }

    $meta_input  = $input['fitgearLegacyProductBrandMeta'];
    $term_acf_id = 'term_' . $term_id;

    // Bảng ánh xạ chính xác Field Key từ acf-fields.json (group_6b0b8a2609179)
    $info_sub_keys = [
        'name'      => 'field_6b0b8aa191481',
        'id'        => 'field_6b0b8a2491480',
        'key'       => 'field_6b0b8ab891482',
        'published' => 'field_6b0b8dc14cd15',
        'is_sale'   => 'field_6b0b8cf091490',
        'image'     => 'field_6b0b8bb79148a',
        'link'      => 'field_6b0b8cde9148f',
        'parent'    => 'field_6b0b928c866c0',
    ];

    $google_sub_keys = [
        'title'       => 'field_6b0b8b4291487',
        'keywords'    => 'field_6b0b8b5791488',
        'description' => 'field_6b0b8b7491489',
    ];

    try {
        if (isset($meta_input['info']) && is_array($meta_input['info'])) {
            $info_input = $meta_input['info'];
            $to_save    = [];

            foreach (['name' => 'name', 'id' => 'id', 'key' => 'key', 'parent' => 'parent'] as $gql_key => $acf_name) {
                if (array_key_exists($gql_key, $info_input)) {
                    $to_save[$acf_name] = $info_input[$gql_key] !== null
                        ? sanitize_text_field((string) $info_input[$gql_key])
                        : '';
                }
            }

            if (array_key_exists('published', $info_input)) {
                $to_save['published'] = fitgear_sanitize_binary_radio_value(
                    $info_input['published'],
                    'fitgearLegacyProductBrandMeta.info.published'
                );
            }

            if (array_key_exists('isSale', $info_input)) {
                $to_save['is_sale'] = fitgear_sanitize_binary_radio_value(
                    $info_input['isSale'],
                    'fitgearLegacyProductBrandMeta.info.isSale'
                );
            }

            if (array_key_exists('image', $info_input)) {
                $to_save['image'] = fitgear_sanitize_acf_url_value(
                    $info_input['image'],
                    'fitgearLegacyProductBrandMeta.info.image'
                );
            }

            if (array_key_exists('link', $info_input)) {
                $to_save['link'] = fitgear_sanitize_acf_url_value(
                    $info_input['link'],
                    'fitgearLegacyProductBrandMeta.info.link'
                );
            }

            // Đảm bảo group cha fg_info có reference key trong wp_termmeta
            update_term_meta($term_id, 'fg_info', '');
            update_term_meta($term_id, '_fg_info', 'field_6b0b8adf91484');

            // Lưu trực tiếp từng sub-field theo sub-field key để tránh bỏ sót khi partial update
            foreach ($to_save as $acf_name => $clean_value) {
                $sub_key = $info_sub_keys[$acf_name];
                update_field($sub_key, $clean_value, $term_acf_id);
                update_term_meta($term_id, 'fg_info_' . $acf_name, $clean_value);
                update_term_meta($term_id, '_fg_info_' . $acf_name, $sub_key);
            }
        }

        if (isset($meta_input['google']) && is_array($meta_input['google'])) {
            $google_input = $meta_input['google'];
            $to_save      = [];

            if (array_key_exists('title', $google_input)) {
                $to_save['title'] = $google_input['title'] !== null
                    ? sanitize_text_field((string) $google_input['title'])
                    : '';
            }

            if (array_key_exists('keywords', $google_input)) {
                $to_save['keywords'] = $google_input['keywords'] !== null
                    ? sanitize_textarea_field((string) $google_input['keywords'])
                    : '';
            }

            if (array_key_exists('description', $google_input)) {
                $to_save['description'] = $google_input['description'] !== null
                    ? sanitize_textarea_field((string) $google_input['description'])
                    : '';
            }

            update_term_meta($term_id, 'fg_google', '');
            update_term_meta($term_id, '_fg_google', 'field_6b0b8b2b91486');

            foreach ($to_save as $acf_name => $clean_value) {
                $sub_key = $google_sub_keys[$acf_name];
                update_field($sub_key, $clean_value, $term_acf_id);
                update_term_meta($term_id, 'fg_google_' . $acf_name, $clean_value);
                update_term_meta($term_id, '_fg_google_' . $acf_name, $sub_key);
            }
        }
    } catch (UserError $e) {
        throw $e;
    } catch (\Throwable $e) {
        error_log(sprintf('[Fitgear Custom Plugin] Lỗi lưu ACF product_brand (term_id=%d): %s', $term_id, $e->getMessage()));
        throw new UserError('Không thể lưu dữ liệu fitgearLegacyProductBrandMeta vào hệ thống.');
    }
}

/**
 * Fallback resolver cho các trường con của FitgearLegacyProductBrandMetaInfo và FitgearLegacyProductBrandMetaGoogle
 * khi wp-graphql-acf trả về null trên ProductBrand.
 *
 * @param mixed  $result
 * @param mixed  $source
 * @param array  $args
 * @param mixed  $context
 * @param mixed  $info
 * @param string $type_name
 * @param string $field_key
 * @param mixed  $field
 * @param mixed  $field_resolver
 * @return mixed
 */
function fitgear_resolve_product_brand_acf_subfields($result, $source, $args, $context, $info, string $type_name, string $field_key, $field, $field_resolver)
{
    if ($result !== null) {
        return $result;
    }

    if ($type_name !== 'FitgearLegacyProductBrandMetaInfo' && $type_name !== 'FitgearLegacyProductBrandMetaGoogle') {
        return $result;
    }

    $term_id = 0;
    if ($source instanceof \WPGraphQL\Model\Term) {
        $term_id = (int) $source->term_id;
    } elseif (is_array($source)) {
        if (isset($source['node']) && $source['node'] instanceof \WPGraphQL\Model\Term) {
            $term_id = (int) $source['node']->term_id;
        } elseif (isset($source['term_id'])) {
            $term_id = (int) $source['term_id'];
        }
    }

    if ($term_id <= 0) {
        return $result;
    }

    if ($type_name === 'FitgearLegacyProductBrandMetaInfo') {
        $map = [
            'name'      => 'fg_info_name',
            'id'        => 'fg_info_id',
            'key'       => 'fg_info_key',
            'published' => 'fg_info_published',
            'isSale'    => 'fg_info_is_sale',
            'image'     => 'fg_info_image',
            'link'      => 'fg_info_link',
            'parent'    => 'fg_info_parent',
        ];
    } else {
        $map = [
            'title'       => 'fg_google_title',
            'keywords'    => 'fg_google_keywords',
            'description' => 'fg_google_description',
        ];
    }

    if (!isset($map[$field_key])) {
        return $result;
    }

    $meta_key = $map[$field_key];
    if (!metadata_exists('term', $term_id, $meta_key)) {
        return null;
    }

    $raw = get_term_meta($term_id, $meta_key, true);
    if (is_array($raw)) {
        return $raw['value'] ?? null;
    }

    return (string) $raw;
}