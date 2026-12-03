#!/usr/bin/env php
<?php

/**
 * Colorpack Geo Address — data builder
 *
 * Turns open administrative-division datasets into small, static, sharded JSON
 * files that the Joomla field loads on demand (one file per parent level).
 *
 *   data/manifest.json            build version, sources, licences
 *   data/countries.json           list of countries (+ depth, flags)
 *   data/{CC}/_.json              country meta (level labels, postcode rules) + level-1 items
 *   data/{CC}/{code}.json         children of {code}
 *   data/{CC}/_postcodes.json     postcode → ["code/code/code", ...]  (only when the data has postcodes)
 *
 * Providers are applied in order; a later provider that supplies a country
 * replaces that country's whole tree (predictable, no half-merged data).
 *
 *   1. csc  — dr5hn/countries-states-cities-database (ODbL-1.0): all countries + states (multi-level) [+ cities]
 *   2. th   — kongvut/thai-province-data (MIT): Thailand จังหวัด/อำเภอ/ตำบล + รหัสไปรษณีย์
 *   3. csv  — your own CSV files (any country, any depth)
 *
 * Usage:
 *   php build-data.php --download --out=../plugin/media/data
 *   php build-data.php --csc=./src/csc --th=./src/th --csv=laos.csv --csv=vn.csv --out=./data --with-cities
 *
 * @copyright  (C) 2026 COLORPACK CREATION CO., LTD. — https://colorpack.co.th/
 * @license    GNU General Public License version 2 or later (code). Generated data keeps the licence of its sources.
 */

declare(strict_types=1);

ini_set('memory_limit', '-1');

const CSC_RAW   = 'https://raw.githubusercontent.com/dr5hn/countries-states-cities-database/master/json/';
const CSC_CITY  = 'https://github.com/dr5hn/countries-states-cities-database/releases/latest/download/json-cities.json.gz';
const TH_RAW    = 'https://raw.githubusercontent.com/kongvut/thai-province-data/master/api/latest/';
const CLDR_RAW  = 'https://raw.githubusercontent.com/unicode-org/cldr-json/main/cldr-json/cldr-localenames-full/main/';

/* CLDR locale => language key used in the data (matches Joomla language tags: exact tag first, then primary subtag). */
const CLDR_LOCALES = [
    'th' => 'th', 'lo' => 'lo', 'km' => 'km', 'my' => 'my', 'vi' => 'vi', 'ms' => 'ms', 'id' => 'id', 'fil' => 'fil',
    'zh-Hans' => 'zh-CN', 'zh-Hant' => 'zh-TW', 'ja' => 'ja', 'ko' => 'ko', 'hi' => 'hi', 'bn' => 'bn',
    'ar' => 'ar', 'fa' => 'fa', 'he' => 'he', 'tr' => 'tr', 'ru' => 'ru', 'uk' => 'uk', 'pl' => 'pl', 'cs' => 'cs',
    'de' => 'de', 'nl' => 'nl', 'fr' => 'fr', 'es' => 'es', 'it' => 'it', 'pt' => 'pt', 'pt-PT' => 'pt-PT',
    'sv' => 'sv', 'da' => 'da', 'fi' => 'fi', 'nb' => 'nb', 'el' => 'el', 'hu' => 'hu', 'ro' => 'ro',
];

/* Countries whose addresses are written largest-unit-first when using local script. */
const BIG_FIRST = ['CN', 'JP', 'KR', 'KP', 'TW', 'HK', 'MO', 'HU'];

$opt = getopt('', ['csc:', 'th:', 'cldr:', 'csv:', 'out:', 'with-cities', 'download', 'cache:', 'no-translations', 'only:', 'help']);

if (isset($opt['help']) || (!isset($opt['out']))) {
    fwrite(STDERR, <<<TXT
Colorpack Geo Address data builder

  --out=DIR             output folder (required), e.g. ../plugin/media/data
  --download            fetch the open datasets from GitHub into --cache
  --cache=DIR           download cache (default: ./.cache)
  --csc=DIR             folder with countries.json + states.json [+ cities.json]
  --th=DIR              folder with province.json, district.json, sub_district.json
  --cldr=DIR            folder with CLDR territories files ({locale}.json) — country names in 36 languages
  --csv=FILE            extra/override data (repeatable). Columns:
                        country,level,code,parent,name,local,prefix,postcode,type
                        (level 0 row = country itself: code=ISO2, name, local)
  --with-cities         add cities/towns from the CSC dataset (≈150k, larger output)
  --no-translations     drop the 19-language name translations (smaller output)
  --only=TH,LA,US       build only these countries (all others are dropped)

TXT);
    exit(isset($opt['help']) ? 0 : 1);
}

$cache        = rtrim($opt['cache'] ?? __DIR__ . '/.cache', '/');
$withCities   = isset($opt['with-cities']);
$translations = !isset($opt['no-translations']);
$only         = isset($opt['only']) ? array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) $opt['only'])))) : [];
$csvFiles     = isset($opt['csv']) ? (array) $opt['csv'] : [];

if (isset($opt['download'])) {
    $opt['csc'] ??= $cache . '/csc';
    $opt['th']  ??= $cache . '/th';
    $opt['cldr'] ??= $cache . '/cldr';
    download($opt['csc'], $opt['th'], $withCities, $opt['cldr']);
}

/** @var array<string,array> $countries  cc => meta */
$countries = [];
/** @var array<string,array> $trees  cc => ['nodes' => [code => node], 'levels' => [...], 'source' => id] */
$trees   = [];
$sources = [];

if (!empty($opt['csc'])) {
    providerCsc($opt['csc'], $withCities, $translations, $countries, $trees);
    $sources[] = [
        'id'          => 'csc',
        'name'        => 'Countries States Cities Database',
        'url'         => 'https://github.com/dr5hn/countries-states-cities-database',
        'license'     => 'ODbL-1.0',
        'attribution' => 'Data by Countries States Cities Database — https://github.com/dr5hn/countries-states-cities-database | ODbL v1.0',
    ];
}

if (!empty($opt['th'])) {
    providerThailand($opt['th'], $countries, $trees);
    $sources[] = [
        'id'          => 'th',
        'name'        => 'Thai Province Data (kongvut)',
        'url'         => 'https://github.com/kongvut/thai-province-data',
        'license'     => 'MIT',
        'attribution' => 'Thai Province Data © Kongvut Sangkla — MIT License',
    ];
}

if (!empty($opt['cldr']) && $translations) {
    providerCldr($opt['cldr'], $countries);
    $sources[] = [
        'id'          => 'cldr',
        'name'        => 'Unicode CLDR (country names)',
        'url'         => 'https://github.com/unicode-org/cldr-json',
        'license'     => 'Unicode-3.0',
        'attribution' => 'Country names from Unicode CLDR — Unicode License v3',
    ];
}

foreach ($csvFiles as $file) {
    providerCsv($file, $countries, $trees);
    $sources[] = ['id' => 'csv:' . basename($file), 'name' => basename($file), 'license' => 'own data'];
}

if (!$countries) {
    fail('No data: give --download or --csc / --th / --csv');
}

if ($only) {
    $countries = array_intersect_key($countries, array_flip($only));
    $trees     = array_intersect_key($trees, array_flip($only));
}

writeOutput(rtrim($opt['out'], '/'), $countries, $trees, $sources);

/* ===================================================================== */
/* Providers                                                             */
/* ===================================================================== */

function providerCsc(string $dir, bool $withCities, bool $translations, array &$countries, array &$trees): void
{
    $cList = readJson($dir . '/countries.json');
    $sList = readJson($dir . '/states.json');

    foreach ($cList as $c) {
        $cc = strtoupper((string) $c['iso2']);

        if (!preg_match('/^[A-Z]{2}$/', $cc)) {
            continue;
        }

        $countries[$cc] = array_filter([
            'c'  => $cc,
            'n'  => (string) $c['name'],
            'l'  => localName($c['native'] ?? '', $c['name']),
            't'  => $translations ? cleanTranslations($c['translations'] ?? [], (string) $c['name']) : null,
            'e'  => $c['emoji'] ?? null,
            'pr' => $c['postal_code_regex'] ?? null,
            'pf' => $c['postal_code_format'] ?? null,
        ], 'filled');
    }

    // Group states by country, keep id → state.
    $byCountry = [];
    $byId      = [];

    foreach ($sList as $s) {
        $cc = strtoupper((string) $s['country_code']);

        if (!isset($countries[$cc])) {
            continue;
        }

        $byCountry[$cc][] = $s;
        $byId[(int) $s['id']] = $s;
    }

    $codeOfState = []; // state id => code

    foreach ($byCountry as $cc => $states) {
        $used  = [];
        $nodes = [];

        foreach ($states as $s) {
            $code = sanitizeCode((string) ($s['iso2'] ?? ''));

            if ($code === '' || isset($used[strtolower($code)])) {
                $code = 's' . (int) $s['id'];
            }

            $used[strtolower($code)]      = true;
            $codeOfState[(int) $s['id']] = $code;
        }

        foreach ($states as $s) {
            $parent = null;
            $pid    = (int) ($s['parent_id'] ?? 0);

            if ($pid && isset($byId[$pid], $codeOfState[$pid]) && strtoupper((string) $byId[$pid]['country_code']) === $cc && $pid !== (int) $s['id']) {
                $parent = $codeOfState[$pid];
            }

            $code         = $codeOfState[(int) $s['id']];
            $nodes[$code] = array_filter([
                'c'      => $code,
                'n'      => (string) $s['name'],
                'l'      => localName($s['native'] ?? '', $s['name']),
                't'      => $translations ? cleanTranslations($s['translations'] ?? [], (string) $s['name']) : null,
                'type'   => normaliseType((string) ($s['type'] ?? '')),
                'parent' => $parent,
                'iso'    => $s['iso3166_2'] ?? null,
            ], 'filled');
        }

        breakCycles($nodes);
        $trees[$cc] = ['nodes' => $nodes, 'source' => 'csc'];
    }

    if ($withCities) {
        $file = is_file($dir . '/cities.json') ? $dir . '/cities.json' : $dir . '/cities.json.gz';
        $list = readJson($file);
        $n    = 0;

        foreach ($list as $city) {
            $cc  = strtoupper((string) ($city['country_code'] ?? ''));
            $sid = (int) ($city['state_id'] ?? 0);

            if (!isset($trees[$cc]) || !isset($codeOfState[$sid])) {
                continue;
            }

            $code                         = 'c' . (int) $city['id'];
            $trees[$cc]['nodes'][$code] = array_filter([
                'c'      => $code,
                'n'      => (string) $city['name'],
                'l'      => localName($city['native'] ?? '', $city['name']),
                'type'   => 'city',
                'parent' => $codeOfState[$sid],
            ], 'filled');
            $n++;
        }

        fwrite(STDERR, "csc: + $n cities\n");
    }

    fwrite(STDERR, sprintf("csc: %d countries, %d states\n", count($countries), count($sList)));
}

function providerThailand(string $dir, array &$countries, array &$trees): void
{
    $prov = readJson($dir . '/province.json');
    $dist = readJson($dir . '/district.json');
    $sub  = readJson($dir . '/sub_district.json');

    $alive = static fn (array $r): bool => empty($r['deleted_at']);

    // kongvut province ids are internal (1..77); the official DOPA/ISO 3166-2 code is district_id div 100.
    $provCode = [];

    foreach ($dist as $d) {
        if ($alive($d)) {
            $provCode[(int) $d['province_id']] = (string) intdiv((int) $d['id'], 100);
        }
    }

    // Re-use translations of province names from the CSC data, matched by ISO 3166-2 (TH-10 …).
    $tByIso = [];

    foreach ($trees['TH']['nodes'] ?? [] as $node) {
        if (!empty($node['iso']) && !empty($node['t'])) {
            $tByIso[$node['iso']] = $node['t'];
        }
    }

    $nodes = [];

    foreach ($prov as $p) {
        if (!$alive($p) || !isset($provCode[(int) $p['id']])) {
            continue;
        }

        $code         = $provCode[(int) $p['id']];
        $nodes[$code] = array_filter([
            'c'    => $code,
            'n'    => (string) $p['name']['en'],
            'l'    => (string) $p['name']['th'],
            'x'    => $code === '10' ? null : 'จังหวัด',
            't'    => $tByIso['TH-' . $code] ?? null,
            'type' => 'province',
            'iso'  => 'TH-' . $code,
        ], 'filled');
    }

    $distCode = [];

    foreach ($dist as $d) {
        if (!$alive($d)) {
            continue;
        }

        $code                     = (string) (int) $d['id'];
        $distCode[(int) $d['id']] = $code;
        $nodes[$code]             = array_filter([
            'c'      => $code,
            'n'      => (string) $d['name']['en'],
            'l'      => (string) $d['name']['th'],
            'x'      => $d['prefix']['th'] ?? null,
            'type'   => 'district',
            'parent' => $provCode[(int) $d['province_id']] ?? null,
        ], 'filled');
    }

    foreach ($sub as $s) {
        if (!$alive($s) || !isset($distCode[(int) $s['district_id']])) {
            continue;
        }

        $code         = (string) (int) $s['id'];
        $zip          = $s['zip_code'] ? str_pad((string) $s['zip_code'], 5, '0', STR_PAD_LEFT) : null;
        $nodes[$code] = array_filter([
            'c'      => $code,
            'n'      => (string) $s['name']['en'],
            'l'      => (string) $s['name']['th'],
            'x'      => $s['prefix']['th'] ?? null,
            'p'      => $zip,
            'type'   => 'subdistrict',
            'parent' => $distCode[(int) $s['district_id']],
        ], 'filled');
    }

    $trees['TH'] = [
        'nodes'  => $nodes,
        'source' => 'th',
        'levels' => [
            ['type' => 'province',    'en' => 'Province',    'local' => 'จังหวัด'],
            ['type' => 'district',    'en' => 'District',    'local' => 'อำเภอ / เขต'],
            ['type' => 'subdistrict', 'en' => 'Subdistrict', 'local' => 'ตำบล / แขวง'],
        ],
        'lang'   => 'th',
    ];

    $countries['TH'] ??= ['c' => 'TH', 'n' => 'Thailand', 'l' => 'ประเทศไทย', 'e' => '🇹🇭', 'pr' => '^(\d{5})$', 'pf' => '#####'];

    fwrite(STDERR, sprintf("th: %d provinces, %d districts, %d subdistricts\n", count($prov), count($dist), count($sub)));
}

/** Country names in many languages from Unicode CLDR (overrides the CSC translations). */
function providerCldr(string $dir, array &$countries): void
{
    $n = 0;

    foreach (CLDR_LOCALES as $locale => $key) {
        $file = $dir . '/' . $locale . '.json';

        if (!is_file($file)) {
            continue;
        }

        $json  = readJson($file);
        $names = (array) (reset($json['main'])['localeDisplayNames']['territories'] ?? []);

        foreach ($countries as $cc => &$c) {
            $name = trim((string) ($names[$cc] ?? ''));

            if ($name !== '' && $name !== $c['n']) {
                $c['t'][$key] = $name;
            } elseif ($name === $c['n']) {
                unset($c['t'][$key]);
            }
        }

        unset($c);
        $n++;
    }

    foreach ($countries as &$c) {
        if (!empty($c['t'])) {
            ksort($c['t']);
        }
    }

    unset($c);
    fwrite(STDERR, "cldr: $n languages\n");
}

function providerCsv(string $file, array &$countries, array &$trees): void
{
    $fh = fopen($file, 'r') ?: fail("Cannot open $file");
    $hd = fgetcsv($fh, 0, ',', '"', '') ?: fail("Empty CSV $file");
    $hd = array_map(static fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), $hd);

    foreach (['country', 'code', 'name'] as $need) {
        if (!in_array($need, $hd, true)) {
            fail("$file: missing column '$need'");
        }
    }

    $fresh = [];
    $line  = 1;

    while (($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        $line++;

        if ($row === [null] || count($row) < 2) {
            continue;
        }

        $r  = array_combine($hd, array_pad(array_slice($row, 0, count($hd)), count($hd), ''));
        $cc = strtoupper(trim($r['country']));

        if (!preg_match('/^[A-Z]{2}$/', $cc)) {
            fail("$file:$line invalid country '$cc'");
        }

        if ((string) ($r['level'] ?? '') === '0') {
            $countries[$cc] = array_filter(array_merge($countries[$cc] ?? ['c' => $cc], [
                'n'  => trim($r['name']) ?: ($countries[$cc]['n'] ?? $cc),
                'l'  => trim($r['local'] ?? '') ?: null,
                'pr' => trim($r['postcode'] ?? '') ?: ($countries[$cc]['pr'] ?? null),
            ]), 'filled');
            continue;
        }

        if (!isset($fresh[$cc])) {
            $fresh[$cc]  = true;
            $trees[$cc]  = ['nodes' => [], 'source' => 'csv'];
            $countries[$cc] ??= ['c' => $cc, 'n' => $cc];
        }

        $code = sanitizeCode(trim($r['code']));

        if ($code === '' || $code !== trim($r['code'])) {
            fail("$file:$line invalid code '{$r['code']}' (allowed: A-Z a-z 0-9 _ -, max 40)");
        }

        foreach ($trees[$cc]['nodes'] as $other) {
            if (strcasecmp($other['c'], $code) === 0) {
                fail("$file:$line duplicate code '$code' in $cc (codes must be unique per country, case-insensitive)");
            }
        }

        $trees[$cc]['nodes'][$code] = array_filter([
            'c'      => $code,
            'n'      => trim($r['name']),
            'l'      => localName(trim($r['local'] ?? ''), trim($r['name'])),
            'x'      => trim($r['prefix'] ?? '') ?: null,
            'p'      => trim($r['postcode'] ?? '') ?: null,
            'type'   => normaliseType(trim($r['type'] ?? '')),
            'parent' => sanitizeCode(trim($r['parent'] ?? '')) ?: null,
        ], 'filled');
    }

    fclose($fh);

    foreach (array_keys($fresh) as $cc) {
        foreach ($trees[$cc]['nodes'] as $code => $node) {
            if (!empty($node['parent']) && !isset($trees[$cc]['nodes'][$node['parent']])) {
                fail("$file: $cc/$code has unknown parent '{$node['parent']}'");
            }
        }

        breakCycles($trees[$cc]['nodes']);
    }

    fwrite(STDERR, sprintf("csv %s: %s\n", basename($file), implode(',', array_keys($fresh))));
}

/* ===================================================================== */
/* Writer                                                                */
/* ===================================================================== */

function writeOutput(string $out, array $countries, array $trees, array $sources): void
{
    $version = gmdate('YmdHi');

    if (is_dir($out)) {
        rrmdir($out);
    }

    mkdir($out, 0755, true);

    $list  = [];
    $files = 0;
    $bytes = 0;

    ksort($countries);

    foreach ($countries as $cc => $meta) {
        $tree     = $trees[$cc] ?? ['nodes' => []];
        $nodes    = $tree['nodes'];
        $children = [];

        foreach ($nodes as $code => $node) {
            $children[$node['parent'] ?? ''][] = $code;
        }

        // Depth of every node + per-level type statistics.
        $depthOf = [];
        $types   = [];
        $walk    = static function ($parent, int $depth) use (&$walk, &$children, &$nodes, &$depthOf, &$types): void {
            foreach ($children[$parent] ?? [] as $code) {
                $code           = (string) $code;
                $depthOf[$code] = $depth;
                $t              = $nodes[$code]['type'] ?? 'area';
                $types[$depth][$t] = ($types[$depth][$t] ?? 0) + 1;
                $walk($code, $depth + 1);
            }
        };
        $walk('', 1);

        $depth  = $depthOf ? max($depthOf) : 0;
        $levels = $tree['levels'] ?? [];

        for ($i = count($levels) + 1; $i <= $depth; $i++) {
            arsort($types[$i]);
            $type     = (string) array_key_first($types[$i]);
            $levels[] = ['type' => $type, 'en' => ucwords(str_replace('_', ' ', $type))];
        }

        $levels = array_slice($levels, 0, max($depth, 0));

        // Postcode index: postcode → full code paths.
        $postcodes = [];

        foreach ($nodes as $code => $node) {
            if (empty($node['p'])) {
                continue;
            }

            $path = [$code];
            $p    = $node['parent'] ?? null;

            while ($p !== null && isset($nodes[$p])) {
                array_unshift($path, $p);
                $p = $nodes[$p]['parent'] ?? null;
            }

            $postcodes[$node['p']][] = implode('/', $path);
        }

        ksort($postcodes, SORT_STRING);

        $dir = $out . '/' . $cc;

        if ($depth > 0) {
            mkdir($dir, 0755, true);

            $item = static function ($code) use (&$nodes, &$children): array {
                $code = (string) $code;
                $n    = $nodes[$code];

                return array_filter([
                    'c' => $n['c'],
                    'n' => $n['n'],
                    'l' => $n['l'] ?? null,
                    'x' => $n['x'] ?? null,
                    't' => $n['t'] ?? null,
                    'p' => $n['p'] ?? null,
                    'k' => isset($children[$code]) ? 1 : null,
                ], 'filled');
            };

            $sorted = static function (array $codes) use (&$nodes): array {
                usort($codes, static fn ($a, $b) => strnatcasecmp((string) $nodes[$a]['n'], (string) $nodes[$b]['n']));

                return $codes;
            };

            $rootMeta = array_filter([
                'c'      => $cc,
                'levels' => $levels,
                'lang'   => $tree['lang'] ?? null,
                'big'    => in_array($cc, BIG_FIRST, true) ? 1 : null,
                'pr'     => $meta['pr'] ?? null,
                'pc'     => $postcodes ? 1 : null,
            ], 'filled');

            $bytes += writeJson($dir . '/_.json', ['v' => $version, 'meta' => $rootMeta, 'items' => array_map($item, $sorted($children[''] ?? []))]);
            $files++;

            foreach ($children as $parent => $codes) {
                if ((string) $parent === '') {
                    continue;
                }

                $bytes += writeJson($dir . '/' . $parent . '.json', ['items' => array_map($item, $sorted($codes))]);
                $files++;
            }

            if ($postcodes) {
                $bytes += writeJson($dir . '/_postcodes.json', $postcodes);
                $files++;
            }
        }

        $list[] = array_filter([
            'c'  => $cc,
            'n'  => $meta['n'],
            'l'  => $meta['l'] ?? null,
            't'  => $meta['t'] ?? null,
            'e'  => $meta['e'] ?? null,
            'd'  => $depth ?: null,
            'pc' => $postcodes ? 1 : null,
            'pr' => $meta['pr'] ?? null,
        ], 'filled');
    }

    $bytes += writeJson($out . '/countries.json', ['v' => $version, 'items' => $list]);
    $bytes += writeJson($out . '/manifest.json', [
        'name'      => 'Colorpack Geo Address data',
        'version'   => $version,
        'built'     => gmdate('c'),
        'countries' => count($list),
        'files'     => $files + 2,
        'sources'   => $sources,
        'notice'    => 'Generated database. Keeps the licence of its sources (ODbL-1.0 for CSC-derived parts: attribution + share-alike).',
    ]);

    file_put_contents($out . '/index.html', '<!DOCTYPE html><title></title>');

    fwrite(STDERR, sprintf("done: %d countries, %d files, %.1f MB → %s (version %s)\n", count($list), $files + 2, $bytes / 1048576, $out, $version));
}

/* ===================================================================== */
/* Helpers                                                               */
/* ===================================================================== */

function download(string $cscDir, string $thDir, bool $withCities, string $cldrDir): void
{
    @mkdir($cscDir, 0755, true);
    @mkdir($thDir, 0755, true);
    @mkdir($cldrDir, 0755, true);

    $jobs = [
        CSC_RAW . 'countries.json'   => $cscDir . '/countries.json',
        CSC_RAW . 'states.json'      => $cscDir . '/states.json',
        TH_RAW . 'province.json'     => $thDir . '/province.json',
        TH_RAW . 'district.json'     => $thDir . '/district.json',
        TH_RAW . 'sub_district.json' => $thDir . '/sub_district.json',
    ];

    foreach (array_keys(CLDR_LOCALES) as $locale) {
        $jobs[CLDR_RAW . $locale . '/territories.json'] = $cldrDir . '/' . $locale . '.json';
    }

    if ($withCities) {
        $jobs[CSC_CITY] = $cscDir . '/cities.json.gz';
    }

    foreach ($jobs as $url => $file) {
        fwrite(STDERR, "download $url\n");
        $data = @file_get_contents($url, false, stream_context_create(['http' => ['follow_location' => 1, 'timeout' => 120, 'header' => "User-Agent: colorpack-geo-builder\r\n"]]));

        if ($data === false || strlen($data) < 10) {
            fail("Download failed: $url");
        }

        file_put_contents($file, $data);
    }
}

function readJson(string $file): array
{
    if (!is_file($file)) {
        fail("Missing file: $file");
    }

    $raw = file_get_contents($file);

    if (str_ends_with($file, '.gz')) {
        $raw = gzdecode($raw) ?: fail("Cannot gunzip $file");
    }

    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    return is_array($data) ? $data : fail("Not a JSON array: $file");
}

function writeJson(string $file, array $data): int
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    file_put_contents($file, $json);

    return strlen($json);
}

function sanitizeCode(string $code): string
{
    $code = preg_replace('/[^A-Za-z0-9_-]/', '', $code) ?? '';

    return substr($code, 0, 40);
}

function localName(mixed $native, mixed $name): ?string
{
    $native = trim((string) $native);

    return ($native === '' || mb_strtolower($native) === mb_strtolower(trim((string) $name))) ? null : $native;
}

function cleanTranslations(array $t, string $name): ?array
{
    $out = [];

    foreach ($t as $lang => $value) {
        $value = trim((string) $value);

        if ($value !== '' && $value !== $name && preg_match('/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/', (string) $lang)) {
            $out[$lang] = $value;
        }
    }

    ksort($out);

    return $out ?: null;
}

function normaliseType(string $type): string
{
    $type = strtolower(trim($type));
    $type = preg_replace('/[^a-z0-9]+/', '_', $type) ?? '';

    return trim($type, '_') ?: 'area';
}

/** Detach any node whose parent chain loops back to itself. */
function breakCycles(array &$nodes): void
{
    foreach ($nodes as $code => $node) {
        $seen = [$code => true];
        $p    = $node['parent'] ?? null;

        while ($p !== null) {
            if (isset($seen[$p]) || !isset($nodes[$p])) {
                unset($nodes[$code]['parent']);
                fwrite(STDERR, "warn: detached $code (bad parent chain)\n");
                break;
            }

            $seen[$p] = true;
            $p        = $nodes[$p]['parent'] ?? null;
        }
    }
}

function filled(mixed $v): bool
{
    return $v !== null && $v !== '' && $v !== [];
}

function rrmdir(string $dir): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }

    rmdir($dir);
}

function fail(string $msg): never
{
    fwrite(STDERR, "error: $msg\n");
    exit(1);
}
