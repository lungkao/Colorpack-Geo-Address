<?php

/**
 * @package     Colorpack.Plugin
 * @subpackage  Fields.Colorpackgeo
 *
 * @copyright   (C) 2026 COLORPACK CREATION CO., LTD. <https://colorpack.co.th/>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Colorpack\Plugin\Fields\Colorpackgeo\Field;

use Colorpack\Plugin\Fields\Colorpackgeo\Helper\GeoData;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Country picker for the plugin/field settings ("Allowed countries", "Default country").
 * Lists every country in the bundled data as "🇹🇭 Thailand (TH)" and stores the ISO codes,
 * so nobody has to know the codes by heart. Type to search when the layout is fancy-select.
 *
 * @since  1.0.1
 */
class ColorpackgeocountriesField extends ListField
{
    /** @var string */
    protected $type = 'Colorpackgeocountries';

    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        // Values saved by 1.0.0 were a comma string ("TH,LA"); a multiple list needs an array.
        if ((string) $element['multiple'] === 'true' && \is_string($value) && $value !== '') {
            $value = array_values(array_filter(array_map('trim', preg_split('/[\s,;|]+/', strtoupper($value)) ?: [])));
        }

        return parent::setup($element, $value, $group);
    }

    protected function getOptions()
    {
        $options = parent::getOptions();
        $data    = new GeoData(JPATH_ROOT . '/' . ColorpackgeoField::DEFAULT_DATA_PATH);
        $lang    = Factory::getApplication()->getLanguage()->getTag();
        $primary = strtolower(explode('-', $lang)[0]);
        $rows    = [];

        foreach ($data->countries() as $cc => $c) {
            $t    = (array) ($c['t'] ?? []);
            $name = $t[$lang] ?? $t[$primary] ?? (($primary === 'th' && $cc === 'TH') ? ($c['l'] ?? $c['n']) : $c['n']);

            if ($name !== $c['n']) {
                $name .= ' / ' . $c['n'];
            }

            $rows[$cc] = trim(($c['e'] ?? '') . ' ' . $name) . ' (' . $cc . ')';
        }

        if (class_exists(\Collator::class)) {
            (new \Collator($lang))->asort($rows);
        } else {
            asort($rows, SORT_NATURAL | SORT_FLAG_CASE);
        }

        foreach ($rows as $cc => $text) {
            $options[] = HTMLHelper::_('select.option', $cc, $text);
        }

        return $options;
    }
}
