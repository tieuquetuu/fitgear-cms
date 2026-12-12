<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\ProductCategory;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\TermGraphqlHelper;
use GraphQL\Error\UserError;
use WPGraphQL\Registry\TypeRegistry;

final class CategoryMutationExtension
{
    private const string TAXONOMY = 'product_cat';
    private const string THUMBNAIL_META_KEY = 'thumbnail_id';
    private const string SOURCE_URL_META_KEY = '_fitgear_source_url';
    private const string GROUP_INFO_KEY = 'field_6b0b93698ba44';
    private const string GROUP_GOOGLE_KEY = 'field_6b0b95ee283b1';

    /** @var array<string, string> */
    private const array INFO_SUB_KEYS = [
        'name'      => 'field_6b0b93b28ba45',
        'id'        => 'field_6b0b93088ba42',
        'key'       => 'field_6b0b93cb8ba46',
        'type'      => 'field_6b0b93f08ba47',
        'parent'    => 'field_6b0b93fe8ba48',
        'published' => 'field_6b0b94138ba49',
        'is_sale'   => 'field_6b0b96cd283b6',
        'home'      => 'field_6b0b96e2283b7',
        'ordering'  => 'field_6b0b9688283b5',
        'image'     => 'field_6b0b972c6921c',
        'ads'       => 'field_6b0b974e6921d',
        'icon'      => 'field_6b0b976b6921e',
        'icon2'     => 'field_6b0b978c6921f',
    ];

    /** @var array<string, string> */
    private const array GOOGLE_SUB_KEYS = [
        'title'       => 'field_6b0b960e283b2',
        'keywords'    => 'field_6b0b9621283b3',
        'description' => 'field_6b0b9638283b4',
    ];

    /** @var array<string, array<string, string>> */
    private const array FALLBACK_FIELD_MAP = [
        'FitgearLegacyProductCategoryMetaInfo'   => [
            'name'      => 'fg_info_name',
            'id'        => 'fg_info_id',
            'key'       => 'fg_info_key',
            'type'      => 'fg_info_type',
            'parent'    => 'fg_info_parent',
            'published' => 'fg_info_published',
            'isSale'    => 'fg_info_is_sale',
            'home'      => 'fg_info_home',
            'ordering'  => 'fg_info_ordering',
            'image'     => 'fg_info_image',
            'ads'       => 'fg_info_ads',
            'icon'      => 'fg_info_icon',
            'icon2'     => 'fg_info_icon2',
        ],
        'FitgearLegacyProductCategoryMetaGoogle' => [
            'title'       => 'fg_google_title',
            'keywords'    => 'fg_google_keywords',
            'description' => 'fg_google_description',
        ],
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerMutationInputs(...), 99);
        add_filter('graphql_ProductCategory_fields', $this->registerProductCategoryImageField(...), 10, 1);
        add_action('graphql_term_object_mutation_update_additional_data', $this->saveCategoryAdditionalData(...), 10, 6);
        add_filter('graphql_resolve_field', $this->resolveCategoryAcfSubfields(...), 10, 9);
    }

    public function registerMutationInputs(TypeRegistry $typeRegistry): void
    {
        if (!function_exists('register_graphql_input_type') || !function_exists('register_graphql_fields')) {
            return;
        }

        if ($typeRegistry->get_type('ProductCategoryImageInput') === null) {
            register_graphql_input_type('ProductCategoryImageInput', [
                'description' => 'Dữ liệu hình ảnh đại diện cho danh mục sản phẩm (product_cat)',
                'fields'      => [
                    'id'        => [
                        'type'        => 'Int',
                        'description' => 'ID của tệp đính kèm (Media Attachment) có sẵn trong WordPress',
                    ],
                    'src'       => [
                        'type'        => 'String',
                        'description' => 'URL ảnh nguồn để tải về Media Library và gắn làm ảnh danh mục',
                    ],
                    'sourceUrl' => [
                        'type'        => 'String',
                        'description' => 'URL ảnh nguồn (bí danh tương thích với src)',
                    ],
                    'altText'   => [
                        'type'        => 'String',
                        'description' => 'Văn bản thay thế (alt text) cho hình ảnh',
                    ],
                    'title'     => [
                        'type'        => 'String',
                        'description' => 'Tiêu đề của hình ảnh trong Media Library',
                    ],
                ],
            ]);
        }

        register_graphql_input_type('FitgearLegacyProductCategoryMetaInfoInput', [
            'description' => 'Dữ liệu nhóm thông tin danh mục sản phẩm legacy (fg_info)',
            'fields'      => [
                'name'      => ['type' => 'String', 'description' => 'Tên danh mục'],
                'id'        => ['type' => 'String', 'description' => 'ID danh mục từ hệ thống cũ'],
                'key'       => ['type' => 'String', 'description' => 'Key định danh danh mục'],
                'type'      => ['type' => 'String', 'description' => 'Phân loại danh mục (type)'],
                'parent'    => ['type' => 'String', 'description' => 'ID danh mục cha trên hệ thống cũ'],
                'published' => ['type' => 'String', 'description' => 'Trạng thái hiển thị ("0": Ẩn, "1": Hiện)'],
                'isSale'    => ['type' => 'String', 'description' => 'Trạng thái khuyến mãi ("0": Không, "1": Có)'],
                'home'      => ['type' => 'String', 'description' => 'Hiển thị trang chủ ("0": Ẩn, "1": Hiện)'],
                'ordering'  => ['type' => 'String', 'description' => 'Thứ tự sắp xếp danh mục'],
                'image'     => ['type' => 'String', 'description' => 'URL hình ảnh đại diện danh mục'],
                'ads'       => ['type' => 'String', 'description' => 'URL hình banner quảng cáo danh mục'],
                'icon'      => ['type' => 'String', 'description' => 'URL biểu tượng chính (icon)'],
                'icon2'     => ['type' => 'String', 'description' => 'URL biểu tượng phụ (icon2)'],
            ],
        ]);

        register_graphql_input_type('FitgearLegacyProductCategoryMetaGoogleInput', [
            'description' => 'Dữ liệu nhóm SEO danh mục sản phẩm legacy (fg_google)',
            'fields'      => [
                'title'       => ['type' => 'String', 'description' => 'Tiêu đề SEO'],
                'keywords'    => ['type' => 'String', 'description' => 'Từ khóa SEO'],
                'description' => ['type' => 'String', 'description' => 'Mô tả SEO'],
            ],
        ]);

        register_graphql_input_type('FitgearLegacyProductCategoryMetaInput', [
            'description' => 'Input cập nhật ACF Fitgear Legacy Product Category Meta',
            'fields'      => [
                'info'   => ['type' => 'FitgearLegacyProductCategoryMetaInfoInput', 'description' => 'Nhóm thông tin (fg_info)'],
                'google' => ['type' => 'FitgearLegacyProductCategoryMetaGoogleInput', 'description' => 'Nhóm SEO (fg_google)'],
            ],
        ]);

        foreach (['CreateProductCategoryInput', 'UpdateProductCategoryInput'] as $inputType) {
            register_graphql_fields($inputType, [
                'image' => [
                    'type'        => 'ProductCategoryImageInput',
                    'description' => 'Ảnh đại diện danh mục sản phẩm (lưu vào term meta thumbnail_id)',
                ],
                'fitgearLegacyProductCategoryMeta' => [
                    'type'        => 'FitgearLegacyProductCategoryMetaInput',
                    'description' => 'Dữ liệu ACF meta của danh mục sản phẩm',
                ],
            ]);
        }
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function registerProductCategoryImageField(array $fields): array
    {
        if (isset($fields['image'])) {
            return $fields;
        }

        $fields['image'] = [
            'type'        => 'MediaItem',
            'description' => 'Ảnh đại diện danh mục sản phẩm',
            'resolve'     => static function (mixed $term, array $args, mixed $context): mixed {
                $termId = is_object($term) && isset($term->term_id) ? (int) $term->term_id : 0;
                if ($termId <= 0) {
                    return null;
                }

                $thumbnailId = (int) get_term_meta($termId, self::THUMBNAIL_META_KEY, true);
                if ($thumbnailId <= 0) {
                    return null;
                }

                return $context->get_loader('post')->load_deferred($thumbnailId);
            },
        ];

        return $fields;
    }

    /**
     * @param array<string, mixed> $input
     * @throws UserError
     */
    public function saveCategoryAdditionalData(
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

        try {
            if (array_key_exists('image', $input)) {
                if ($input['image'] === null) {
                    delete_term_meta($termId, self::THUMBNAIL_META_KEY);
                } elseif (is_array($input['image'])) {
                    $categoryName = isset($input['name']) && is_scalar($input['name'])
                        ? trim((string) $input['name'])
                        : '';
                    $this->persistCategoryImage($termId, $input['image'], $categoryName);
                }
            }

            if (isset($input['fitgearLegacyProductCategoryMeta']) && is_array($input['fitgearLegacyProductCategoryMeta'])) {
                if (!function_exists('update_field')) {
                    throw new UserError('Plugin Advanced Custom Fields (ACF) chưa được kích hoạt trên hệ thống.');
                }

                $metaInput = $input['fitgearLegacyProductCategoryMeta'];
                $termAcfId = 'term_' . $termId;

                if (isset($metaInput['info']) && is_array($metaInput['info'])) {
                    $this->persistInfoFields($termId, $termAcfId, $metaInput['info']);
                }

                if (isset($metaInput['google']) && is_array($metaInput['google'])) {
                    $this->persistGoogleFields($termId, $termAcfId, $metaInput['google']);
                }
            }
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(
                sprintf('[Fitgear Custom Plugin] Lỗi lưu dữ liệu product_cat (term_id=%d): %s', $termId, $e->getMessage())
            );
            throw new UserError('Không thể lưu dữ liệu danh mục sản phẩm vào hệ thống.');
        }
    }

    public function resolveCategoryAcfSubfields(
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
            $result,
            $source,
            $typeName,
            $fieldKey,
            self::FALLBACK_FIELD_MAP
        );
    }

    /**
     * @param array<string, mixed> $imageInput
     * @throws UserError
     */
    private function persistCategoryImage(int $termId, array $imageInput, string $defaultTitle = ''): void
    {
        $altText = array_key_exists('altText', $imageInput)
            ? InputSanitizer::sanitizeText($imageInput['altText'], 'image.altText')
            : '';

        $title = array_key_exists('title', $imageInput)
            ? InputSanitizer::sanitizeText($imageInput['title'], 'image.title')
            : '';

        if (array_key_exists('id', $imageInput) && $imageInput['id'] !== null) {
            $attachmentId = (int) $imageInput['id'];
            if ($attachmentId <= 0) {
                delete_term_meta($termId, self::THUMBNAIL_META_KEY);
                return;
            }

            if (get_post_type($attachmentId) !== 'attachment') {
                throw new UserError(
                    sprintf('Attachment ID %d không tồn tại hoặc không phải tệp đính kèm hợp lệ.', $attachmentId)
                );
            }

            $this->applyAttachmentMetadata($attachmentId, $title, $altText);
            update_term_meta($termId, self::THUMBNAIL_META_KEY, $attachmentId);
            return;
        }

        $rawUrl = null;
        $fieldPath = 'image.src';

        if (array_key_exists('src', $imageInput)) {
            $rawUrl = $imageInput['src'];
            $fieldPath = 'image.src';
        } elseif (array_key_exists('sourceUrl', $imageInput)) {
            $rawUrl = $imageInput['sourceUrl'];
            $fieldPath = 'image.sourceUrl';
        }

        if ($rawUrl === null) {
            return;
        }

        $cleanUrl = InputSanitizer::sanitizeUrl($rawUrl, $fieldPath);
        if ($cleanUrl === '') {
            delete_term_meta($termId, self::THUMBNAIL_META_KEY);
            return;
        }

        $effectiveTitle = $title !== '' ? $title : $defaultTitle;
        $attachmentId = $this->resolveOrSideloadAttachment($cleanUrl, $effectiveTitle);
        $this->applyAttachmentMetadata($attachmentId, '', $altText);
        update_term_meta($termId, self::THUMBNAIL_META_KEY, $attachmentId);
    }

    /**
     * @throws UserError
     */
    private function resolveOrSideloadAttachment(string $imageUrl, string $title = ''): int
    {
        $existingLocalId = attachment_url_to_postid($imageUrl);
        if ($existingLocalId > 0) {
            $this->applyAttachmentMetadata($existingLocalId, $title, '');
            return $existingLocalId;
        }

        $cachedIds = get_posts([
            'post_type'              => 'attachment',
            'post_status'            => 'inherit',
            'meta_key'               => self::SOURCE_URL_META_KEY,
            'meta_value'             => $imageUrl,
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ]);

        if (!empty($cachedIds)) {
            $cachedId = (int) $cachedIds[0];
            $this->applyAttachmentMetadata($cachedId, $title, '');
            return $cachedId;
        }

        if (!function_exists('media_sideload_image')) {
            $wpRoot = \defined('ABSPATH')
                ? rtrim((string) \constant('ABSPATH'), '/\\') . '/'
                : dirname(__DIR__, 6) . '/';

            require_once $wpRoot . 'wp-admin/includes/media.php';
            require_once $wpRoot . 'wp-admin/includes/file.php';
            require_once $wpRoot . 'wp-admin/includes/image.php';
        }

        $sideloaded = media_sideload_image($imageUrl, 0, $title !== '' ? $title : null, 'id');
        if (is_wp_error($sideloaded)) {
            throw new UserError(
                sprintf('Không thể tải ảnh danh mục từ URL "%s": %s', $imageUrl, $sideloaded->get_error_message())
            );
        }

        $attachmentId = (int) $sideloaded;
        if ($attachmentId <= 0) {
            throw new UserError(
                sprintf('Tải ảnh danh mục từ URL "%s" không trả về Attachment ID hợp lệ.', $imageUrl)
            );
        }

        update_post_meta($attachmentId, self::SOURCE_URL_META_KEY, $imageUrl);

        return $attachmentId;
    }

    private function applyAttachmentMetadata(int $attachmentId, string $title, string $altText): void
    {
        if ($title !== '') {
            wp_update_post([
                'ID'         => $attachmentId,
                'post_title' => $title,
            ]);
        }

        if ($altText !== '') {
            update_post_meta($attachmentId, '_wp_attachment_image_alt', $altText);
        }
    }

    /**
     * @param array<string, mixed> $infoInput
     * @throws UserError
     */
    private function persistInfoFields(int $termId, string $termAcfId, array $infoInput): void
    {
        $toSave = [];

        $textFields = [
            'name'     => 'name',
            'id'       => 'id',
            'key'      => 'key',
            'type'     => 'type',
            'parent'   => 'parent',
            'ordering' => 'ordering',
        ];

        foreach ($textFields as $gqlKey => $acfName) {
            if (array_key_exists($gqlKey, $infoInput)) {
                $toSave[$acfName] = InputSanitizer::sanitizeText(
                    $infoInput[$gqlKey],
                    'fitgearLegacyProductCategoryMeta.info.' . $gqlKey
                );
            }
        }

        $radioFields = [
            'published' => 'published',
            'isSale'    => 'is_sale',
            'home'      => 'home',
        ];

        foreach ($radioFields as $gqlKey => $acfName) {
            if (array_key_exists($gqlKey, $infoInput)) {
                $toSave[$acfName] = InputSanitizer::sanitizeBinaryRadio(
                    $infoInput[$gqlKey],
                    'fitgearLegacyProductCategoryMeta.info.' . $gqlKey
                );
            }
        }

        $urlFields = [
            'image' => 'image',
            'ads'   => 'ads',
            'icon'  => 'icon',
            'icon2' => 'icon2',
        ];

        foreach ($urlFields as $gqlKey => $acfName) {
            if (array_key_exists($gqlKey, $infoInput)) {
                $toSave[$acfName] = InputSanitizer::sanitizeUrl(
                    $infoInput[$gqlKey],
                    'fitgearLegacyProductCategoryMeta.info.' . $gqlKey
                );
            }
        }

        update_term_meta($termId, 'fg_info', '');
        update_term_meta($termId, '_fg_info', self::GROUP_INFO_KEY);

        foreach ($toSave as $acfName => $cleanValue) {
            $subKey = self::INFO_SUB_KEYS[$acfName];
            update_field($subKey, $cleanValue, $termAcfId);
            update_term_meta($termId, 'fg_info_' . $acfName, $cleanValue);
            update_term_meta($termId, '_fg_info_' . $acfName, $subKey);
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
                'fitgearLegacyProductCategoryMeta.google.title'
            );
        }

        if (array_key_exists('keywords', $googleInput)) {
            $toSave['keywords'] = InputSanitizer::sanitizeTextarea(
                $googleInput['keywords'],
                'fitgearLegacyProductCategoryMeta.google.keywords'
            );
        }

        if (array_key_exists('description', $googleInput)) {
            $toSave['description'] = InputSanitizer::sanitizeTextarea(
                $googleInput['description'],
                'fitgearLegacyProductCategoryMeta.google.description'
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