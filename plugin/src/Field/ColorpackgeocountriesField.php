<?php

/**
 * @package     Colorpack.Plugin
 * @subpackage  Fields.Colorpackgeo
 *
 * @copyright   (C) 2026 COLORPACK CREATION CO., LTD. <https://colorpack.co.th/>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Colorpack\Plugin\Fields\Colorpackgeo\Field;

use Colorpack\Plugin\Fields\Colorpackgeo\Helper\ColorpackLang;
use Colorpack\Plugin\Fields\Colorpackgeo\Helper\GeoData;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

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

    /** @var array<string,string> ISO code => extra search words (all known names) */
    protected $searchWords = [];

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
        $lang    = ColorpackLang::active();
        $primary = strtolower(explode('-', $lang)[0]);
        $rows    = [];

        foreach ($data->countries() as $cc => $c) {
            $t    = (array) ($c['t'] ?? []);
            $name = $t[$lang] ?? $t[$primary] ?? $c['n'];

            if ($name !== $c['n']) {
                $name .= ' / ' . $c['n'];
            }

            $rows[$cc]              = trim(($c['e'] ?? '') . ' ' . $name) . ' (' . $cc . ')';
            $this->searchWords[$cc] = implode(' ', array_unique(array_filter(array_merge([$c['n'], $c['l'] ?? ''], array_values($t)))));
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

    /**
     * Autosuggest picker (chips for multiple). The real <select> is kept inside and is what
     * the form submits, so it still works without JavaScript.
     */
    protected function getInput()
    {
        $app  = Factory::getApplication();
        $lang = $app->getLanguage();
        $lang->load('plg_fields_colorpackgeo', JPATH_ADMINISTRATOR) || $lang->load('plg_fields_colorpackgeo', JPATH_PLUGINS . '/fields/colorpackgeo');
        ColorpackLang::apply('plg_fields_colorpackgeo', ['administrator', 'plugins/fields/colorpackgeo']);

        $wa = $app->getDocument()->getWebAssetManager();

        if (!$wa->assetExists('script', 'plg_fields_colorpackgeo.field')) {
            $wa->registerScript('plg_fields_colorpackgeo.field', 'plg_fields_colorpackgeo/field.js', ['version' => 'auto'], ['defer' => true]);
            $wa->registerStyle('plg_fields_colorpackgeo.field', 'plg_fields_colorpackgeo/field.css', ['version' => 'auto']);
        }

        $wa->useScript('plg_fields_colorpackgeo.field')->useStyle('plg_fields_colorpackgeo.field');

        $esc      = static function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };
        $selected = array_map('strval', \is_array($this->value) ? $this->value : [(string) $this->value]);
        $html     = '';

        foreach ($this->getOptions() as $o) {
            $v     = (string) $o->value;
            $html .= '<option value="' . $esc($v) . '"'
                . (\in_array($v, $selected, true) && ($v !== '' || !$this->multiple) ? ' selected' : '')
                . (isset($this->searchWords[$v]) ? ' data-s="' . $esc($this->searchWords[$v]) . '"' : '')
                . '>' . $esc(Text::_((string) $o->text)) . '</option>';
        }

        $i18n = [
            'placeholder' => Text::_((string) ($this->hint ?: 'PLG_FIELDS_COLORPACKGEO_PARAM_COUNTRIES_HINT')),
            'add'         => Text::_('PLG_FIELDS_COLORPACKGEO_UI_ADD_COUNTRY'),
            'remove'      => Text::_('PLG_FIELDS_COLORPACKGEO_UI_REMOVE'),
            'search'      => Text::_('PLG_FIELDS_COLORPACKGEO_UI_SEARCH'),
            'no_match'    => Text::_('PLG_FIELDS_COLORPACKGEO_UI_NO_MATCH'),
            'more'        => Text::_('PLG_FIELDS_COLORPACKGEO_UI_MORE'),
            'show_all'    => Text::_('PLG_FIELDS_COLORPACKGEO_UI_SHOW_ALL'),
        ];

        return '<colorpack-geo-countries data-i18n="' . $esc(json_encode($i18n, JSON_UNESCAPED_UNICODE)) . '">'
            . '<select class="form-select" id="' . $esc($this->id) . '" name="' . $esc($this->name) . '"'
            . ($this->multiple ? ' multiple size="8"' : '') . ($this->disabled ? ' disabled' : '') . '>'
            . $html . '</select></colorpack-geo-countries>';
    }
}
