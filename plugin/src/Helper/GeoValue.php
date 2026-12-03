<?php

/**
 * @package     Colorpack.Plugin
 * @subpackage  Fields.Colorpackgeo
 *
 * @copyright   (C) 2026 COLORPACK CREATION CO., LTD. <https://colorpack.co.th/>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Colorpack\Plugin\Fields\Colorpackgeo\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or \defined('COLORPACKGEO_TEST') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The stored value of an address field — parse, clean, check and format.
 *
 * Stored as JSON (schema version 1):
 *
 *   {
 *     "v": 1,
 *     "country": {"c": "TH", "n": "Thailand", "l": "ประเทศไทย"},
 *     "levels": [
 *       {"c": "10",     "n": "Bangkok",                    "l": "กรุงเทพมหานคร"},
 *       {"c": "1001",   "n": "Phra Nakhon",                "l": "พระนคร",          "x": "เขต"},
 *       {"c": "100101", "n": "Phra Borom Maha Ratchawang", "l": "พระบรมมหาราชวัง", "x": "แขวง"}
 *     ],
 *     "postcode": "10200",
 *     "line": "99/1 ถนนหน้าพระลาน"
 *   }
 *
 * - "c" is a stable code (ISO 3166-1/-2, DOPA, …) — use it for logic, filters and joins.
 * - "n" / "l" / "x" are a snapshot of the international name, local name and local prefix,
 *   so the address still displays correctly if the data set changes later.
 * - A level without "c" is free text (the data has no list for that level).
 *
 * Pure PHP, no Joomla classes.
 *
 * @since  1.0.0
 */
final class GeoValue
{
    public const SCHEMA = 1;

    public const MAX_LEVELS = 6;

    /** Countries written largest-unit-first when shown in local script. */
    private const BIG_FIRST = ['CN', 'JP', 'KR', 'KP', 'TW', 'HK', 'MO', 'HU'];

    /** Countries whose local-script addresses are separated by spaces, not commas. */
    private const SPACE_SEPARATED = ['TH', 'LA', 'KH', 'MM'];

    /**
     * Parse any stored/submitted value into a clean array, or null when empty.
     * A non-JSON string (e.g. the old value of a plain text field) is kept as the address line.
     *
     * @param   mixed  $raw
     */
    public static function decode($raw): ?array
    {
        if ($raw instanceof \stdClass) {
            $raw = json_decode(json_encode($raw), true);
        }

        if (\is_string($raw)) {
            $raw = trim($raw);

            if ($raw === '') {
                return null;
            }

            $json = json_decode($raw, true);
            $raw  = \is_array($json) ? $json : ['line' => $raw];
        }

        if (!\is_array($raw)) {
            return null;
        }

        $v = self::normalise($raw);

        return self::isEmpty($v) ? null : $v;
    }

    /** Clean every part of a value array. Never throws. */
    public static function normalise(array $raw): array
    {
        $country = null;

        if (isset($raw['country']) && \is_array($raw['country'])) {
            $cc = strtoupper(self::text($raw['country']['c'] ?? '', 2));

            if (preg_match('/^[A-Z]{2}$/', $cc)) {
                $country = self::compact([
                    'c' => $cc,
                    'n' => self::text($raw['country']['n'] ?? '') ?: $cc,
                    'l' => self::text($raw['country']['l'] ?? ''),
                ]);
            }
        }

        $levels = [];

        foreach (\array_slice((array) ($raw['levels'] ?? []), 0, self::MAX_LEVELS) as $level) {
            if (!\is_array($level)) {
                continue;
            }

            $code = self::text($level['c'] ?? '', 40);
            $name = self::text($level['n'] ?? '');

            if ($code !== '' && !GeoData::isCode($code)) {
                $code = '';
            }

            if ($code === '' && $name === '') {
                break; // a gap ends the chain — nothing after it can be trusted
            }

            $levels[] = self::compact([
                'c' => $code,
                'n' => $name !== '' ? $name : $code,
                'l' => self::text($level['l'] ?? ''),
                'x' => self::text($level['x'] ?? '', 40),
            ]);
        }

        return [
            'v'        => self::SCHEMA,
            'country'  => $country,
            'levels'   => $country ? $levels : [],
            'postcode' => strtoupper(preg_replace('/[^A-Za-z0-9 -]/', '', self::text($raw['postcode'] ?? '', 16)) ?? ''),
            'line'     => self::text($raw['line'] ?? '', 255),
        ];
    }

    public static function isEmpty(?array $v): bool
    {
        return !$v || (empty($v['country']) && ($v['line'] ?? '') === '' && ($v['postcode'] ?? '') === '');
    }

    public static function encode(?array $v): string
    {
        if (self::isEmpty($v)) {
            return '';
        }

        $out = ['v' => self::SCHEMA, 'country' => $v['country'], 'levels' => $v['levels']];

        if ($v['postcode'] !== '') {
            $out['postcode'] = $v['postcode'];
        }

        if ($v['line'] !== '') {
            $out['line'] = $v['line'];
        }

        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Replace the name snapshot of every coded level with the names from the data set,
     * so a tampered request cannot store a fake name under a real code.
     */
    public static function canonicalise(array $v, GeoData $data): array
    {
        if (empty($v['country'])) {
            return $v;
        }

        $cc = $v['country']['c'];

        if ($country = $data->country($cc)) {
            $v['country'] = self::compact(['c' => $cc, 'n' => (string) $country['n'], 'l' => (string) ($country['l'] ?? '')]);
        }

        $parent = null;

        foreach ($v['levels'] as $i => $level) {
            if (($level['c'] ?? '') === '') {
                break;
            }

            $items = $data->children($cc, $parent);
            $item  = $items[$level['c']] ?? null;

            if (!$item) {
                break;
            }

            $v['levels'][$i] = self::compact([
                'c' => (string) $item['c'],
                'n' => (string) $item['n'],
                'l' => (string) ($item['l'] ?? ''),
                'x' => (string) ($item['x'] ?? ''),
            ]);
            $parent = (string) $item['c'];
        }

        return $v;
    }

    /**
     * Check a value against the field rules. Returns null when valid, otherwise
     * [language key, ...sprintf args].
     *
     * Options: countries (string[]), levels (int, max depth), min_levels (int),
     *          freetext (bool), strict (bool), postcode_required (bool)
     */
    public static function check(array $v, GeoData $data, array $o = []): ?array
    {
        $allowed  = array_filter((array) ($o['countries'] ?? []));
        $maxDepth = max(1, (int) ($o['levels'] ?? 3));
        $minDepth = max(0, (int) ($o['min_levels'] ?? 0));
        $freetext = !empty($o['freetext']);
        $strict   = !empty($o['strict']) && $data->isLocal();

        if (empty($v['country'])) {
            return ($minDepth > 0 || ($v['line'] ?? '') !== '' || ($v['postcode'] ?? '') !== '')
                ? ['PLG_FIELDS_COLORPACKGEO_ERR_COUNTRY'] : null;
        }

        $cc = $v['country']['c'];

        if ($allowed && !\in_array($cc, $allowed, true)) {
            return ['PLG_FIELDS_COLORPACKGEO_ERR_COUNTRY_NOT_ALLOWED', $cc];
        }

        if ($strict && !$data->country($cc)) {
            return ['PLG_FIELDS_COLORPACKGEO_ERR_UNKNOWN', $cc];
        }

        if (\count($v['levels']) > $maxDepth) {
            return ['PLG_FIELDS_COLORPACKGEO_ERR_TOO_DEEP', $maxDepth];
        }

        // Walk the chain: coded levels must exist under their parent; free text only where no list exists.
        $parent   = null;
        $dataEnds = !$strict;  // without local data we cannot know where lists end
        $lastItem = null;

        foreach ($v['levels'] as $i => $level) {
            $coded = ($level['c'] ?? '') !== '';

            if ($strict && !$dataEnds) {
                $items = ($i === 0 || ($lastItem && !empty($lastItem['k']))) ? $data->children($cc, $parent) : null;

                if ($items === null || $items === []) {
                    $dataEnds = true;
                } elseif (!$coded) {
                    return ['PLG_FIELDS_COLORPACKGEO_ERR_PICK', $i + 1];
                } elseif (!isset($items[$level['c']])) {
                    return ['PLG_FIELDS_COLORPACKGEO_ERR_UNKNOWN', $level['n']];
                } else {
                    $lastItem = $items[$level['c']];
                    $parent   = $level['c'];
                    continue;
                }
            }

            if (!$coded && !$freetext) {
                return ['PLG_FIELDS_COLORPACKGEO_ERR_PICK', $i + 1];
            }

            if ($coded && $strict && $dataEnds) {
                return ['PLG_FIELDS_COLORPACKGEO_ERR_UNKNOWN', $level['n']];
            }
        }

        // Required depth: only as deep as is actually possible for this place.
        $depth = \count($v['levels']);

        if ($depth < min($minDepth, $maxDepth)) {
            $canGoDeeper = $freetext
                || !$strict
                || ($depth === 0 ? (bool) $data->children($cc, null) : ($lastItem && !empty($lastItem['k']) && !$dataEnds));

            if ($canGoDeeper) {
                return ['PLG_FIELDS_COLORPACKGEO_ERR_INCOMPLETE', min($minDepth, $maxDepth)];
            }
        }

        if ($v['postcode'] === '' && !empty($o['postcode_required'])) {
            return ['PLG_FIELDS_COLORPACKGEO_ERR_POSTCODE'];
        }

        if ($v['postcode'] !== '') {
            $rule = (string) ($data->country($cc)['pr'] ?? '');

            if ($rule !== '' && @preg_match('~' . str_replace('~', '\~', $rule) . '~u', '') !== false
                && !preg_match('~' . str_replace('~', '\~', $rule) . '~u', $v['postcode'])) {
                return ['PLG_FIELDS_COLORPACKGEO_ERR_POSTCODE_FORMAT', $v['postcode']];
            }
        }

        return null;
    }

    /**
     * Display parts in reading order (each part is plain text — escape before output).
     *
     * Options: mode (auto|local|international), lang (e.g. th-TH),
     *          country (bool, default true), postcode (bool, default true), line (bool, default true)
     *
     * @param   mixed  $raw
     *
     * @return  string[]
     */
    public static function parts($raw, array $o = []): array
    {
        $v = \is_array($raw) && isset($raw['v']) ? $raw : self::decode($raw);

        if (!$v) {
            return [];
        }

        $cc    = $v['country']['c'] ?? '';
        $local = self::useLocal($cc, $o);
        $name  = static function (array $p) use ($local): string {
            if ($local && ($p['l'] ?? '') !== '') {
                return ($p['x'] ?? '') . $p['l'];
            }

            return (string) ($p['n'] ?? '');
        };

        $areas = array_values(array_filter(array_map($name, $v['levels'])));
        $big   = $local && \in_array($cc, self::BIG_FIRST, true);
        $parts = [];

        if (($o['line'] ?? true) && $v['line'] !== '') {
            $parts[] = $v['line'];
        }

        $areas = $big ? $areas : array_reverse($areas);

        if ($big) {
            array_unshift($parts, ...$areas);
        } else {
            array_push($parts, ...$areas);
        }

        if (($o['country'] ?? true) && $v['country']) {
            $country = $name($v['country']);
            $big ? array_unshift($parts, $country) : array_push($parts, $country);
        }

        // Postcode goes before the country in small-first addresses, first in big-first ones.
        if (($o['postcode'] ?? true) && $v['postcode'] !== '') {
            if ($big) {
                array_unshift($parts, $v['postcode']);
            } elseif (($o['country'] ?? true) && $v['country']) {
                array_splice($parts, -1, 0, [$v['postcode']]);
            } else {
                $parts[] = $v['postcode'];
            }
        }

        return $parts;
    }

    /**
     * One-line text, e.g. "แขวงพระบรมมหาราชวัง เขตพระนคร กรุงเทพมหานคร 10200"
     * or "Phra Borom Maha Ratchawang, Phra Nakhon, Bangkok, 10200, Thailand".
     *
     * @param   mixed  $raw
     */
    public static function format($raw, array $o = []): string
    {
        $v = \is_array($raw) && isset($raw['v']) ? $raw : self::decode($raw);

        if (!$v) {
            return '';
        }

        $cc  = $v['country']['c'] ?? '';
        $sep = $o['separator'] ?? null;

        if ($sep === null || $sep === '') {
            $local = self::useLocal($cc, $o);
            $sep   = $local && \in_array($cc, self::BIG_FIRST, true) ? ' '
                : ($local && \in_array($cc, self::SPACE_SEPARATED, true) ? ' ' : ', ');
        }

        return implode($sep, self::parts($v, $o));
    }

    /** Should local-script names be used for this country? */
    public static function useLocal(string $cc, array $o): bool
    {
        $mode = (string) ($o['mode'] ?? 'auto');

        if ($mode === 'local' || $mode === 'international') {
            return $mode === 'local';
        }

        // auto: the site language's region is the address country (th-TH + TH, ja-JP + JP, …)
        $lang = strtoupper(str_replace('_', '-', (string) ($o['lang'] ?? '')));
        $bits = explode('-', $lang);

        return $cc !== '' && isset($bits[1]) && $bits[1] === $cc;
    }

    private static function text($s, int $max = 200): string
    {
        $s = \is_scalar($s) ? (string) $s : '';
        $s = strip_tags($s);
        $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? '';
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');

        return \function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
    }

    private static function compact(array $a): array
    {
        return array_filter($a, static function ($x) {
            return $x !== '' && $x !== null;
        });
    }
}
