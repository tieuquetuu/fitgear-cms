<?php

declare(strict_types=1);

namespace Fitgear\Cms\GraphQL\TukiItem;

use Fitgear\Cms\Support\PostGraphqlHelper;
use GraphQL\Error\UserError;

final class TukiItemIdTypeExtension
{
    private const string POST_TYPE = TukiItemMutationExtension::POST_TYPE;
    private const string META_KEY_MA_HANG = TukiItemMutationExtension::META_KEY_MA_HANG;
    private const string ENUM_KEY = 'MA_HANG';
    private const string ENUM_VALUE = 'ma_hang';

    public function register(): void
    {
        add_filter('graphql_TukiItemIdType_values', $this->registerEnumValue(...), 10, 1);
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
            'description' => 'Tra cứu mã hàng kho theo mã Tuki (fitgearTukiItemMeta.info.maHang / fg_tuki_info_ma_hang)',
        ];

        return $values;
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    public function wrapRootQueryResolver(array $fields): array
    {
        foreach (['tukiItem', 'tukiitem'] as $fieldName) {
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

                return $this->resolveByMaHang($args, $context);
            };
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $args
     * @throws UserError
     */
    private function resolveByMaHang(array $args, mixed $context): mixed
    {
        if (!isset($args['id']) || !is_scalar($args['id'])) {
            throw new UserError(
                sprintf('Tham số "id" bắt buộc phải là chuỗi hợp lệ khi dùng idType: %s.', self::ENUM_KEY)
            );
        }

        $maHang = sanitize_text_field(trim((string) $args['id']));
        if ($maHang === '') {
            return null;
        }

        try {
            $matchedPostId = PostGraphqlHelper::lookupPostIdByUniqueMeta(
                self::POST_TYPE,
                self::META_KEY_MA_HANG,
                $maHang,
                self::ENUM_KEY
            );

            if ($matchedPostId === null) {
                return null;
            }

            return $context->get_loader('post')->load_deferred($matchedPostId);
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            error_log(
                sprintf(
                    '[Fitgear Custom Plugin] Ngoại lệ khi phân giải %s="%s": %s',
                    self::ENUM_KEY,
                    $maHang,
                    $e->getMessage()
                )
            );
            throw new UserError(
                sprintf('Đã xảy ra lỗi hệ thống khi tìm kiếm mã hàng kho theo %s.', self::ENUM_KEY)
            );
        }
    }
}