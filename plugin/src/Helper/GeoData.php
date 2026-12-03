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
 * Read-only access to the sharded JSON data set on the local disk.
 *
 * Pure PHP (no Joomla classes) so it can be unit-tested and re-used by other
 * extensions, e.g. to validate an address in a custom component.
 *
 * @since  1.0.0
 */
final class GeoData
{
    /** @var array<string,mixed> decoded files, shared by every instance in the request */
    private static $files = [];

    /** @var string */
    private $dir;

    /**
     * @param   string  $dir  Absolute folder that holds countries.json
     */
    public function __construct(string $dir)
    {
        $this->dir = rtrim($dir, '/\\');
    }

    /** True when the data set exists on this server (needed for strict validation). */
    public function isLocal(): bool
    {
        return is_file($this->dir . '/countries.json');
    }

    public function dir(): string
    {
        return $this->dir;
    }

    /** Build version of the data set (used for cache-busting URLs). */
    public function version(): string
    {
        $m = $this->read('manifest.json');

        return \is_array($m) && isset($m['version']) ? (string) $m['version'] : '0';
    }

    /**
     * All countries keyed by ISO 3166-1 alpha-2 code.
     *
     * @return  array<string,array>
     */
    public function countries(): array
    {
        $list = $this->read('countries.json');
        $out  = [];

        foreach ((array) ($list['items'] ?? []) as $c) {
            if (isset($c['c'])) {
                $out[(string) $c['c']] = $c;
            }
        }

        return $out;
    }

    public function country(string $cc): ?array
    {
        return $this->countries()[$cc] ?? null;
    }

    /** Country meta: level labels, postcode regex, … (null when the country has no subdivisions). */
    public function meta(string $cc): ?array
    {
        if (!self::isCountryCode($cc)) {
            return null;
        }

        $root = $this->read($cc . '/_.json');

        return \is_array($root) ? (array) ($root['meta'] ?? []) : null;
    }

    /**
     * Children of a parent (null parent = first level), keyed by code.
     * Returns null when no data exists for that parent.
     *
     * @return  array<string,array>|null
     */
    public function children(string $cc, ?string $parent = null): ?array
    {
        if (!self::isCountryCode($cc) || ($parent !== null && !self::isCode($parent))) {
            return null;
        }

        $file = $this->read($cc . '/' . ($parent === null ? '_' : $parent) . '.json');

        if (!\is_array($file)) {
            return null;
        }

        $out = [];

        foreach ((array) ($file['items'] ?? []) as $item) {
            if (isset($item['c'])) {
                $out[(string) $item['c']] = $item;
            }
        }

        return $out;
    }

    /**
     * Postcode index of a country: postcode => ["code/code/code", ...]
     *
     * @return  array<string,string[]>
     */
    public function postcodes(string $cc): array
    {
        return self::isCountryCode($cc) ? (array) ($this->read($cc . '/_postcodes.json') ?: []) : [];
    }

    public static function isCountryCode(string $cc): bool
    {
        return (bool) preg_match('/^[A-Z]{2}$/', $cc);
    }

    public static function isCode(string $code): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_-]{1,40}$/', $code) && $code !== '_' && $code !== '_postcodes';
    }

    /** @return mixed */
    private function read(string $relative)
    {
        $path = $this->dir . '/' . $relative;

        if (!\array_key_exists($path, self::$files)) {
            $data = null;

            if (is_file($path)) {
                $data = json_decode((string) file_get_contents($path), true);
            }

            self::$files[$path] = $data;
        }

        return self::$files[$path];
    }
}
