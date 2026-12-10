<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Product;

use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\AppContext;

final class ProductIdTypeExtension
{
    private const string ENUM_KEY = 'LEGACY_PRODUCT_ID';
    private const string ENUM_VALUE = 'legacy_product_id';
    private const string META_KEY = 'fg_info_id';

    public function register(): void
    {
        add_filter('graphql_ProductIdTypeEnum_values', $this->registerLegacyProductIdEnumValue(...), 20, 1);
        add_filter('graphql_RootQuery_fields', $this->wrapProductRootQuery(...), 20, 1);
    }

    /**
     * Bổ sung giá trị LEGACY_PRODUCT_ID vào ProductIdTypeEnum.
     *
     * @param array<string, array<string, mixed>> $values
     * @return array<string, array<string, mixed>>
     */
    public function registerLegacyProductIdEnumValue(array $values): array
    {
        $values[self::ENUM_KEY] = [
            'value' => self::ENUM_VALUE,
            'description' => 'Tra cứu sản phẩm theo ID hệ thống cũ (ACF fg_info.id / post_meta fg_info_id).',
        ];

        return $values;
    }

    /**
     * Bọc resolver của RootQuery.product để hỗ trợ truy vấn với idType: LEGACY_PRODUCT_ID.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapProductRootQuery(array $fields): array
    {
        if (!isset($fields['product']['resolve']) || !is_callable($fields['product']['resolve'])) {
            return $fields;
        }

        $originalResolve = $fields['product']['resolve'];
        $self = $this;

        $fields['product']['resolve'] = static function (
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

                $postId = $self->findProductIdByLegacyId($rawLegacyId);
                if ($postId <= 0) {
                    return null;
                }

                $args['id'] = (string) $postId;
                $args['idType'] = 'database_id';
            }

            return $originalResolve($source, $args, $context, $info);
        };

        return $fields;
    }

    private function findProductIdByLegacyId(string $legacyId): int
    {
        global $wpdb;

        $postId = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT p.ID
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                 WHERE p.post_type = %s
                   AND p.post_status NOT IN ('trash', 'auto-draft', 'inherit')
                   AND pm.meta_key = %s
                   AND pm.meta_value = %s
                 ORDER BY p.ID ASC
                 LIMIT 1",
                'product',
                self::META_KEY,
                $legacyId
            )
        );

        return $postId !== null ? (int) $postId : 0;
    }
}