<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Post;

use Fitgear\Cms\Support\InputSanitizer;
use Fitgear\Cms\Support\PostGraphqlHelper;
use GraphQL\Error\UserError;

final class NewWhereExtension
{
    private const string WHERE_INPUT_TYPE = 'FitgearLegacyNewMetaWhereArgs';
    private const string WHERE_ARG_NAME = 'fitgearLegacyNewMeta';

    private const array TARGET_WHERE_TYPES = [
        'RootQueryToPostConnectionWhereArgs',
        'CategoryToPostConnectionWhereArgs',
        'TagToPostConnectionWhereArgs',
        'UserToPostConnectionWhereArgs',
    ];

    public function register(): void
    {
        add_action('graphql_register_types', $this->registerWhereInputTypeAndFields(...), 20);
        add_filter('graphql_map_input_fields_to_wp_query', $this->mapWhereInputToWpQuery(...), 10, 4);
    }

    public function registerWhereInputTypeAndFields(): void
    {
        if (!function_exists('register_graphql_input_type') || !function_exists('register_graphql_field')) {
            return;
        }

        register_graphql_input_type(
            self::WHERE_INPUT_TYPE,
            [
                'description' => 'Bộ lọc bài viết/tin tức theo metadata kế thừa Fitgear (fitgearLegacyNewMeta).',
                'fields' => [
                    'include' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Danh sách ID bài viết hệ thống cũ (fg_info_id) cần bao gồm.',
                    ],
                    'exclude' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Danh sách ID bài viết hệ thống cũ (fg_info_id) cần loại trừ.',
                    ],
                    'published' => [
                        'type' => 'String',
                        'description' => 'Lọc theo trạng thái hiển thị fg_info_published ("0" hoặc "1").',
                    ],
                    'categoryId' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo danh sách ID danh mục bài viết cũ (fg_desc_category_id).',
                    ],
                    'userId' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo danh sách ID tác giả cũ (fg_info_user_id).',
                    ],
                    'key' => [
                        'type' => ['list_of' => 'String'],
                        'description' => 'Lọc theo danh sách slug/key bài viết cũ (fg_info_key).',
                    ],
                    'search' => [
                        'type' => 'String',
                        'description' => 'Tìm kiếm mờ (LIKE %...%) trên tiêu đề cũ (fg_desc_title), mô tả ngắn (fg_desc_description) và nội dung bài viết (fg_desc_content).',
                    ],
                ],
            ]
        );

        foreach (self::TARGET_WHERE_TYPES as $whereTypeName) {
            register_graphql_field(
                $whereTypeName,
                self::WHERE_ARG_NAME,
                [
                    'type' => self::WHERE_INPUT_TYPE,
                    'description' => 'Lọc bài viết/tin tức theo trường ACF Fitgear Legacy New Meta.',
                ]
            );
        }
    }

    /**
     * Ánh xạ trực tiếp where.fitgearLegacyNewMeta sang meta_query của WP_Query.
     *
     * @param array<string, mixed> $queryArgs
     * @param array<string, mixed> $whereArgs
     * @return array<string, mixed>
     */
    public function mapWhereInputToWpQuery(
        array $queryArgs,
        array $whereArgs,
        mixed $source,
        mixed $args
    ): array {
        if (!array_key_exists(self::WHERE_ARG_NAME, $whereArgs) || $whereArgs[self::WHERE_ARG_NAME] === null) {
            return $queryArgs;
        }

        if (!empty($queryArgs['_fitgear_new_meta_applied'])) {
            return $queryArgs;
        }

        $filter = $whereArgs[self::WHERE_ARG_NAME];
        if (!is_array($filter)) {
            throw new UserError('Tham số where.fitgearLegacyNewMeta phải là một đối tượng hợp lệ.');
        }

        if ($filter === []) {
            return $queryArgs;
        }

        $queryArgs['_fitgear_new_meta_applied'] = true;
        $clauses = [];

        if (array_key_exists('include', $filter) && $filter['include'] !== null) {
            $includeIds = InputSanitizer::sanitizeStringList($filter['include'], 'where.fitgearLegacyNewMeta.include');
            if ($includeIds !== []) {
                $clauses[] = [
                    'key' => 'fg_info_id',
                    'value' => $includeIds,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('exclude', $filter) && $filter['exclude'] !== null) {
            $excludeIds = InputSanitizer::sanitizeStringList($filter['exclude'], 'where.fitgearLegacyNewMeta.exclude');
            if ($excludeIds !== []) {
                $clauses[] = [
                    'relation' => 'OR',
                    [
                        'key' => 'fg_info_id',
                        'value' => $excludeIds,
                        'compare' => 'NOT IN',
                    ],
                    [
                        'key' => 'fg_info_id',
                        'compare' => 'NOT EXISTS',
                    ],
                ];
            }
        }

        if (array_key_exists('published', $filter) && $filter['published'] !== null && $filter['published'] !== '') {
            $published = InputSanitizer::sanitizeBinaryRadio(
                $filter['published'],
                'where.fitgearLegacyNewMeta.published'
            );
            $clauses[] = [
                'key' => 'fg_info_published',
                'value' => $published,
                'compare' => '=',
            ];
        }

        $inFilters = [
            'categoryId' => 'fg_desc_category_id',
            'userId' => 'fg_info_user_id',
            'key' => 'fg_info_key',
        ];

        foreach ($inFilters as $argKey => $metaKey) {
            if (!array_key_exists($argKey, $filter) || $filter[$argKey] === null) {
                continue;
            }
            $values = InputSanitizer::sanitizeStringList(
                $filter[$argKey],
                'where.fitgearLegacyNewMeta.' . $argKey
            );
            if ($values !== []) {
                $clauses[] = [
                    'key' => $metaKey,
                    'value' => $values,
                    'compare' => 'IN',
                ];
            }
        }

        if (array_key_exists('search', $filter) && $filter['search'] !== null && $filter['search'] !== '') {
            $search = InputSanitizer::sanitizeText($filter['search'], 'where.fitgearLegacyNewMeta.search');
            if ($search !== '') {
                $clauses[] = [
                    'relation' => 'OR',
                    [
                        'key' => 'fg_desc_title',
                        'value' => $search,
                        'compare' => 'LIKE',
                    ],
                    [
                        'key' => 'fg_desc_description',
                        'value' => $search,
                        'compare' => 'LIKE',
                    ],
                    [
                        'key' => 'fg_desc_content',
                        'value' => $search,
                        'compare' => 'LIKE',
                    ],
                ];
            }
        }

        return PostGraphqlHelper::mergeMetaQuery($queryArgs, $clauses);
    }
}