<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\ProductBrand;

use Fitgear\Cms\Support\TermGraphqlHelper;
use GraphQL\Error\UserError;

final class BrandIdTypeExtension
{
    private const string TAXONOMY = 'product_brand';
    private const string META_KEY_LEGACY_ID = 'fg_info_id';
    private const string ENUM_KEY = 'LEGACY_BRAND_ID';
    private const string ENUM_VALUE = 'legacy_brand_id';

    public function register(): void
    {
        add_filter('graphql_ProductBrandIdType_values', $this->registerEnumValue(...), 10, 1);
        add_filter('graphql_RootQuery_fields', $this->wrapRootQueryResolver(...), 99, 1);
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    public function registerEnumValue(array $values): array
    {
        $values[self::ENUM_KEY] = [
            'value'       => self::ENUM_VALUE,
            'description' => 'Tra cứu thương hiệu theo ID hệ thống cũ (fitgearLegacyProductBrandMeta.info.id / fg_info_id)',
        ];

        return $values;
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapRootQueryResolver(array $fields): array
    {
        foreach (['productBrand', 'productbrand'] as $fieldName) {
            if (!isset($fields[$fieldName]['resolve']) || !is_callable($fields[$fieldName]['resolve'])) {
                continue;
            }

            $originalResolver = $fields[$fieldName]['resolve'];

            $fields[$fieldName]['resolve'] = function (
                mixed $source,
                array $args,
                mixed $context,
                mixed $info
            ) use ($originalResolver): mixed {
                $rawIdType = isset($args['idType']) ? strtolower(trim((string) $args['idType'])) : '';

                if ($rawIdType !== self::ENUM_VALUE) {
                    return $originalResolver($source, $args, $context, $info);
                }

                return $this->resolveByLegacyId($args, $context);
            };
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $args
     * @throws UserError
     */
    private function resolveByLegacyId(array $args, mixed $context): mixed
    {
        if (!isset($args['id']) || !is_scalar($args['id'])) {
            throw new UserError(
                sprintf('Tham số "id" bắt buộc phải là chuỗi hoặc số hợp lệ khi dùng idType: %s.', self::ENUM_KEY)
            );
        }

        $legacyId = sanitize_text_field(trim((string) $args['id']));
        if ($legacyId === '') {
            return null;
        }

        try {
            $matchedTermId = TermGraphqlHelper::lookupTermIdByLegacyId(
                self::TAXONOMY,
                self::META_KEY_LEGACY_ID,
                $legacyId,
                self::ENUM_KEY
            );

            if ($matchedTermId === null) {
                return null;
            }

            return $context->get_loader('term')->load_deferred($matchedTermId);
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(
                sprintf(
                    '[Fitgear Custom Plugin] Ngoại lệ khi phân giải %s="%s": %s',
                    self::ENUM_KEY,
                    $legacyId,
                    $e->getMessage()
                )
            );
            throw new UserError(
                sprintf('Đã xảy ra lỗi hệ thống khi tìm kiếm thương hiệu theo %s.', self::ENUM_KEY)
            );
        }
    }
}