<?php

declare(strict_types=1);

namespace Fitgear\Cms\Support;

use GraphQL\Error\UserError;
use WPGraphQL\Model\Post;

final class PostGraphqlHelper
{
    /**
     * Trích xuất post_id từ nguồn dữ liệu GraphQL Post Model.
     */
    public static function extractPostId(mixed $source): int
    {
        if ($source instanceof Post) {
            return (int) $source->databaseId;
        }

        if (is_array($source)) {
            if (isset($source['node']) && $source['node'] instanceof Post) {
                return (int) $source['node']->databaseId;
            }
            if (isset($source['databaseId']) && is_numeric($source['databaseId'])) {
                return (int) $source['databaseId'];
            }
            if (isset($source['ID']) && is_numeric($source['ID'])) {
                return (int) $source['ID'];
            }
        }

        return 0;
    }

    /**
     * Fallback resolver đọc trực tiếp giá trị từ wp_postmeta khi wp-graphql-acf trả về null.
     *
     * @param array<string, array<string, array{key: string, type: 'string'|'int'|'float'|'bool'}>> $typeFieldMap
     */
    public static function resolveMetaSubfield(
        mixed $result,
        mixed $source,
        string $typeName,
        string $fieldKey,
        array $typeFieldMap
    ): mixed {
        if ($result !== null || !isset($typeFieldMap[$typeName][$fieldKey])) {
            return $result;
        }

        $postId = self::extractPostId($source);
        if ($postId <= 0) {
            return $result;
        }

        $spec = $typeFieldMap[$typeName][$fieldKey];
        $metaKey = $spec['key'];
        $type = $spec['type'];

        if (!metadata_exists('post', $postId, $metaKey)) {
            return null;
        }

        $raw = get_post_meta($postId, $metaKey, true);
        if (is_array($raw)) {
            $raw = $raw['value'] ?? null;
        }

        if ($raw === null) {
            return null;
        }

        return match ($type) {
            'int'   => $raw === '' ? null : (int) $raw,
            'float' => $raw === '' ? null : (float) $raw,
            'bool'  => $raw === '1' || $raw === 1 || $raw === true,
            default => (string) $raw,
        };
    }

    /**
     * Gộp an toàn các điều kiện meta_query mới vào $queryArgs của WP_Query.
     *
     * @param array<string, mixed>       $queryArgs
     * @param list<array<string, mixed>> $clauses
     * @return array<string, mixed>
     */
    public static function mergeMetaQuery(array $queryArgs, array $clauses): array
    {
        if ($clauses === []) {
            return $queryArgs;
        }

        $newMetaQuery = array_merge(['relation' => 'AND'], $clauses);

        if (!empty($queryArgs['meta_query']) && is_array($queryArgs['meta_query'])) {
            $queryArgs['meta_query'] = [
                'relation' => 'AND',
                $queryArgs['meta_query'],
                $newMetaQuery,
            ];
        } else {
            $queryArgs['meta_query'] = $newMetaQuery;
        }

        return $queryArgs;
    }

    /**
     * Tìm post_id đầu tiên khớp với một trường định danh duy nhất trong wp_postmeta.
     *
     * @throws UserError
     */
    public static function lookupPostIdByUniqueMeta(
        string $postType,
        string $metaKey,
        string $metaValue,
        string $label
    ): ?int {
        $postIds = get_posts([
            'post_type'              => $postType,
            'post_status'            => ['publish', 'draft', 'pending', 'private', 'future'],
            'posts_per_page'         => 2,
            'fields'                 => 'ids',
            'orderby'                => 'ID',
            'order'                  => 'ASC',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'meta_query'             => [
                [
                    'key'     => $metaKey,
                    'value'   => $metaValue,
                    'compare' => '=',
                ],
            ],
        ]);

        if (!is_array($postIds) || $postIds === []) {
            return null;
        }

        if (count($postIds) > 1) {
            error_log(
                sprintf(
                    '[Fitgear Custom Plugin] Cảnh báo trùng lặp %s="%s" trên post_type "%s" (post_ids: %s). Ưu tiên post_id đầu tiên.',
                    $metaKey,
                    $metaValue,
                    $postType,
                    implode(', ', array_map('intval', $postIds))
                )
            );
        }

        $matchedPostId = (int) $postIds[0];

        return $matchedPostId > 0 ? $matchedPostId : null;
    }

    /**
     * Đảm bảo giá trị meta là duy nhất trên toàn bộ bản ghi của post_type (ngoại trừ $excludePostId).
     *
     * @throws UserError
     */
    public static function assertUniqueMetaValue(
        string $postType,
        string $metaKey,
        string $metaValue,
        string $fieldLabel,
        int $excludePostId = 0
    ): void {
        if ($metaValue === '') {
            return;
        }

        $queryArgs = [
            'post_type'              => $postType,
            'post_status'            => ['publish', 'draft', 'pending', 'private', 'future'],
            'posts_per_page'         => 1,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'meta_query'             => [
                [
                    'key'     => $metaKey,
                    'value'   => $metaValue,
                    'compare' => '=',
                ],
            ],
        ];

        if ($excludePostId > 0) {
            $queryArgs['post__not_in'] = [$excludePostId];
        }

        $duplicates = get_posts($queryArgs);
        if (is_array($duplicates) && $duplicates !== []) {
            throw new UserError(
                sprintf(
                    'Giá trị "%s" của trường "%s" đã tồn tại trên hệ thống (ID: %d).',
                    $metaValue,
                    $fieldLabel,
                    (int) $duplicates[0]
                )
            );
        }
    }
}