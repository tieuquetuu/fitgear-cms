<?php

declare(strict_types=1);

namespace Fitgear\Cms\Support;

use GraphQL\Error\UserError;

final class InputSanitizer
{
    private const array TRUTHY_RADIO_VALUES = [
        '1',
        'true',
        'hiện',
        'hien',
        'có',
        'co',
        'còn hàng',
        'con hang',
        'nổi bật',
        'noi bat',
        'mặc định',
        'mac dinh',
    ];

    private const array FALSY_RADIO_VALUES = [
        '0',
        'false',
        'ẩn',
        'an',
        'không',
        'khong',
        'hết hàng',
        'het hang',
    ];

    public static function sanitizeText(mixed $value, string $fieldLabel = ''): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Trường "%s" phải là chuỗi ký tự hợp lệ.', $fieldLabel ?: 'text'));
        }

        return sanitize_text_field(trim((string) $value));
    }

    public static function sanitizeTextarea(mixed $value, string $fieldLabel = ''): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Trường "%s" phải là văn bản hợp lệ.', $fieldLabel ?: 'textarea'));
        }

        return sanitize_textarea_field(trim((string) $value));
    }

    public static function sanitizeHtml(mixed $value, string $fieldLabel = ''): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Trường "%s" phải là nội dung HTML hợp lệ.', $fieldLabel ?: 'html'));
        }

        return wp_kses_post(trim((string) $value));
    }

    public static function sanitizeUrl(mixed $value, string $fieldLabel = ''): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Trường "%s" phải là đường dẫn URL hợp lệ.', $fieldLabel ?: 'url'));
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        $sanitized = esc_url_raw($raw, ['http', 'https']);
        if ($sanitized === '' || filter_var($sanitized, FILTER_VALIDATE_URL) === false) {
            throw new UserError(sprintf(
                'Giá trị URL "%s" ở trường "%s" không hợp lệ (chỉ chấp nhận http/https).',
                $raw,
                $fieldLabel ?: 'url'
            ));
        }

        return $sanitized;
    }

    public static function sanitizeHexColor(mixed $value, string $fieldLabel = ''): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Trường "%s" phải là mã màu hex hợp lệ.', $fieldLabel ?: 'color'));
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return '';
        }

        if (!str_starts_with($raw, '#')) {
            $raw = '#' . $raw;
        }

        $normalized = sanitize_hex_color($raw);
        if ($normalized === null || $normalized === '') {
            throw new UserError(sprintf(
                'Mã màu "%s" ở trường "%s" không hợp lệ (định dạng chuẩn: #RGB hoặc #RRGGBB).',
                (string) $value,
                $fieldLabel ?: 'color'
            ));
        }

        return strtolower($normalized);
    }

    public static function sanitizeBinaryRadio(mixed $value, string $fieldLabel = ''): string
    {
        if ($value === null || $value === '') {
            return '0';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            if ((int) $value === 1) {
                return '1';
            }
            if ((int) $value === 0) {
                return '0';
            }
        }

        if (is_scalar($value)) {
            $normalized = mb_strtolower(trim((string) $value), 'UTF-8');
            if (in_array($normalized, self::TRUTHY_RADIO_VALUES, true)) {
                return '1';
            }
            if (in_array($normalized, self::FALSY_RADIO_VALUES, true)) {
                return '0';
            }
        }

        throw new UserError(sprintf(
            'Trường "%s" chỉ chấp nhận giá trị nhị phân ("0" hoặc "1").',
            $fieldLabel ?: 'radio'
        ));
    }

    public static function sanitizeInt(mixed $value, string $fieldLabel = '', bool $allowNegative = false): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value) || !is_numeric($value)) {
            throw new UserError(sprintf('Trường "%s" phải là số nguyên hợp lệ.', $fieldLabel ?: 'int'));
        }

        $intValue = (int) $value;
        if ((float) $value !== (float) $intValue) {
            throw new UserError(sprintf('Trường "%s" không được chứa phần thập phân.', $fieldLabel ?: 'int'));
        }

        if (!$allowNegative && $intValue < 0) {
            throw new UserError(sprintf('Trường "%s" không được nhỏ hơn 0.', $fieldLabel ?: 'int'));
        }

        return $intValue;
    }

    public static function sanitizeFloat(mixed $value, string $fieldLabel = '', bool $allowNegative = false): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value) || !is_numeric($value)) {
            throw new UserError(sprintf('Trường "%s" phải là số hợp lệ.', $fieldLabel ?: 'float'));
        }

        $floatValue = (float) $value;
        if (!is_finite($floatValue)) {
            throw new UserError(sprintf('Giá trị số ở trường "%s" không hợp lệ.', $fieldLabel ?: 'float'));
        }

        if (!$allowNegative && $floatValue < 0.0) {
            throw new UserError(sprintf('Trường "%s" không được nhỏ hơn 0.', $fieldLabel ?: 'float'));
        }

        return $floatValue;
    }

    public static function sanitizeBool(mixed $value, string $fieldLabel = ''): bool
    {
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
            if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
                return true;
            }
            if (in_array($normalized, ['0', 'false', 'no', 'off', ''], true)) {
                return false;
            }
        }

        throw new UserError(sprintf('Trường "%s" phải là kiểu Boolean (true/false).', $fieldLabel ?: 'bool'));
    }

    /**
     * @param array<int, string> $allowedValues
     */
    public static function sanitizeEnum(
        mixed $value,
        array $allowedValues,
        string $fieldLabel = '',
        bool $allowEmpty = false
    ): string {
        if ($value === null) {
            if ($allowEmpty) {
                return '';
            }
            throw new UserError(sprintf('Trường "%s" không được để trống.', $fieldLabel ?: 'enum'));
        }

        if (!is_scalar($value)) {
            throw new UserError(sprintf('Trường "%s" phải là chuỗi giá trị hợp lệ.', $fieldLabel ?: 'enum'));
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' && $allowEmpty) {
            return '';
        }

        if (!in_array($trimmed, $allowedValues, true)) {
            throw new UserError(sprintf(
                'Giá trị "%s" của trường "%s" không hợp lệ. Các giá trị cho phép: %s.',
                $trimmed,
                $fieldLabel ?: 'enum',
                implode(', ', $allowedValues)
            ));
        }

        return $trimmed;
    }

    /**
     * @return array<int, string>
     */
    public static function sanitizeStringList(mixed $values, string $fieldLabel = ''): array
    {
        if ($values === null) {
            return [];
        }

        if (!is_array($values)) {
            $values = [$values];
        }

        $result = [];
        foreach ($values as $item) {
            $sanitized = self::sanitizeText($item, $fieldLabel);
            if ($sanitized !== '') {
                $result[] = $sanitized;
            }
        }

        return array_values(array_unique($result));
    }

    /**
     * @return array<int, int>
     */
    public static function sanitizeIntList(mixed $values, string $fieldLabel = '', bool $allowNegative = false): array
    {
        if ($values === null) {
            return [];
        }

        if (!is_array($values)) {
            $values = [$values];
        }

        $result = [];
        foreach ($values as $item) {
            $sanitized = self::sanitizeInt($item, $fieldLabel, $allowNegative);
            if ($sanitized !== null) {
                $result[] = $sanitized;
            }
        }

        return array_values(array_unique($result));
    }
}