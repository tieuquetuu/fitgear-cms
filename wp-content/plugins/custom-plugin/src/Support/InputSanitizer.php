<?php

declare(strict_types=1);

namespace Fitgear\Cms\Support;

use GraphQL\Error\UserError;

final class InputSanitizer
{
    /**
     * Chuẩn hóa trường Radio nhị phân ("0" hoặc "1").
     *
     * @throws UserError
     */
    public static function sanitizeBinaryRadio(mixed $value, string$fieldLabel): string
    {
        if ($value === null || $value === '') {
        return '';
    }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            $value = (string)$value;
        }

        if (is_string($value)) {
            $normalized = trim($value);
            if ($normalized === '0' || $normalized === '1') {
                return $normalized;
            }
        }

        throw new UserError(
            sprintf('Giá trị trường "%s" không hợp lệ. Chỉ chấp nhận "0" hoặc "1".', $fieldLabel)
        );
    }

    /**
     * Làm sạch và xác thực định dạng URL.
     *
     * @throws UserError
     */
    public static function sanitizeUrl(mixed $value, string$fieldLabel): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Giá trị URL của trường "%s" phải là chuỗi.', $fieldLabel));
        }

        $trimmed = trim((string)$value);
        if ($trimmed === '') {
            return '';
        }

        $sanitized = esc_url_raw($trimmed);
        if ($sanitized === '' ||  filter_var($sanitized, FILTER_VALIDATE_URL) === false) {
        throw new UserError(sprintf('Giá trị URL của trường "%s" không hợp lệ.', $fieldLabel));
    }

        return $sanitized;
    }

    /**
     * Làm sạch chuỗi văn bản một dòng.
     *
     * @throws UserError
     */
    public static function sanitizeText(mixed $value, string$fieldLabel): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Giá trị trường "%s" phải là chuỗi hợp lệ.', $fieldLabel));
        }

        return sanitize_text_field((string) $value);
    }

    /**
     * Làm sạch chuỗi văn bản nhiều dòng (textarea).
     *
     * @throws UserError
     */
    public static function sanitizeTextarea(mixed $value, string$fieldLabel): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Giá trị trường "%s" phải là chuỗi hợp lệ.', $fieldLabel));
        }

        return sanitize_textarea_field((string) $value);
    }

    /**
     * Làm sạch danh sách chuỗi đầu vào cho bộ lọc where, loại bỏ giá trị rỗng và trùng lặp.
     *
     * @return list<string>
     * @throws UserError
     */
    public static function sanitizeStringList(mixed $rawList, string $fieldName, string$contextName = 'where'): array
    {
        if ($rawList === null || $rawList === '') {
        return [];
    }

        if (!is_array($rawList)) {
            throw new UserError(
                sprintf('Tham số "%s" trong %s phải là một mảng chuỗi.', $fieldName,$contextName)
            );
        }

        $cleaned = [];
        foreach ($rawList as$item) {
            if ($item === null) {
                continue;
            }
            if (!is_scalar($item)) {
                throw new UserError(
                    sprintf('Phần tử trong mảng "%s" của %s không hợp lệ.', $fieldName,$contextName)
                );
            }
            $value = sanitize_text_field((string)$item);
            if ($value !== '') {
                $cleaned[] =$value;
            }
        }

        return array_values(array_unique($cleaned));
    }
}