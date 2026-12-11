<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Category;

use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\AppContext;

final class NewCategoryIdTypeExtension
{
    private const string ENUM_KEY = 'LEGACY_NEW_CATEGORY_ID';
    private const string ENUM_VALUE = 'legacy_new_category_id';
    private const string META_KEY = 'fg_info_id';
    private const string TAXONOMY = 'category';

    public function register(): void
    {
        add_filter('graphql_CategoryIdType_values', $this->registerLegacyCategoryIdEnumValue(...), 10, 1);
        add_filter('graphql_pre_resolve_field', $this->preResolveCategoryRootQuery(...), 10, 7);
        add_filter('graphql_RootQuery_fields', $this->wrapCategoryRootQuery(...), 99, 1);
    }

    /**
     * Bổ sung giá trị LEGACY_NEW_CATEGORY_ID vào CategoryIdType.
     *
     * @param array<string, array<string, mixed>> $values
     * @return array<string, array<string, mixed>>
     */
    public function registerLegacyCategoryIdEnumValue(array $values): array
    {
        $values[self::ENUM_KEY] = [
            'value' => self::ENUM_VALUE,
            'description' => 'Tra cứu danh mục bài viết theo ID hệ thống cũ (ACF fg_info.id / term_meta fg_info_id).',
        ];

        return $values;
    }

    /**
     * Chặn và xử lý sớm RootQuery.category khi idType là LEGACY_NEW_CATEGORY_ID.
     *
     * @param array<string, mixed> $args
     */
    public function preResolveCategoryRootQuery(
        mixed $result,
        mixed $source,
        array $args,
        AppContext $context,
        ResolveInfo $info,
        string $typeName,
        string $fieldName
    ): mixed {
        if ($typeName !== 'RootQuery' || $fieldName !== 'category') {
            return $result;
        }

        $idType = $args['idType'] ?? null;
        if ($idType !== self::ENUM_VALUE && $idType !== self::ENUM_KEY) {
            return $result;
        }

        $rawLegacyId = isset($args['id']) ? trim((string) $args['id']) : '';
        if ($rawLegacyId === '') {
            return $result;
        }

        $termId = $this->findCategoryTermIdByLegacyId($rawLegacyId);
        if ($termId <= 0) {
            return $result;
        }

        return $context->get_loader('term')->load_deferred($termId);
    }

    /**
     * Bọc resolver của RootQuery.category để trả về null sạch nếu không tìm thấy legacy ID.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapCategoryRootQuery(array $fields): array
    {
        if (!isset($fields['category']['resolve']) || !is_callable($fields['category']['resolve'])) {
            return $fields;
        }

        $originalResolve = $fields['category']['resolve'];
        $self = $this;

        $fields['category']['resolve'] = static function (
            mixed $source,
            array $args,
            AppContext $context,
            ResolveInfo $info
        ) use ($originalResolve, $self): mixed {
            $idType = $args['idType'] ?? null;

            if ($idType === self::ENUM_VALUE || $idType === self::ENUM_KEY) {
                $rawLegacyId = isset($args['id']) ? trim((string) $args['id']) : '';
                if ($rawLegacyId === '') {
                    return null;
                }

                $termId = $self->findCategoryTermIdByLegacyId($rawLegacyId);
                if ($termId <= 0) {
                    return null;
                }

                $args['id'] = (string) $termId;
                $args['idType'] = 'database_id';
            }

            return $originalResolve($source, $args, $context, $info);
        };

        return $fields;
    }

    private function findCategoryTermIdByLegacyId(string $legacyId): int
    {
        global $wpdb;

        $termId = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT t.term_id
                 FROM {$wpdb->terms} t
                 INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                 INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
                 WHERE tt.taxonomy = %s
                   AND tm.meta_key = %s
                   AND TRIM(tm.meta_value) = %s
                 ORDER BY t.term_id ASC
                 LIMIT 1",
                self::TAXONOMY,
                self::META_KEY,
                $legacyId
            )
        );

        return $termId !== null ? (int) $termId : 0;
    }
}