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
    public static function sanitizeBinaryRadio(mixed $value, string $fieldLabel): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            $value = (string) $value;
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
    public static function sanitizeUrl(mixed $value, string $fieldLabel): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Giá trị URL của trường "%s" phải là chuỗi.', $fieldLabel));
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        $sanitized = esc_url_raw($trimmed);
        if ($sanitized === '' || filter_var($sanitized, FILTER_VALIDATE_URL) === false) {
            throw new UserError(sprintf('Giá trị URL của trường "%s" không hợp lệ.', $fieldLabel));
        }

        return $sanitized;
    }

    /**
     * Làm sạch chuỗi văn bản một dòng.
     *
     * @throws UserError
     */
    public static function sanitizeText(mixed $value, string $fieldLabel): string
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
    public static function sanitizeTextarea(mixed $value, string $fieldLabel): string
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
     * Xác thực và chuẩn hóa giá trị số nguyên.
     *
     * @throws UserError
     */
    public static function sanitizeInt(mixed $value, string $fieldLabel, bool $allowNegative = false): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value) || !is_scalar($value)) {
            throw new UserError(sprintf('Giá trị trường "%s" phải là số nguyên hợp lệ.', $fieldLabel));
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        $validated = filter_var($trimmed, FILTER_VALIDATE_INT);
        if ($validated === false) {
            throw new UserError(sprintf('Giá trị trường "%s" phải là số nguyên hợp lệ.', $fieldLabel));
        }

        if (!$allowNegative && $validated < 0) {
            throw new UserError(sprintf('Giá trị trường "%s" không được nhỏ hơn 0.', $fieldLabel));
        }

        return $validated;
    }

    /**
     * Xác thực và chuẩn hóa giá trị số thực (giá bán, đơn giá).
     *
     * @throws UserError
     */
    public static function sanitizeFloat(mixed $value, string $fieldLabel, bool $allowNegative = false): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value) || !is_scalar($value)) {
            throw new UserError(sprintf('Giá trị trường "%s" phải là số hợp lệ.', $fieldLabel));
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        if (!is_numeric($trimmed)) {
            throw new UserError(sprintf('Giá trị trường "%s" phải là số hợp lệ.', $fieldLabel));
        }

        $number = (float) $trimmed;
        if (!is_finite($number)) {
            throw new UserError(sprintf('Giá trị trường "%s" không hợp lệ.', $fieldLabel));
        }

        if (!$allowNegative && $number < 0.0) {
            throw new UserError(sprintf('Giá trị trường "%s" không được nhỏ hơn 0.', $fieldLabel));
        }

        return $number;
    }

    /**
     * Chuẩn hóa giá trị Boolean (ACF true_false).
     *
     * @throws UserError
     */
    public static function sanitizeBool(mixed $value, string $fieldLabel): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            if ($value === 1) {
                return true;
            }
            if ($value === 0) {
                return false;
            }
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['1', 'true', 'yes'], true)) {
                return true;
            }
            if (in_array($normalized, ['0', 'false', 'no'], true)) {
                return false;
            }
        }

        throw new UserError(sprintf('Giá trị trường "%s" phải là kiểu boolean (true/false).', $fieldLabel));
    }

    /**
     * Xác thực chuỗi nằm trong danh sách giá trị cho phép.
     *
     * @param list<string> $allowedValues
     * @throws UserError
     */
    public static function sanitizeEnum(mixed $value, array $allowedValues, string $fieldLabel): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Giá trị trường "%s" phải là chuỗi hợp lệ.', $fieldLabel));
        }

        $normalized = sanitize_text_field(trim((string) $value));
        if ($normalized === '') {
            return '';
        }

        if (!in_array($normalized, $allowedValues, true)) {
            throw new UserError(
                sprintf(
                    'Giá trị "%s" của trường "%s" không hợp lệ. Các giá trị chấp nhận: %s.',
                    $normalized,
                    $fieldLabel,
                    implode(', ', $allowedValues)
                )
            );
        }

        return $normalized;
    }

    /**
     * Làm sạch danh sách chuỗi đầu vào cho bộ lọc where, loại bỏ giá trị rỗng và trùng lặp.
     *
     * @return list<string>
     * @throws UserError
     */
    public static function sanitizeStringList(mixed $rawList, string $fieldName, string $contextName = 'where'): array
    {
        if ($rawList === null || $rawList === '') {
            return [];
        }

        if (!is_array($rawList)) {
            throw new UserError(
                sprintf('Tham số "%s" trong %s phải là một mảng chuỗi.', $fieldName, $contextName)
            );
        }

        $cleaned = [];
        foreach ($rawList as $item) {
            if ($item === null) {
                continue;
            }
            if (!is_scalar($item)) {
                throw new UserError(
                    sprintf('Phần tử trong mảng "%s" của %s không hợp lệ.', $fieldName, $contextName)
                );
            }
            $value = sanitize_text_field((string) $item);
            if ($value !== '') {
                $cleaned[] = $value;
            }
        }

        return array_values(array_unique($cleaned));
    }

    /**
     * Làm sạch danh sách số nguyên đầu vào cho bộ lọc where, loại bỏ phần tử null và trùng lặp.
     *
     * @return list<int>
     * @throws UserError
     */
    public static function sanitizeIntList(
        mixed $rawList,
        string $fieldName,
        string $contextName = 'where',
        bool $allowNegative = false
    ): array {
        if ($rawList === null || $rawList === '') {
            return [];
        }

        if (!is_array($rawList)) {
            throw new UserError(
                sprintf('Tham số "%s" trong %s phải là một mảng số nguyên.', $fieldName, $contextName)
            );
        }

        $cleaned = [];
        foreach ($rawList as $item) {
            if ($item === null || $item === '') {
                continue;
            }
            $parsed = self::sanitizeInt($item, sprintf('%s.%s', $contextName, $fieldName), $allowNegative);
            if ($parsed !== null) {
                $cleaned[] = $parsed;
            }
        }

        return array_values(array_unique($cleaned));
    }
}