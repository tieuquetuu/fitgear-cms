<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\ProductBrand;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\TermGraphqlHelper;
use GraphQL\Error\UserError;

final class BrandMutationExtension
{
    private const string TAXONOMY = 'product_brand';
    private const string GROUP_INFO_KEY = 'field_6b0b8adf91484';
    private const string GROUP_GOOGLE_KEY = 'field_6b0b8b2b91486';

    /** @var array<string, string> */
    private const array INFO_SUB_KEYS = [
        'name'      => 'field_6b0b8aa191481',
        'id'        => 'field_6b0b8a2491480',
        'key'       => 'field_6b0b8ab891482',
        'published' => 'field_6b0b8dc14cd15',
        'is_sale'   => 'field_6b0b8cf091490',
        'image'     => 'field_6b0b8bb79148a',
        'link'      => 'field_6b0b8cde9148f',
        'parent'    => 'field_6b0b928c866c0',
    ];

    /** @var array<string, string> */
    private const array GOOGLE_SUB_KEYS = [
        'title'       => 'field_6b0b8b4291487',
        'keywords'    => 'field_6b0b8b5791488',
        'description' => 'field_6b0b8b7491489',
    ];

    /** @var array<string, array<string, string>> */
    private const array FALLBACK_FIELD_MAP = [
        'FitgearLegacyProductBrandMetaInfo'   => [
            'name'      => 'fg_info_name',
            'id'        => 'fg_info_id',
            'key'       => 'fg_info_key',
            'published' => 'fg_info_published',
            'isSale'    => 'fg_info_is_sale',
            'image'     => 'fg_info_image',
            'link'      => 'fg_info_link',
            'parent'    => 'fg_info_parent',
        ],
        'FitgearLegacyProductBrandMetaGoogle' => [
            'title'       => 'fg_google_title',
            'keywords'    => 'fg_google_keywords',
            'description' => 'fg_google_description',
        ],
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerMutationInputs(...));
        add_action('graphql_term_object_mutation_update_additional_data', $this->saveBrandAcfMeta(...), 10, 6);
        add_filter('graphql_resolve_field', $this->resolveBrandAcfSubfields(...), 10, 9);
    }

    public function registerMutationInputs(): void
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

        foreach (['CreateProductBrandInput', 'UpdateProductBrandInput'] as $inputType) {
            register_graphql_fields($inputType, [
                'fitgearLegacyProductBrandMeta' => [
                    'type'        => 'FitgearLegacyProductBrandMetaInput',
                    'description' => 'Dữ liệu ACF meta của thương hiệu sản phẩm',
                ],
            ]);
        }
    }

    /**
     * @param array<string, mixed> $input
     * @throws UserError
     */
    public function saveBrandAcfMeta(
        int $termId,
        array $input,
        mixed $taxonomy,
        string $mutationName,
        mixed $context,
        mixed $info
    ): void {
        $taxonomyName = is_object($taxonomy) ? ($taxonomy->name ?? '') : (string) $taxonomy;
        if ($taxonomyName !== self::TAXONOMY) {
            return;
        }

        if (!isset($input['fitgearLegacyProductBrandMeta']) || !is_array($input['fitgearLegacyProductBrandMeta'])) {
            return;
        }

        if (!function_exists('update_field')) {
            throw new UserError('Plugin Advanced Custom Fields (ACF) chưa được kích hoạt trên hệ thống.');
        }

        $metaInput =$input['fitgearLegacyProductBrandMeta'];
        $termAcfId = 'term_' .$termId;

        try {
            if (isset($metaInput['info']) && is_array($metaInput['info'])) {
                $this->persistInfoFields($termId, $termAcfId,$metaInput['info']);
            }

            if (isset($metaInput['google']) && is_array($metaInput['google'])) {
                $this->persistGoogleFields($termId, $termAcfId,$metaInput['google']);
            }
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(
                sprintf('[Fitgear Custom Plugin] Lỗi lưu ACF product_brand (term_id=%d): %s', $termId,$e->getMessage())
            );
            throw new UserError('Không thể lưu dữ liệu fitgearLegacyProductBrandMeta vào hệ thống.');
        }
    }

    public function resolveBrandAcfSubfields(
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
        return TermGraphqlHelper::resolveMetaSubfield(
            $result,$source,
            $typeName,$fieldKey,
            self::FALLBACK_FIELD_MAP
        );
    }

    /**
     * @param array<string, mixed> $infoInput
     * @throws UserError
     */
    private function persistInfoFields(int $termId, string $termAcfId, array$infoInput): void
    {
        $toSave = [];

        foreach (['name' => 'name', 'id' => 'id', 'key' => 'key', 'parent' => 'parent'] as $gqlKey =>$acfName) {
            if (array_key_exists($gqlKey,$infoInput)) {
                $toSave[$acfName] = InputSanitizer::sanitizeText(
                    $infoInput[$gqlKey],
                    'fitgearLegacyProductBrandMeta.info.' . $gqlKey
                );
            }
        }

        if (array_key_exists('published', $infoInput)) {
            $toSave['published'] = InputSanitizer::sanitizeBinaryRadio($infoInput['published'],
                'fitgearLegacyProductBrandMeta.info.published'
            );
        }

        if (array_key_exists('isSale', $infoInput)) {
            $toSave['is_sale'] = InputSanitizer::sanitizeBinaryRadio($infoInput['isSale'],
                'fitgearLegacyProductBrandMeta.info.isSale'
            );
        }

        if (array_key_exists('image', $infoInput)) {
            $toSave['image'] = InputSanitizer::sanitizeUrl($infoInput['image'],
                'fitgearLegacyProductBrandMeta.info.image'
            );
        }

        if (array_key_exists('link', $infoInput)) {
            $toSave['link'] = InputSanitizer::sanitizeUrl($infoInput['link'],
                'fitgearLegacyProductBrandMeta.info.link'
            );
        }

        update_term_meta($termId, 'fg_info', '');
        update_term_meta($termId, '_fg_info', self::GROUP_INFO_KEY);

        foreach ($toSave as $acfName =>$cleanValue) {
            $subKey = self::INFO_SUB_KEYS[$acfName];
            update_field($subKey, $cleanValue,$termAcfId);
            update_term_meta($termId, 'fg_info_' . $acfName,$cleanValue);
            update_term_meta($termId, '_fg_info_' . $acfName,$subKey);
        }
    }

    /**
     * @param array<string, mixed> $googleInput
     * @throws UserError
     */
    private function persistGoogleFields(int $termId, string $termAcfId, array $googleInput): void
    {
        $toSave = [];

        if (array_key_exists('title', $googleInput)) {
            $toSave['title'] = InputSanitizer::sanitizeText(
                $googleInput['title'],
                'fitgearLegacyProductBrandMeta.google.title'
            );
        }

        if (array_key_exists('keywords', $googleInput)) {
            $toSave['keywords'] = InputSanitizer::sanitizeTextarea(
                $googleInput['keywords'],
                'fitgearLegacyProductBrandMeta.google.keywords'
            );
        }

        if (array_key_exists('description', $googleInput)) {
            $toSave['description'] = InputSanitizer::sanitizeTextarea(
                $googleInput['description'],
                'fitgearLegacyProductBrandMeta.google.description'
            );
        }

        update_term_meta($termId, 'fg_google', '');
        update_term_meta($termId, '_fg_google', self::GROUP_GOOGLE_KEY);

        foreach ($toSave as $acfName => $cleanValue) {
            $subKey = self::GOOGLE_SUB_KEYS[$acfName];
            update_field($subKey, $cleanValue, $termAcfId);
            update_term_meta($termId, 'fg_google_' . $acfName, $cleanValue);
            update_term_meta($termId, '_fg_google_' . $acfName, $subKey);
        }
    }
}