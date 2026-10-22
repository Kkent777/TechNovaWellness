<?php
declare(strict_types=1);

namespace App\Service;

/** Carry only list filters through fixed internal navigation destinations. */
class PageContext
{
    /** Never accept URLs or nested input as navigation context. */
    public static function query(array $params): array
    {
        $safe = [];
        foreach (['q', 'status', 'page', 'stock'] as $key) {
            $value = $params[$key] ?? null;
            if (!is_string($value) && !is_int($value)) {
                continue;
            }
            $value = (string)$value;
            if ($value === '' || strlen($value) > 200) {
                continue;
            }
            if ($key === 'page' && !preg_match('/^[1-9][0-9]{0,5}$/D', $value)) {
                continue;
            }
            $safe[$key] = $value;
        }

        return $safe;
    }

    /** RFC3986 encoding keeps separators and HTML out of the generated URL. */
    public static function suffix(array $params): string
    {
        $query = self::query($params);

        return $query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '';
    }
}
