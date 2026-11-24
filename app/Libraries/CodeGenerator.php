<?php

namespace App\Libraries;

/**
 * Builds the catalog codes BPDD derives from names instead of asking for them.
 *
 * A sub-sector code is the sector code plus the name, e.g. Social Development
 * ("SOC") + "Health" -> "soc-health", and "Health & Nutrition" ->
 * "soc-health-nutrition". Codes stay inside the 40-character column limit.
 */
final class CodeGenerator
{
    public const MAX_SUB_SECTOR_CODE_LENGTH = 40;

    public static function subSector(string $sectorCode, string $name): string
    {
        $sector = self::slug($sectorCode);
        $slug   = self::slug($name);

        if ($slug === '') {
            $slug = 'sub-sector';
        }

        $code = $sector !== '' ? $sector . '-' . $slug : $slug;
        $code = rtrim(substr($code, 0, self::MAX_SUB_SECTOR_CODE_LENGTH), '-');

        return $code !== '' ? $code : 'sub-sector';
    }

    /**
     * Lower-case, hyphen-separated form of a label ("Peñafrancia Health" ->
     * "penafrancia-health"). Anything that is not a letter or digit becomes a
     * single hyphen.
     */
    private static function slug(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        // Strip accents ("ñ" -> "n") so codes stay plain ASCII.
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($value, \Normalizer::FORM_D);
            if (is_string($normalized)) {
                $value = preg_replace('/\p{Mn}+/u', '', $normalized) ?? $normalized;
            }
        } elseif (function_exists('iconv')) {
            $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($transliterated !== false) {
                $value = $transliterated;
            }
        }

        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';

        return trim($value, '-');
    }
}
