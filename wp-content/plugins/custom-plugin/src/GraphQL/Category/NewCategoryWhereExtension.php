<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Category;

use Fitgear\Cms\Support\InputSanitizer;
use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\AppContext;

final class NewCategoryWhereExtension
{
    private const string WHERE_TYPE_NAME = 'fitgearLegacyNewCategoryMetaWhereArgs';
    private const string WHERE_ARG_NAME = 'fitgearLegacyNewCategoryMeta';
    private const string TAXONOMY = 'category';

    /**
     * Cặp [$fromType, $toType] tương ứng với RootQueryToCategoryConnection và PostToCategoryConnection.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    private const array TARGET_CONNECTIONS = [
        ['RootQuery', 'Category'],
        ['Post', 'Category'],
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerWhereTypesAndArgs(...), 10);
        add_filter('graphql_term_object_connection_query_args', $this->applyWhereQueryArgs(...), 20, 5);
    }

    public function registerWhereTypesAndArgs(): void
    {
        if (!function_exists('register_graphql_input_type') || !function_exists('register_graphql_connection_where_arg')) {
            return;
        }

        register_graphql_input_type(
            self::WHERE_TYPE_NAME,
            [
                'description' => 'Điều kiện lọc danh mục bài viết theo metadata fitgearLegacyNewCategoryMeta.',
                'fields' => [
                    'home' => [
                        'type' => 'String',
                        'defaultValue' => '',
                        'description' => 'Lọc theo trạng thái trang chủ info.home ("0" hoặc "1"). Mặc định để trống.',
                    ],
                    'include' => [
                        'type' => ['list_of' => 'String'],
                        'defaultValue' => [],
                        'description' => 'Mảng các info.id (fg_info_id) cần bao gồm. Mặc định rỗng.',
                    ],
                    'exclude' => [
                        'type' => ['list_of' => 'String'],
                        'defaultValue' => [],
                        'description' => 'Mảng các info.id (fg_info_id) cần loại trừ. Mặc định rỗng.',
                    ],
                    'name' => [
                        'type' => ['list_of' => 'String'],
                        'defaultValue' => [],
                        'description' => 'Mảng các giá trị info.name (fg_info_name) cần khớp chính xác. Mặc định rỗng.',
                    ],
                    'parent' => [
                        'type' => ['list_of' => 'String'],
                        'defaultValue' => [],
                        'description' => 'Mảng các ID danh mục cha info.parent (fg_info_parent) cần lọc. Mặc định rỗng.',
                    ],
                    'published' => [
                        'type' => 'String',
                        'defaultValue' => '',
                        'description' => 'Lọc theo trạng thái hiển thị info.published ("0" hoặc "1"). Mặc định để trống.',
                    ],
                    'type' => [
                        'type' => ['list_of' => 'String'],
                        'defaultValue' => [],
                        'description' => 'Mảng các phân loại danh mục info.type (fg_info_type) cần lọc. Mặc định rỗng.',
                    ],
                    'search' => [
                        'type' => 'String',
                        'defaultValue' => '',
                        'description' => 'Tìm kiếm mờ (LIKE %...%) trên trường fg_info_name. Mặc định để trống.',
                    ],
                ],
            ]
        );

        foreach (self::TARGET_CONNECTIONS as [$fromType, $toType]) {
            register_graphql_connection_where_arg(
                $fromType,
                $toType,
                self::WHERE_ARG_NAME,
                [
                    'type' => self::WHERE_TYPE_NAME,
                    'description' => 'Lọc danh mục bài viết theo metadata kế thừa fitgearLegacyNewCategoryMeta.',
                ]
            );
        }
    }

    /**
     * Hợp nhất các điều kiện meta_query từ where.fitgearLegacyNewCategoryMeta vào WP_Term_Query.
     *
     * @param array<string, mixed> $queryArgs
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    public function applyWhereQueryArgs(
        array $queryArgs,
        mixed $source,
        array $args,
        AppContext $context,
        ResolveInfo $info
    ): array {
        if (!$this->isCategoryTaxonomyQuery($queryArgs)) {
            return $queryArgs;
        }

        $whereArgs = is_array($args['where'] ?? null) ? $args['where'] : [];
        if (!array_key_exists(self::WHERE_ARG_NAME, $whereArgs) || $whereArgs[self::WHERE_ARG_NAME] === null) {
            return $queryArgs;
        }

        $filter = $whereArgs[self::WHERE_ARG_NAME];
        if (!is_array($filter)) {
            throw new UserError('Tham số where.fitgearLegacyNewCategoryMeta phải là một đối tượng hợp lệ.');
        }

        $metaClauses = [];

        $home = $this->extractBinaryRadio($filter, 'home');
        if ($home !== null) {
            $metaClauses[] = [
                'key' => 'fg_info_home',
                'value' => $home,
                'compare' => '=',
            ];
        }

        $includeIds = $this->extractStringList($filter, 'include');
        if ($includeIds !== []) {
            $metaClauses[] = [
                'key' => 'fg_info_id',
                'value' => $includeIds,
                'compare' => 'IN',
            ];
        }

        $excludeIds = $this->extractStringList($filter, 'exclude');
        if ($excludeIds !== []) {
            $metaClauses[] = [
                'key' => 'fg_info_id',
                'value' => $excludeIds,
                'compare' => 'NOT IN',
            ];
        }

        $names = $this->extractStringList($filter, 'name');
        if ($names !== []) {
            $metaClauses[] = [
                'key' => 'fg_info_name',
                'value' => $names,
                'compare' => 'IN',
            ];
        }

        $parents = $this->extractStringList($filter, 'parent');
        if ($parents !== []) {
            $metaClauses[] = [
                'key' => 'fg_info_parent',
                'value' => $parents,
                'compare' => 'IN',
            ];
        }

        $published = $this->extractBinaryRadio($filter, 'published');
        if ($published !== null) {
            $metaClauses[] = [
                'key' => 'fg_info_published',
                'value' => $published,
                'compare' => '=',
            ];
        }

        $types = $this->extractStringList($filter, 'type');
        if ($types !== []) {
            $metaClauses[] = [
                'key' => 'fg_info_type',
                'value' => $types,
                'compare' => 'IN',
            ];
        }

        $search = $this->extractText($filter, 'search');
        if ($search !== null) {
            $metaClauses[] = [
                'key' => 'fg_info_name',
                'value' => $search,
                'compare' => 'LIKE',
            ];
        }

        if ($metaClauses === []) {
            return $queryArgs;
        }

        $existingMetaQuery = is_array($queryArgs['meta_query'] ?? null) ? $queryArgs['meta_query'] : [];
        if (!isset($existingMetaQuery['relation'])) {
            $existingMetaQuery['relation'] = 'AND';
        }

        foreach ($metaClauses as $clause) {
            $existingMetaQuery[] = $clause;
        }

        $queryArgs['meta_query'] = $existingMetaQuery;

        return $queryArgs;
    }

    /**
     * @param array<string, mixed> $filter
     */
    private function extractBinaryRadio(array $filter, string $field): ?string
    {
        if (!array_key_exists($field, $filter)) {
            return null;
        }

        $raw = $filter[$field];
        if ($raw === null || $raw === '') {
            return null;
        }

        $clean = InputSanitizer::sanitizeBinaryRadio($raw, 'where.fitgearLegacyNewCategoryMeta.' . $field);

        return ($clean === null || $clean === '') ? null : (string) $clean;
    }

    /**
     * @param array<string, mixed> $filter
     */
    private function extractText(array $filter, string $field): ?string
    {
        if (!array_key_exists($field, $filter)) {
            return null;
        }

        $raw = $filter[$field];
        if ($raw === null || $raw === '') {
            return null;
        }

        $clean = InputSanitizer::sanitizeText($raw, 'where.fitgearLegacyNewCategoryMeta.' . $field);

        return ($clean === null || $clean === '') ? null : (string) $clean;
    }

    /**
     * @param array<string, mixed> $filter
     * @return array<int, string>
     */
    private function extractStringList(array $filter, string $field): array
    {
        if (!array_key_exists($field, $filter) || $filter[$field] === null) {
            return [];
        }

        $rawList = $filter[$field];
        if (!is_array($rawList)) {
            throw new UserError(sprintf('Tham số where.fitgearLegacyNewCategoryMeta.%s phải là một mảng chuỗi.', $field));
        }

        $items = [];
        foreach ($rawList as $item) {
            if ($item === null) {
                continue;
            }

            $clean = InputSanitizer::sanitizeText($item, 'where.fitgearLegacyNewCategoryMeta.' . $field);
            if ($clean === null || $clean === '') {
                continue;
            }

            $items[] = (string) $clean;
        }

        return array_values(array_unique($items));
    }

    /**
     * @param array<string, mixed> $queryArgs
     */
    private function isCategoryTaxonomyQuery(array $queryArgs): bool
    {
        $taxonomy = $queryArgs['taxonomy'] ?? null;

        if (is_string($taxonomy)) {
            return $taxonomy === self::TAXONOMY;
        }

        if (is_array($taxonomy)) {
            return in_array(self::TAXONOMY, $taxonomy, true);
        }

        return false;
    }
}