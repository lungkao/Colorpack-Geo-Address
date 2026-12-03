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
use Colorpack\Plugin\Fields\Colorpackgeo\Helper\GeoValue;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Country → level 1 → level 2 → level 3 … address picker.
 *
 * Works as a Joomla custom field (com_fields) and as a normal form field in
 * any extension's form XML:
 *
 *   <field name="address" type="colorpackgeo"
 *          addfieldprefix="Colorpack\Plugin\Fields\Colorpackgeo\Field"
 *          countries="TH,LA,KH" default_country="TH" levels="3" min_levels="3"
 *          show_postcode="1" show_line="1" />
 *
 * @since  1.0.0
 */
class ColorpackgeoField extends FormField
{
    /** @var string */
    protected $type = 'Colorpackgeo';

    /** Default location of the bundled data, relative to the site root. */
    public const DEFAULT_DATA_PATH = 'media/plg_fields_colorpackgeo/data';

    protected function getInput()
    {
        $this->loadLanguage();

        $data = $this->data();
        $cfg  = $this->clientConfig($data);
        $doc  = Factory::getApplication()->getDocument();

        if (method_exists($doc, 'getWebAssetManager')) {
            $wa = $doc->getWebAssetManager();

            if (!$wa->assetExists('script', 'plg_fields_colorpackgeo.field')) {
                $wa->registerScript('plg_fields_colorpackgeo.field', 'plg_fields_colorpackgeo/field.js', ['version' => 'auto'], ['defer' => true]);
                $wa->registerStyle('plg_fields_colorpackgeo.field', 'plg_fields_colorpackgeo/field.css', ['version' => 'auto']);
            }

            $wa->useScript('plg_fields_colorpackgeo.field')->useStyle('plg_fields_colorpackgeo.field');
        }

        $value = GeoValue::decode($this->value);

        $layout = new FileLayout('field', JPATH_PLUGINS . '/fields/colorpackgeo/layouts');
        // Template override: templates/<tpl>/html/layouts/plugins/fields/colorpackgeo/field.php
        $layout->addIncludePath(JPATH_THEMES . '/' . Factory::getApplication()->getTemplate() . '/html/layouts/plugins/fields/colorpackgeo');

        return $layout->render([
            'id'       => $this->id,
            'name'     => $this->name,
            'value'    => GeoValue::encode($value),
            'summary'  => GeoValue::format($value, ['mode' => $cfg['nameMode'], 'lang' => $cfg['lang']]),
            'config'   => $cfg,
            'class'    => trim((string) $this->class),
            'required' => (bool) $this->required,
        ]);
    }

    /**
     * Server-side clean-up of the submitted JSON. Names are re-read from the data set
     * when it is on this server, so only codes are trusted from the browser.
     */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        $v = GeoValue::decode(\is_array($value) ? $value : (string) $value);

        if (!$v) {
            return '';
        }

        $data = $this->data();

        if ($data->isLocal()) {
            $v = GeoValue::canonicalise($v, $data);
        }

        return GeoValue::encode($v);
    }

    public function validate($value, $group = null, ?Registry $input = null)
    {
        $valid = parent::validate($value, $group, $input);

        if ($valid !== true || $value === '' || $value === null) {
            return $valid;
        }

        $this->loadLanguage();

        $v = GeoValue::decode($value);

        if (!$v) {
            return $this->required
                ? new \UnexpectedValueException(Text::sprintf('JLIB_FORM_VALIDATE_FIELD_REQUIRED', $this->fieldLabel()))
                : true;
        }

        $error = GeoValue::check($v, $this->data(), [
            'countries'         => $this->countryList(),
            'levels'            => $this->int('levels', 3),
            'min_levels'        => $this->required ? max(1, $this->int('min_levels', 0)) : $this->int('min_levels', 0),
            'freetext'          => $this->bool('freetext', true),
            'strict'            => $this->bool('strict', true),
            'postcode_required' => $this->bool('show_postcode', true) && $this->bool('postcode_required', false),
        ]);

        if ($error === null) {
            return true;
        }

        $key  = array_shift($error);
        $args = array_merge([$key, $this->fieldLabel()], $error);

        return new \UnexpectedValueException(\call_user_func_array([Text::class, 'sprintf'], $args));
    }

    /** Settings handed to field.js */
    protected function clientConfig(GeoData $data): array
    {
        $app   = Factory::getApplication();
        $lang  = $app->isClient('administrator') ? ColorpackLang::active() : $app->getLanguage()->getTag();
        $url   = trim((string) $this->element['data_url']);
        $base  = $url !== '' ? rtrim($url, '/') : rtrim(Uri::root(true), '/') . '/' . trim($this->dataPath(), '/');
        $types = ['province', 'state', 'region', 'district', 'subdistrict', 'city', 'county', 'municipality', 'prefecture',
            'department', 'governorate', 'parish', 'territory', 'area', 'commune', 'ward', 'village', 'canton', 'emirate', 'oblast'];
        $i18n  = [];

        foreach ($types as $t) {
            $i18n['type_' . $t] = Text::_('PLG_FIELDS_COLORPACKGEO_TYPE_' . strtoupper($t));
        }

        foreach (['country', 'choose', 'line', 'line_hint', 'postcode', 'postcode_pick', 'postcode_none', 'level', 'legacy', 'load_error', 'type_here', 'search', 'no_match', 'more', 'show_all'] as $k) {
            $i18n[$k] = Text::_('PLG_FIELDS_COLORPACKGEO_UI_' . strtoupper($k));
        }

        return [
            'base'           => $base,
            'ver'            => $data->isLocal() ? $data->version() : '',
            'lang'           => $lang,
            'countries'      => $this->countryList(),
            'defaultCountry' => strtoupper(trim((string) $this->element['default_country'])),
            'lockCountry'    => $this->bool('lock_country', false),
            'levels'         => max(1, min(GeoValue::MAX_LEVELS, $this->int('levels', 3))),
            'minLevels'      => $this->int('min_levels', 0),
            'freetext'       => $this->bool('freetext', true),
            'postcode'       => $this->bool('show_postcode', true),
            'line'           => $this->bool('show_line', false),
            'flags'          => $this->bool('show_flags', true),
            'ui'             => (string) $this->element['input_style'] === 'select' ? 'select' : 'suggest',
            'nameMode'       => (string) ($this->element['name_mode'] ?: 'auto'),
            'required'       => (bool) $this->required,
            'disabled'       => (bool) ($this->disabled || $this->readonly),
            'i18n'           => $i18n,
        ];
    }

    protected function data(): GeoData
    {
        return new GeoData(JPATH_ROOT . '/' . trim($this->dataPath(), '/'));
    }

    protected function dataPath(): string
    {
        $path = trim((string) $this->element['data_path']);

        // Keep it inside the site root.
        if ($path === '' || strpos($path, '..') !== false || !preg_match('#^[A-Za-z0-9_./-]+$#', $path)) {
            $path = self::DEFAULT_DATA_PATH;
        }

        return $path;
    }

    /** @return string[] */
    protected function countryList(): array
    {
        $list = preg_split('/[\s,;|]+/', strtoupper((string) $this->element['countries'])) ?: [];

        return array_values(array_filter($list, [GeoData::class, 'isCountryCode']));
    }

    protected function int(string $attr, int $default): int
    {
        $v = trim((string) $this->element[$attr]);

        return $v === '' ? $default : (int) $v;
    }

    protected function bool(string $attr, bool $default): bool
    {
        $v = strtolower(trim((string) $this->element[$attr]));

        return $v === '' ? $default : \in_array($v, ['1', 'true', 'yes', 'on'], true);
    }

    protected function fieldLabel(): string
    {
        $label = (string) ($this->element['label'] ?? $this->fieldname);

        return Text::_($label);
    }

    protected function loadLanguage(): void
    {
        Factory::getApplication()->getLanguage()->load('plg_fields_colorpackgeo', JPATH_ADMINISTRATOR)
            || Factory::getApplication()->getLanguage()->load('plg_fields_colorpackgeo', JPATH_PLUGINS . '/fields/colorpackgeo');

        // Back end: follow the Colorpack language switch.
        if (Factory::getApplication()->isClient('administrator')) {
            ColorpackLang::apply('plg_fields_colorpackgeo', ['administrator', 'plugins/fields/colorpackgeo']);
        }
    }
}
