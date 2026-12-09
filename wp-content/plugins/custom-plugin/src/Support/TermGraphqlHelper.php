<?php

declare(strict_types=1);

namespace Fitgear\Cms\Support;

use GraphQL\Error\UserError;
use WPGraphQL\Model\Term;

final class TermGraphqlHelper
{
    /**
     * Trích xuất term_id từ nguồn dữ liệu GraphQL Term Model.
     */
    public static function extractTermId(mixed $source): int
    {
        if ($source instanceof Term) {
            return (int) $source->term_id;
        }

        if (is_array($source)) {
            if (isset($source['node']) &&$source['node'] instanceof Term) {
                return (int) $source['node']->term_id;
            }
            if (isset($source['term_id']) && is_numeric($source['term_id'])) {
                return (int) $source['term_id'];
            }
        }

        return 0;
    }

    /**
     * Fallback resolver đọc trực tiếp giá trị từ wp_termmeta khi wp-graphql-acf trả về null.
     *
     * @param array<string, array<string, string>> $typeFieldMap
     */
    public static function resolveMetaSubfield(
        mixed $result,
        mixed $source,
        string $typeName,
        string $fieldKey,
        array $typeFieldMap
    ): mixed {
        if ($result !== null ||  !isset($typeFieldMap[$typeName][$fieldKey])) {
            return $result;
        }

        $termId = self::extractTermId($source);
        if ($termId <= 0) {
            return $result;
        }

        $metaKey =$typeFieldMap[$typeName][$fieldKey];
        if (!metadata_exists('term', $termId,$metaKey)) {
            return null;
        }

        $raw = get_term_meta($termId,$metaKey, true);
        if (is_array($raw)) {
            return $raw['value'] ?? null;
        }

        return (string) $raw;
    }

    /**
     * Xây dựng danh sách mệnh đề meta_query chuẩn (search, name, nameLike, parent, slug, include, exclude)
     * dùng chung cho các taxonomy kế thừa (product_brand, product_cat).
     *
     * @param array<string, mixed>  $metaWhere
     * @param array<string, string> $metaKeys  ['name' => 'fg_info_name', 'parent' => 'fg_info_parent', 'key' => 'fg_info_key', 'id' => 'fg_info_id']
     * @return list<array<string, mixed>>
     * @throws UserError
     */
    public static function buildStandardTermWhereClauses(
        array $metaWhere,
        array $metaKeys,
        string $contextName
    ): array {
        $clauses = [];

        if (isset($metaWhere['search']) &&$metaWhere['search'] !== null) {
            $searchTerm = InputSanitizer::sanitizeText($metaWhere['search'], 'search');
            if ($searchTerm !== '') {$clauses[] = [
                'key'     => $metaKeys['name'],
                'value'   => $searchTerm,
                'compare' => 'LIKE',
            ];
            }
        }

        if (array_key_exists('name', $metaWhere)) {$names = InputSanitizer::sanitizeStringList($metaWhere['name'], 'name',$contextName);
            if ($names !== []) {$clauses[] = [
                'key'     => $metaKeys['name'],
                'value'   => $names,
                'compare' => 'IN',
            ];
            }
        }

        if (isset($metaWhere['nameLike']) &&$metaWhere['nameLike'] !== null) {
            $nameLike = InputSanitizer::sanitizeText($metaWhere['nameLike'], 'nameLike');
            if ($nameLike !== '') {$clauses[] = [
                'key'     => $metaKeys['name'],
                'value'   => $nameLike,
                'compare' => 'LIKE',
            ];
            }
        }

        if (array_key_exists('parent', $metaWhere)) {$parents = InputSanitizer::sanitizeStringList($metaWhere['parent'], 'parent',$contextName);
            if ($parents !== []) {$clauses[] = [
                'key'     => $metaKeys['parent'],
                'value'   => $parents,
                'compare' => 'IN',
            ];
            }
        }

        if (array_key_exists('slug', $metaWhere)) {$slugs = InputSanitizer::sanitizeStringList($metaWhere['slug'], 'slug',$contextName);
            if ($slugs !== []) {$clauses[] = [
                'key'     => $metaKeys['key'],
                'value'   => $slugs,
                'compare' => 'IN',
            ];
            }
        }

        if (array_key_exists('include', $metaWhere)) {$includeIds = InputSanitizer::sanitizeStringList($metaWhere['include'], 'include',$contextName);
            if ($includeIds !== []) {$clauses[] = [
                'key'     => $metaKeys['id'],
                'value'   => $includeIds,
                'compare' => 'IN',
            ];
            }
        }

        if (array_key_exists('exclude', $metaWhere)) {$excludeIds = InputSanitizer::sanitizeStringList($metaWhere['exclude'], 'exclude',$contextName);
            if ($excludeIds !== []) {$clauses[] = [
                'relation' => 'OR',
                [
                    'key'     => $metaKeys['id'],
                    'value'   => $excludeIds,
                    'compare' => 'NOT IN',
                ],
                [
                    'key'     => $metaKeys['id'],
                    'compare' => 'NOT EXISTS',
                ],
            ];
            }
        }

        return $clauses;
    }

    /**
     * Gộp an toàn các điều kiện meta_query mới vào $queryArgs của WP_Term_Query.
     *
     * @param array<string, mixed>       $queryArgs
     * @param list<array<string, mixed>> $clauses
     * @return array<string, mixed>
     */
    public static function mergeMetaQuery(array $queryArgs, array$clauses): array
    {
        if ($clauses === []) {
            return $queryArgs;
        }

        $newMetaQuery = array_merge(['relation' => 'AND'],$clauses);

        if (!empty($queryArgs['meta_query']) && is_array($queryArgs['meta_query'])) {$queryArgs['meta_query'] = [
            'relation' => 'AND',
            $queryArgs['meta_query'],$newMetaQuery,
        ];
        } else {
            $queryArgs['meta_query'] =$newMetaQuery;
        }

        return $queryArgs;
    }

    /**
     * Tìm term_id đầu tiên khớp với legacy ID trong wp_termmeta.
     *
     * @throws UserError
     */
    public static function lookupTermIdByLegacyId(
        string $taxonomy,
        string $metaKey,
        string $legacyId,
        string $enumLabel
    ): ?int {
        $termIds = get_terms([
            'taxonomy'               => $taxonomy,
            'hide_empty'             => false,
            'fields'                 => 'ids',
            'orderby'                => 'term_id',
            'order'                  => 'ASC',
            'update_term_meta_cache' => false,
            'meta_query'             => [
                [
                    'key'     => $metaKey,
                    'value'   => $legacyId,
                    'compare' => '=',
                ],
            ],
        ]);

        if (is_wp_error($termIds)) {
            error_log(
                sprintf(
                    '[Fitgear Custom Plugin] Lỗi get_terms khi tra cứu %s="%s" (%s): %s',
                    $enumLabel,$legacyId,
                    $taxonomy,$termIds->get_error_message()
                )
            );
            throw new UserError(sprintf('Không thể truy vấn %s theo %s.', $taxonomy,$enumLabel));
        }

        if (!is_array($termIds) || $termIds === []) {
            return null;
        }

        if (count($termIds) > 1) {
            error_log(
                sprintf(
                    '[Fitgear Custom Plugin] Cảnh báo trùng lặp %s="%s" trên taxonomy "%s" (term_ids: %s). Ưu tiên term_id đầu tiên.',
                    $metaKey,
                    $legacyId,$taxonomy,
                    implode(', ', array_map('intval', $termIds))
                )
            );
        }

        $matchedTermId = (int)$termIds[0];

        return $matchedTermId > 0 ?$matchedTermId : null;
    }
}