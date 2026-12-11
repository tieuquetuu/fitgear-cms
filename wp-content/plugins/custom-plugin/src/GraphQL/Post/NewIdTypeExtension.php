<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\Post;

use Fitgear\Cms\Support\PostGraphqlHelper;
use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\AppContext;

final class NewIdTypeExtension
{
    private const string ENUM_KEY = 'LEGACY_NEW_ID';
    private const string ENUM_VALUE = 'legacy_new_id';
    private const string META_KEY = 'fg_info_id';
    private const string POST_TYPE = 'post';

    public function register(): void
    {
        add_filter('graphql_PostIdType_values', $this->registerLegacyNewIdEnumValue(...), 10, 1);
        add_filter('graphql_pre_resolve_field', $this->preResolvePostRootQuery(...), 10, 7);
        add_filter('graphql_RootQuery_fields', $this->wrapPostRootQuery(...), 99, 1);
    }

    /**
     * Bổ sung giá trị LEGACY_NEW_ID vào PostIdType.
     *
     * @param array<string, array<string, mixed>> $values
     * @return array<string, array<string, mixed>>
     */
    public function registerLegacyNewIdEnumValue(array $values): array
    {
        $values[self::ENUM_KEY] = [
            'value' => self::ENUM_VALUE,
            'description' => 'Tra cứu bài viết/tin tức theo ID hệ thống cũ (ACF fg_info.id / post_meta fg_info_id).',
        ];

        return $values;
    }

    /**
     * Chặn và xử lý sớm RootQuery.post khi idType là LEGACY_NEW_ID.
     *
     * @param array<string, mixed> $args
     */
    public function preResolvePostRootQuery(
        mixed $result,
        mixed $source,
        array $args,
        AppContext $context,
        ResolveInfo $info,
        string $typeName,
        string $fieldName
    ): mixed {
        if ($typeName !== 'RootQuery' || $fieldName !== 'post') {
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

        $postId = PostGraphqlHelper::lookupPostIdByUniqueMeta(
            self::POST_TYPE,
            self::META_KEY,
            $rawLegacyId,
            self::ENUM_KEY
        );

        if ($postId === null || $postId <= 0) {
            return $result;
        }

        return $context->get_loader('post')->load_deferred($postId);
    }

    /**
     * Bọc resolver của RootQuery.post để trả về null sạch nếu không tìm thấy legacy ID.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapPostRootQuery(array $fields): array
    {
        if (!isset($fields['post']['resolve']) || !is_callable($fields['post']['resolve'])) {
            return $fields;
        }

        $originalResolve = $fields['post']['resolve'];

        $fields['post']['resolve'] = static function (
            mixed $source,
            array $args,
            AppContext $context,
            ResolveInfo $info
        ) use ($originalResolve): mixed {
            $idType = $args['idType'] ?? null;

            if ($idType === self::ENUM_VALUE || $idType === self::ENUM_KEY) {
                $rawLegacyId = isset($args['id']) ? trim((string) $args['id']) : '';
                if ($rawLegacyId === '') {
                    return null;
                }

                $postId = PostGraphqlHelper::lookupPostIdByUniqueMeta(
                    self::POST_TYPE,
                    self::META_KEY,
                    $rawLegacyId,
                    self::ENUM_KEY
                );

                if ($postId === null || $postId <= 0) {
                    return null;
                }

                $args['id'] = (string) $postId;
                $args['idType'] = 'database_id';
            }

            return $originalResolve($source, $args, $context, $info);
        };

        return $fields;
    }
}