<?php

/**
 * Front-end output of the Colorpack Geo Address field.
 * Override: copy to templates/<template>/html/plg_fields_colorpackgeo/colorpackgeo.php
 *
 * Available: $field (->value = stored JSON), $fieldParams (Registry), $context, $item
 *
 * @copyright   (C) 2026 COLORPACK CREATION CO., LTD. <https://colorpack.co.th/>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Colorpack\Plugin\Fields\Colorpackgeo\Helper\GeoValue;
use Joomla\CMS\Factory;

$value = GeoValue::decode($field->value);

if (!$value) {
    return;
}

$opts = [
    'mode'     => $fieldParams->get('name_mode', 'auto') ?: 'auto',
    'lang'     => Factory::getApplication()->getLanguage()->getTag(),
    'country'  => (bool) $fieldParams->get('display_country', 1),
    'postcode' => (bool) $fieldParams->get('show_postcode', 1),
    'line'     => (bool) $fieldParams->get('show_line', 0),
];

$parts = GeoValue::parts($value, $opts);
$esc   = static function ($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};

if ($fieldParams->get('display_layout', 'inline') === 'lines') {
    echo '<address class="cpgeo-address">' . implode('<br>', array_map($esc, $parts)) . '</address>';

    return;
}

echo '<span class="cpgeo-address" data-country="' . $esc($value['country']['c'] ?? '') . '">'
    . $esc(GeoValue::format($value, $opts)) . '</span>';
