<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Category;

use Fitgear\Cms\Support\InputSanitizer;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use Throwable;
use WP_Term;
use WPGraphQL\AppContext;

final class NewCategoryMutationExtension
{
    private const string GRAPHQL_FIELD_NAME = 'fitgearLegacyNewCategoryMeta';
    private const string ROOT_INPUT_TYPE = 'FitgearLegacyNewCategoryMetaInput';
    private const string INFO_INPUT_TYPE = 'FitgearLegacyNewCategoryMetaInfoInput';
    private const string GOOGLE_INPUT_TYPE = 'FitgearLegacyNewCategoryMetaGoogleInput';

    private const string TAXONOMY = 'category';
    private const string GROUP_INFO_FIELD_KEY = 'field_6b1b20c0a0003';
    private const string GROUP_GOOGLE_FIELD_KEY = 'field_6b1b20c0a0022';

    private const array TARGET_INPUT_TYPES = [
        'CreateCategoryInput',
        'UpdateCategoryInput',
    ];

    private const array TARGET_MUTATION_NAMES = [
        'createCategory',
        'updateCategory',
    ];

    /**
     * @var array<string, array{acf_key: string, sub_name: string, meta_key: string, type: string}>
     */
    private const array INFO_FIELD_MAP = [
        'name' => ['acf_key' => 'field_6b1b20c0a0004', 'sub_name' => 'name', 'meta_key' => 'fg_info_name', 'type' => 'text'],
        'id' => ['acf_key' => 'field_6b1b20c0a0005', 'sub_name' => 'id', 'meta_key' => 'fg_info_id', 'type' => 'text'],
        'key' => ['acf_key' => 'field_6b1b20c0a0006', 'sub_name' => 'key', 'meta_key' => 'fg_info_key', 'type' => 'text'],
        'oldKey' => ['acf_key' => 'field_6b1b20c0a0007', 'sub_name' => 'old_key', 'meta_key' => 'fg_info_old_key', 'type' => 'text'],
        'oldKeyRoot' => ['acf_key' => 'field_6b1b20c0a0008', 'sub_name' => 'old_key_root', 'meta_key' => 'fg_info_old_key_root', 'type' => 'text'],
        'type' => ['acf_key' => 'field_6b1b20c0a0009', 'sub_name' => 'type', 'meta_key' => 'fg_info_type', 'type' => 'text'],
        'parent' => ['acf_key' => 'field_6b1b20c0a0010', 'sub_name' => 'parent', 'meta_key' => 'fg_info_parent', 'type' => 'text'],
        'ordering' => ['acf_key' => 'field_6b1b20c0a0011', 'sub_name' => 'ordering', 'meta_key' => 'fg_info_ordering', 'type' => 'text'],
        'published' => ['acf_key' => 'field_6b1b20c0a0012', 'sub_name' => 'published', 'meta_key' => 'fg_info_published', 'type' => 'radio'],
        'isSale' => ['acf_key' => 'field_6b1b20c0a0013', 'sub_name' => 'is_sale', 'meta_key' => 'fg_info_is_sale', 'type' => 'radio'],
        'home' => ['acf_key' => 'field_6b1b20c0a0014', 'sub_name' => 'home', 'meta_key' => 'fg_info_home', 'type' => 'radio'],
        'image' => ['acf_key' => 'field_6b1b20c0a0015', 'sub_name' => 'image', 'meta_key' => 'fg_info_image', 'type' => 'url'],
        'banner' => ['acf_key' => 'field_6b1b20c0a0016', 'sub_name' => 'banner', 'meta_key' => 'fg_info_banner', 'type' => 'url'],
        'link' => ['acf_key' => 'field_6b1b20c0a0017', 'sub_name' => 'link', 'meta_key' => 'fg_info_link', 'type' => 'url'],
        'icon' => ['acf_key' => 'field_6b1b20c0a0018', 'sub_name' => 'icon', 'meta_key' => 'fg_info_icon', 'type' => 'url'],
        'icon2' => ['acf_key' => 'field_6b1b20c0a0019', 'sub_name' => 'icon2', 'meta_key' => 'fg_info_icon2', 'type' => 'url'],
        'ads' => ['acf_key' => 'field_6b1b20c0a0020', 'sub_name' => 'ads', 'meta_key' => 'fg_info_ads', 'type' => 'url'],
    ];

    /**
     * @var array<string, array{acf_key: string, sub_name: string, meta_key: string, type: string}>
     */
    private const array GOOGLE_FIELD_MAP = [
        'title' => ['acf_key' => 'field_6b1b20c0a0023', 'sub_name' => 'title', 'meta_key' => 'fg_google_title', 'type' => 'text'],
        'keywords' => ['acf_key' => 'field_6b1b20c0a0024', 'sub_name' => 'keywords', 'meta_key' => 'fg_google_keywords', 'type' => 'textarea'],
        'description' => ['acf_key' => 'field_6b1b20c0a0025', 'sub_name' => 'description', 'meta_key' => 'fg_google_description', 'type' => 'textarea'],
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerInputTypes(...), 10);
        add_filter('graphql_input_fields', $this->injectMutationInputField(...), 10, 2);
        add_filter('graphql_RootMutation_fields', $this->wrapCategoryMutations(...), 20);
        add_filter('graphql_resolve_field', $this->resolveFallbackFields(...), 20, 9);
    }

    public function registerInputTypes(): void
    {
        if (!function_exists('register_graphql_input_type')) {
            return;
        }

        register_graphql_input_type(
            self::INFO_INPUT_TYPE,
            [
                'description' => 'Thông tin danh mục bài viết kế thừa (fg_info).',
                'fields' => [
                    'name' => ['type' => 'String', 'description' => 'Tên danh mục hệ thống cũ.'],
                    'id' => ['type' => 'String', 'description' => 'ID danh mục từ hệ thống cũ (duy nhất).'],
                    'key' => ['type' => 'String', 'description' => 'Slug/Key hiện tại trên hệ thống cũ.'],
                    'oldKey' => ['type' => 'String', 'description' => 'Old Key điều hướng cũ.'],
                    'oldKeyRoot' => ['type' => 'String', 'description' => 'Old Key Root gốc.'],
                    'type' => ['type' => 'String', 'description' => 'Loại danh mục (VD: "2").'],
                    'parent' => ['type' => 'String', 'description' => 'ID danh mục cha trên hệ thống cũ.'],
                    'ordering' => ['type' => 'String', 'description' => 'Thứ tự sắp xếp.'],
                    'published' => ['type' => 'String', 'description' => 'Hiển thị ("0": Ẩn, "1": Hiện).'],
                    'isSale' => ['type' => 'String', 'description' => 'Khuyến mãi ("0": Không, "1": Có).'],
                    'home' => ['type' => 'String', 'description' => 'Hiển thị trang chủ ("0": Ẩn, "1": Hiện).'],
                    'image' => ['type' => 'String', 'description' => 'URL hình ảnh đại diện.'],
                    'banner' => ['type' => 'String', 'description' => 'URL hình banner.'],
                    'link' => ['type' => 'String', 'description' => 'URL liên kết điều hướng.'],
                    'icon' => ['type' => 'String', 'description' => 'URL icon chính.'],
                    'icon2' => ['type' => 'String', 'description' => 'URL icon phụ.'],
                    'ads' => ['type' => 'String', 'description' => 'URL hình quảng cáo.'],
                ],
            ]
        );

        register_graphql_input_type(
            self::GOOGLE_INPUT_TYPE,
            [
                'description' => 'Thông tin SEO Google của danh mục bài viết (fg_google).',
                'fields' => [
                    'title' => ['type' => 'String', 'description' => 'Tiêu đề Google SEO.'],
                    'keywords' => ['type' => 'String', 'description' => 'Từ khóa Google SEO.'],
                    'description' => ['type' => 'String', 'description' => 'Mô tả Google SEO.'],
                ],
            ]
        );

        register_graphql_input_type(
            self::ROOT_INPUT_TYPE,
            [
                'description' => 'Dữ liệu ACF Fitgear Legacy New Category Meta (group_6b1b20c0a0001).',
                'fields' => [
                    'info' => ['type' => self::INFO_INPUT_TYPE, 'description' => 'Nhóm thông tin danh mục (fg_info).'],
                    'google' => ['type' => self::GOOGLE_INPUT_TYPE, 'description' => 'Nhóm SEO Google (fg_google).'],
                ],
            ]
        );
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function injectMutationInputField(array $fields, string $typeName): array
    {
        if (!in_array($typeName, self::TARGET_INPUT_TYPES, true)) {
            return $fields;
        }

        $fields[self::GRAPHQL_FIELD_NAME] = [
            'type' => self::ROOT_INPUT_TYPE,
            'description' => 'Dữ liệu ACF Fitgear Legacy New Category Meta.',
        ];

        return $fields;
    }

    /**
     * Bọc trực tiếp resolver của createCategory và updateCategory để validate trước khi tạo term và lưu đồng bộ ACF/term_meta.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapCategoryMutations(array $fields): array
    {
        foreach (self::TARGET_MUTATION_NAMES as $mutationName) {
            if (!isset($fields[$mutationName]['resolve']) || !is_callable($fields[$mutationName]['resolve'])) {
                continue;
            }

            $originalResolve = $fields[$mutationName]['resolve'];
            $self = $this;

            $fields[$mutationName]['resolve'] = static function (
                mixed $source,
                array $args,
                AppContext $context,
                ResolveInfo $info
            ) use ($originalResolve, $self): mixed {
                $input = is_array($args['input'] ?? null) ? $args['input'] : [];
                $hasMeta = array_key_exists(self::GRAPHQL_FIELD_NAME, $input)
                    && $input[self::GRAPHQL_FIELD_NAME] !== null;

                $excludeTermId = $self->extractTargetTermIdFromInput($input);
                $sanitized = $hasMeta
                    ? $self->sanitizePayload($input[self::GRAPHQL_FIELD_NAME], $excludeTermId)
                    : [];

                $capturedTermId = 0;
                $captureTermId = static function (int $termId) use (&$capturedTermId): void {
                    if ($termId > 0) {
                        $capturedTermId = $termId;
                    }
                };

                add_action('created_category', $captureTermId, 10, 1);
                add_action('edited_category', $captureTermId, 10, 1);

                try {
                    $result = $originalResolve($source, $args, $context, $info);
                } finally {
                    remove_action('created_category', $captureTermId, 10);
                    remove_action('edited_category', $captureTermId, 10);
                }

                if ($hasMeta) {
                    $termId = $self->resolveTermIdFromMutationResult($result);
                    if ($termId <= 0) {
                        $termId = $capturedTermId > 0 ? $capturedTermId : $excludeTermId;
                    }

                    if ($termId <= 0) {
                        throw new UserError('Không xác định được ID danh mục sau khi lưu để cập nhật fitgearLegacyNewCategoryMeta.');
                    }

                    $self->persistSanitizedPayload($termId, $sanitized);
                }

                return $result;
            };
        }

        return $fields;
    }

    /**
     * Fallback resolver khi wp-graphql-acf trả về null hoặc select/radio không khớp scalar.
     *
     * @param array<string, mixed> $args
     */
    public function resolveFallbackFields(
        mixed $result,
        mixed $source,
        array $args,
        AppContext $context,
        ResolveInfo $info,
        string $typeName,
        string $fieldName,
        mixed $parent,
        mixed $root
    ): mixed {
        if ($typeName !== 'Category' || $fieldName !== self::GRAPHQL_FIELD_NAME) {
            return $result;
        }

        $termId = $this->extractTermIdFromSource($source);
        if ($termId <= 0) {
            return $result;
        }

        $term = get_term($termId, self::TAXONOMY);
        if (!$term instanceof WP_Term) {
            return $result;
        }

        $hydrated = $this->hydrateFullCategoryMetaFromTermMeta($termId);

        if (!is_array($result)) {
            return $hydrated;
        }

        foreach (['info', 'google'] as $groupKey) {
            if (!is_array($result[$groupKey] ?? null)) {
                $result[$groupKey] = $hydrated[$groupKey];
                continue;
            }

            foreach ($hydrated[$groupKey] as $subField => $fallbackValue) {
                $currentVal = $result[$groupKey][$subField] ?? null;
                if ($currentVal === null) {
                    $result[$groupKey][$subField] = $fallbackValue;
                } elseif (is_array($currentVal) && array_key_exists('value', $currentVal)) {
                    $result[$groupKey][$subField] = (string) $currentVal['value'];
                }
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $sanitized
     */
    private function persistSanitizedPayload(int $termId, array $sanitized): void
    {
        try {
            if (array_key_exists('info', $sanitized)) {
                $this->saveFlatGroup($termId, self::GROUP_INFO_FIELD_KEY, self::INFO_FIELD_MAP, $sanitized['info']);
            }

            if (array_key_exists('google', $sanitized)) {
                $this->saveFlatGroup($termId, self::GROUP_GOOGLE_FIELD_KEY, self::GOOGLE_FIELD_MAP, $sanitized['google']);
            }

            clean_term_cache($termId, self::TAXONOMY);
        } catch (UserError $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log(sprintf(
                '[Fitgear Custom Plugin] Lỗi khi lưu fitgearLegacyNewCategoryMeta cho category term ID %d: %s',
                $termId,
                $e->getMessage()
            ));
            throw new UserError('Không thể lưu dữ liệu fitgearLegacyNewCategoryMeta do lỗi hệ thống nội bộ.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizePayload(mixed $rawPayload, int $excludeTermId): array
    {
        if (!is_array($rawPayload)) {
            throw new UserError('Dữ liệu fitgearLegacyNewCategoryMeta phải là một đối tượng hợp lệ.');
        }

        $clean = [];

        if (array_key_exists('info', $rawPayload) && $rawPayload['info'] !== null) {
            if (!is_array($rawPayload['info'])) {
                throw new UserError('Nhóm fitgearLegacyNewCategoryMeta.info không hợp lệ.');
            }
            $clean['info'] = $this->sanitizeFlatGroup($rawPayload['info'], self::INFO_FIELD_MAP, 'info');

            if (array_key_exists('id', $clean['info']) && $clean['info']['id'] !== '') {
                $this->assertUniqueCategoryLegacyId((string) $clean['info']['id'], $excludeTermId);
            }
        }

        if (array_key_exists('google', $rawPayload) && $rawPayload['google'] !== null) {
            if (!is_array($rawPayload['google'])) {
                throw new UserError('Nhóm fitgearLegacyNewCategoryMeta.google không hợp lệ.');
            }
            $clean['google'] = $this->sanitizeFlatGroup($rawPayload['google'], self::GOOGLE_FIELD_MAP, 'google');
        }

        return $clean;
    }

    /**
     * @param array<string, mixed> $inputGroup
     * @param array<string, array{acf_key: string, sub_name: string, meta_key: string, type: string}> $fieldMap
     * @return array<string, mixed>
     */
    private function sanitizeFlatGroup(array $inputGroup, array $fieldMap, string $groupPrefix): array
    {
        $sanitized = [];
        foreach ($fieldMap as $graphqlField => $spec) {
            if (!array_key_exists($graphqlField, $inputGroup)) {
                continue;
            }
            $sanitized[$graphqlField] = $this->sanitizeScalarByType(
                $inputGroup[$graphqlField],
                $spec['type'],
                $groupPrefix . '.' . $graphqlField
            );
        }

        return $sanitized;
    }

    private function sanitizeScalarByType(mixed $value, string $type, string $label): mixed
    {
        return match ($type) {
            'text' => InputSanitizer::sanitizeText($value, $label),
            'textarea' => InputSanitizer::sanitizeTextarea($value, $label),
            'url' => InputSanitizer::sanitizeUrl($value, $label),
            'radio' => InputSanitizer::sanitizeBinaryRadio($value, $label),
            default => InputSanitizer::sanitizeText($value, $label),
        };
    }

    private function assertUniqueCategoryLegacyId(string $legacyId, int $excludeTermId): void
    {
        global $wpdb;

        $existingTermId = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT t.term_id
                 FROM {$wpdb->terms} t
                 INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                 INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
                 WHERE tt.taxonomy = %s
                   AND tm.meta_key = %s
                   AND TRIM(tm.meta_value) = %s
                   AND t.term_id != %d
                 LIMIT 1",
                self::TAXONOMY,
                'fg_info_id',
                $legacyId,
                $excludeTermId
            )
        );

        if ($existingTermId !== null) {
            throw new UserError(
                sprintf('ID danh mục bài viết hệ thống cũ "%s" đã tồn tại trên danh mục khác (term ID: %d).', $legacyId, (int) $existingTermId)
            );
        }
    }

    /**
     * @param array<string, array{acf_key: string, sub_name: string, meta_key: string, type: string}> $fieldMap
     * @param array<string, mixed> $cleanValues
     */
    private function saveFlatGroup(int $termId, string $groupFieldKey, array $fieldMap, array $cleanValues): void
    {
        if ($cleanValues === []) {
            return;
        }

        $acfPayload = [];
        foreach ($cleanValues as $graphqlField => $val) {
            $spec = $fieldMap[$graphqlField];
            $metaVal = $val ?? '';
            $acfPayload[$spec['acf_key']] = $metaVal;

            update_term_meta($termId, $spec['meta_key'], $metaVal);
            update_term_meta($termId, '_' . $spec['meta_key'], $spec['acf_key']);
        }

        if (function_exists('update_field')) {
            update_field($groupFieldKey, $acfPayload, self::TAXONOMY . '_' . $termId);
        }
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function hydrateFullCategoryMetaFromTermMeta(int $termId): array
    {
        return [
            'info' => $this->hydrateFlatGroup($termId, self::INFO_FIELD_MAP),
            'google' => $this->hydrateFlatGroup($termId, self::GOOGLE_FIELD_MAP),
        ];
    }

    /**
     * @param array<string, array{acf_key: string, sub_name: string, meta_key: string, type: string}> $fieldMap
     * @return array<string, string>
     */
    private function hydrateFlatGroup(int $termId, array $fieldMap): array
    {
        $result = [];
        foreach ($fieldMap as $graphqlField => $spec) {
            $raw = get_term_meta($termId, $spec['meta_key'], true);
            if (is_array($raw) && array_key_exists('value', $raw)) {
                $raw = $raw['value'];
            }
            $result[$graphqlField] = ($raw === false || $raw === null) ? '' : (string) $raw;
        }

        return $result;
    }

    private function resolveTermIdFromMutationResult(mixed $result): int
    {
        if (is_array($result)) {
            foreach (['category', 'term', 'id'] as $key) {
                if (isset($result[$key])) {
                    $id = $this->resolveTermId($result[$key]);
                    if ($id > 0) {
                        return $id;
                    }
                }
            }
        }

        if (is_object($result)) {
            if (isset($result->category)) {
                return $this->resolveTermId($result->category);
            }
            if (isset($result->term)) {
                return $this->resolveTermId($result->term);
            }
        }

        return $this->resolveTermId($result);
    }

    private function resolveTermId(mixed $term): int
    {
        if ($term instanceof WP_Term) {
            return (int) $term->term_id;
        }

        if (is_int($term)) {
            return $term;
        }

        if (is_string($term)) {
            return $this->decodeGlobalOrNumericId($term);
        }

        if (is_object($term)) {
            if (isset($term->databaseId) && is_numeric($term->databaseId)) {
                return (int) $term->databaseId;
            }
            if (isset($term->term_id) && is_numeric($term->term_id)) {
                return (int) $term->term_id;
            }
        }

        return 0;
    }

    private function extractTermIdFromSource(mixed $source): int
    {
        if (!is_object($source)) {
            return 0;
        }

        if (isset($source->databaseId) && is_numeric($source->databaseId)) {
            return (int) $source->databaseId;
        }

        if (isset($source->term_id) && is_numeric($source->term_id)) {
            return (int) $source->term_id;
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function extractTargetTermIdFromInput(array $input): int
    {
        $rawId = $input['id'] ?? null;
        if ($rawId === null || $rawId === '') {
            return 0;
        }

        if (is_int($rawId)) {
            return $rawId;
        }

        if (is_string($rawId)) {
            return $this->decodeGlobalOrNumericId($rawId);
        }

        return 0;
    }

    private function decodeGlobalOrNumericId(string $rawId): int
    {
        if (is_numeric($rawId)) {
            return (int) $rawId;
        }

        if (class_exists('\GraphQLRelay\Relay')) {
            $decoded = \GraphQLRelay\Relay::fromGlobalId($rawId);
            if (is_array($decoded) && isset($decoded['id']) && is_numeric($decoded['id'])) {
                return (int) $decoded['id'];
            }
        }

        $decodedStr = base64_decode($rawId, true);
        if (is_string($decodedStr) && str_contains($decodedStr, ':')) {
            $parts = explode(':', $decodedStr, 2);
            if (isset($parts[1]) && is_numeric($parts[1])) {
                return (int) $parts[1];
            }
        }

        return 0;
    }
}