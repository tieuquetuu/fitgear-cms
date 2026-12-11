<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Post;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\PostGraphqlHelper;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use Throwable;
use WP_Post;
use WPGraphQL\AppContext;

final class NewMutationExtension
{
    private const string GRAPHQL_FIELD_NAME = 'fitgearLegacyNewMeta';
    private const string ROOT_INPUT_TYPE = 'FitgearLegacyNewMetaInput';
    private const string INFO_INPUT_TYPE = 'FitgearLegacyNewMetaInfoInput';
    private const string DESC_INPUT_TYPE = 'FitgearLegacyNewMetaDescriptionInput';
    private const string GOOGLE_INPUT_TYPE = 'FitgearLegacyNewMetaGoogleInput';

    private const string POST_TYPE = 'post';
    private const string GROUP_INFO_FIELD_KEY = 'field_6b1c30a0b0003';
    private const string GROUP_DESC_FIELD_KEY = 'field_6b1c30a0b0012';
    private const string GROUP_GOOGLE_FIELD_KEY = 'field_6b1c30a0b0020';

    private const array TARGET_INPUT_TYPES = [
        'CreatePostInput',
        'UpdatePostInput',
    ];

    private const array TARGET_MUTATION_NAMES = [
        'createPost',
        'updatePost',
    ];

    /**
     * @var array<string, array{acf_key: string, meta_key: string, type: string}>
     */
    private const array INFO_FIELD_MAP = [
        'id' => ['acf_key' => 'field_6b1c30a0b0004', 'meta_key' => 'fg_info_id', 'type' => 'text'],
        'userId' => ['acf_key' => 'field_6b1c30a0b0005', 'meta_key' => 'fg_info_user_id', 'type' => 'text'],
        'key' => ['acf_key' => 'field_6b1c30a0b0006', 'meta_key' => 'fg_info_key', 'type' => 'text'],
        'published' => ['acf_key' => 'field_6b1c30a0b0007', 'meta_key' => 'fg_info_published', 'type' => 'radio'],
        'createAt' => ['acf_key' => 'field_6b1c30a0b0008', 'meta_key' => 'fg_info_create_at', 'type' => 'text'],
        'updateAt' => ['acf_key' => 'field_6b1c30a0b0009', 'meta_key' => 'fg_info_update_at', 'type' => 'text'],
        'url' => ['acf_key' => 'field_6b1c30a0b0010', 'meta_key' => 'fg_info_url', 'type' => 'url'],
    ];

    /**
     * @var array<string, array{acf_key: string, meta_key: string, type: string}>
     */
    private const array DESC_FIELD_MAP = [
        'title' => ['acf_key' => 'field_6b1c30a0b0013', 'meta_key' => 'fg_desc_title', 'type' => 'text'],
        'categoryId' => ['acf_key' => 'field_6b1c30a0b0014', 'meta_key' => 'fg_desc_category_id', 'type' => 'text'],
        'image' => ['acf_key' => 'field_6b1c30a0b0015', 'meta_key' => 'fg_desc_image', 'type' => 'text'],
        'thumbnailSrc' => ['acf_key' => 'field_6b1c30a0b0016', 'meta_key' => 'fg_desc_thumbnail_src', 'type' => 'url'],
        'description' => ['acf_key' => 'field_6b1c30a0b0017', 'meta_key' => 'fg_desc_description', 'type' => 'textarea'],
        'content' => ['acf_key' => 'field_6b1c30a0b0018', 'meta_key' => 'fg_desc_content', 'type' => 'html'],
    ];

    /**
     * @var array<string, array{acf_key: string, meta_key: string, type: string}>
     */
    private const array GOOGLE_FIELD_MAP = [
        'title' => ['acf_key' => 'field_6b1c30a0b0021', 'meta_key' => 'fg_google_title', 'type' => 'text'],
        'keywords' => ['acf_key' => 'field_6b1c30a0b0022', 'meta_key' => 'fg_google_keywords', 'type' => 'textarea'],
        'description' => ['acf_key' => 'field_6b1c30a0b0023', 'meta_key' => 'fg_google_description', 'type' => 'textarea'],
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerInputTypes(...), 10);
        add_filter('graphql_input_fields', $this->injectMutationInputField(...), 10, 2);
        add_filter('graphql_RootMutation_fields', $this->wrapPostMutations(...), 20);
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
                'description' => 'Thông tin bài viết/tin tức kế thừa (fg_info).',
                'fields' => [
                    'id' => ['type' => 'String', 'description' => 'ID bài viết từ hệ thống cũ (duy nhất).'],
                    'userId' => ['type' => 'String', 'description' => 'ID tác giả trên hệ thống cũ.'],
                    'key' => ['type' => 'String', 'description' => 'Slug/Key định danh bài viết trên hệ thống cũ.'],
                    'published' => ['type' => 'String', 'description' => 'Trạng thái hiển thị ("0": Ẩn, "1": Hiện).'],
                    'createAt' => ['type' => 'String', 'description' => 'Ngày tạo trên hệ thống cũ.'],
                    'updateAt' => ['type' => 'String', 'description' => 'Thời điểm cập nhật trên hệ thống cũ.'],
                    'url' => ['type' => 'String', 'description' => 'Đường dẫn URL bài viết cũ.'],
                ],
            ]
        );

        register_graphql_input_type(
            self::DESC_INPUT_TYPE,
            [
                'description' => 'Nhóm nội dung & hình ảnh bài viết kế thừa (fg_desc).',
                'fields' => [
                    'title' => ['type' => 'String', 'description' => 'Tiêu đề bài viết hệ thống cũ.'],
                    'categoryId' => ['type' => 'String', 'description' => 'ID danh mục bài viết trên hệ thống cũ.'],
                    'image' => ['type' => 'String', 'description' => 'Tên file hình ảnh đại diện (không yêu cầu URL đầy đủ).'],
                    'thumbnailSrc' => ['type' => 'String', 'description' => 'Đường dẫn URL hình ảnh đại diện.'],
                    'description' => ['type' => 'String', 'description' => 'Mô tả ngắn bài viết.'],
                    'content' => ['type' => 'String', 'description' => 'Nội dung chi tiết bài viết (HTML).'],
                ],
            ]
        );

        register_graphql_input_type(
            self::GOOGLE_INPUT_TYPE,
            [
                'description' => 'Thông tin SEO Google của bài viết (fg_google).',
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
                'description' => 'Dữ liệu ACF Fitgear Legacy New Meta (group_6b1c30a0b0001).',
                'fields' => [
                    'info' => ['type' => self::INFO_INPUT_TYPE, 'description' => 'Nhóm thông tin liên kết (fg_info).'],
                    'description' => ['type' => self::DESC_INPUT_TYPE, 'description' => 'Nhóm nội dung bài viết (fg_desc).'],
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
            'description' => 'Dữ liệu ACF Fitgear Legacy New Meta.',
        ];

        return $fields;
    }

    /**
     * Bọc resolver của createPost và updatePost để validate trước và ghi đồng bộ ACF/postmeta sau khi lưu.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapPostMutations(array $fields): array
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

                $excludePostId = $self->extractTargetPostIdFromInput($input);
                $sanitized = $hasMeta
                    ? $self->sanitizePayload($input[self::GRAPHQL_FIELD_NAME], $excludePostId)
                    : [];

                $capturedPostId = 0;
                $captureId = static function (int $postId) use (&$capturedPostId): void {
                    if ($postId > 0 && get_post_type($postId) === self::POST_TYPE) {
                        $capturedPostId = $postId;
                    }
                };

                add_action('save_post_post', $captureId, 10, 1);

                try {
                    $result = $originalResolve($source, $args, $context, $info);
                } finally {
                    remove_action('save_post_post', $captureId, 10);
                }

                if ($hasMeta) {
                    $postId = $self->resolvePostIdFromMutationResult($result);
                    if ($postId <= 0) {
                        $postId = $capturedPostId > 0 ? $capturedPostId : $excludePostId;
                    }

                    if ($postId <= 0) {
                        throw new UserError('Không xác định được ID bài viết sau khi lưu để cập nhật fitgearLegacyNewMeta.');
                    }

                    $self->persistSanitizedPayload($postId, $sanitized);
                }

                return $result;
            };
        }

        return $fields;
    }

    /**
     * Fallback resolver khi wp-graphql-acf trả về null hoặc radio không khớp scalar.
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
        if ($typeName !== 'Post' || $fieldName !== self::GRAPHQL_FIELD_NAME) {
            return $result;
        }

        $postId = $this->extractPostIdFromSource($source);
        if ($postId <= 0 || get_post_type($postId) !== self::POST_TYPE) {
            return $result;
        }

        $hydrated = $this->hydrateFullNewMetaFromPostMeta($postId);

        if (!is_array($result)) {
            return $hydrated;
        }

        foreach (['info', 'description', 'google'] as $groupKey) {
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
    private function persistSanitizedPayload(int $postId, array $sanitized): void
    {
        try {
            if (array_key_exists('info', $sanitized)) {
                $this->saveFlatGroup($postId, self::GROUP_INFO_FIELD_KEY, self::INFO_FIELD_MAP, $sanitized['info']);
            }

            if (array_key_exists('description', $sanitized)) {
                $this->saveFlatGroup($postId, self::GROUP_DESC_FIELD_KEY, self::DESC_FIELD_MAP, $sanitized['description']);
            }

            if (array_key_exists('google', $sanitized)) {
                $this->saveFlatGroup($postId, self::GROUP_GOOGLE_FIELD_KEY, self::GOOGLE_FIELD_MAP, $sanitized['google']);
            }

            clean_post_cache($postId);
        } catch (UserError $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log(sprintf(
                '[Fitgear Custom Plugin] Lỗi khi lưu fitgearLegacyNewMeta cho post ID %d: %s',
                $postId,
                $e->getMessage()
            ));
            throw new UserError('Không thể lưu dữ liệu fitgearLegacyNewMeta do lỗi hệ thống nội bộ.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizePayload(mixed $rawPayload, int $excludePostId): array
    {
        if (!is_array($rawPayload)) {
            throw new UserError('Dữ liệu fitgearLegacyNewMeta phải là một đối tượng hợp lệ.');
        }

        $clean = [];

        if (array_key_exists('info', $rawPayload) && $rawPayload['info'] !== null) {
            if (!is_array($rawPayload['info'])) {
                throw new UserError('Nhóm fitgearLegacyNewMeta.info không hợp lệ.');
            }
            $clean['info'] = $this->sanitizeFlatGroup($rawPayload['info'], self::INFO_FIELD_MAP, 'info');

            if (array_key_exists('id', $clean['info']) && $clean['info']['id'] !== '') {
                PostGraphqlHelper::assertUniqueMetaValue(
                    self::POST_TYPE,
                    'fg_info_id',
                    (string) $clean['info']['id'],
                    'info.id',
                    $excludePostId
                );
            }
        }

        if (array_key_exists('description', $rawPayload) && $rawPayload['description'] !== null) {
            if (!is_array($rawPayload['description'])) {
                throw new UserError('Nhóm fitgearLegacyNewMeta.description không hợp lệ.');
            }
            $clean['description'] = $this->sanitizeFlatGroup($rawPayload['description'], self::DESC_FIELD_MAP, 'description');
        }

        if (array_key_exists('google', $rawPayload) && $rawPayload['google'] !== null) {
            if (!is_array($rawPayload['google'])) {
                throw new UserError('Nhóm fitgearLegacyNewMeta.google không hợp lệ.');
            }
            $clean['google'] = $this->sanitizeFlatGroup($rawPayload['google'], self::GOOGLE_FIELD_MAP, 'google');
        }

        return $clean;
    }

    /**
     * @param array<string, mixed> $inputGroup
     * @param array<string, array{acf_key: string, meta_key: string, type: string}> $fieldMap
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
            'html' => InputSanitizer::sanitizeHtml($value, $label),
            'url' => InputSanitizer::sanitizeUrl($value, $label),
            'radio' => InputSanitizer::sanitizeBinaryRadio($value, $label),
            default => InputSanitizer::sanitizeText($value, $label),
        };
    }

    /**
     * @param array<string, array{acf_key: string, meta_key: string, type: string}> $fieldMap
     * @param array<string, mixed> $cleanValues
     */
    private function saveFlatGroup(int $postId, string $groupFieldKey, array $fieldMap, array $cleanValues): void
    {
        if ($cleanValues === []) {
            return;
        }

        $acfPayload = [];
        foreach ($cleanValues as $graphqlField => $val) {
            $spec = $fieldMap[$graphqlField];
            $metaVal = $val ?? '';
            $acfPayload[$spec['acf_key']] = $metaVal;

            update_post_meta($postId, $spec['meta_key'], $metaVal);
            update_post_meta($postId, '_' . $spec['meta_key'], $spec['acf_key']);
        }

        if (function_exists('update_field')) {
            update_field($groupFieldKey, $acfPayload, $postId);
        }
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function hydrateFullNewMetaFromPostMeta(int $postId): array
    {
        return [
            'info' => $this->hydrateFlatGroup($postId, self::INFO_FIELD_MAP),
            'description' => $this->hydrateFlatGroup($postId, self::DESC_FIELD_MAP),
            'google' => $this->hydrateFlatGroup($postId, self::GOOGLE_FIELD_MAP),
        ];
    }

    /**
     * @param array<string, array{acf_key: string, meta_key: string, type: string}> $fieldMap
     * @return array<string, string>
     */
    private function hydrateFlatGroup(int $postId, array $fieldMap): array
    {
        $result = [];
        foreach ($fieldMap as $graphqlField => $spec) {
            $raw = get_post_meta($postId, $spec['meta_key'], true);
            if (is_array($raw) && array_key_exists('value', $raw)) {
                $raw = $raw['value'];
            }
            $result[$graphqlField] = ($raw === false || $raw === null) ? '' : (string) $raw;
        }

        return $result;
    }

    private function resolvePostIdFromMutationResult(mixed $result): int
    {
        if (is_array($result)) {
            foreach (['post', 'id'] as $key) {
                if (isset($result[$key])) {
                    $id = $this->resolvePostId($result[$key]);
                    if ($id > 0) {
                        return $id;
                    }
                }
            }
        }

        if (is_object($result) && isset($result->post)) {
            return $this->resolvePostId($result->post);
        }

        return $this->resolvePostId($result);
    }

    private function resolvePostId(mixed $post): int
    {
        if ($post instanceof WP_Post) {
            return (int) $post->ID;
        }

        if (is_int($post)) {
            return $post;
        }

        if (is_string($post)) {
            return $this->decodeGlobalOrNumericId($post);
        }

        if (is_object($post)) {
            if (isset($post->databaseId) && is_numeric($post->databaseId)) {
                return (int) $post->databaseId;
            }
            if (isset($post->ID) && is_numeric($post->ID)) {
                return (int) $post->ID;
            }
        }

        return 0;
    }

    private function extractPostIdFromSource(mixed $source): int
    {
        if (!is_object($source)) {
            return 0;
        }

        if (isset($source->databaseId) && is_numeric($source->databaseId)) {
            return (int) $source->databaseId;
        }

        if (isset($source->ID) && is_numeric($source->ID)) {
            return (int) $source->ID;
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function extractTargetPostIdFromInput(array $input): int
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