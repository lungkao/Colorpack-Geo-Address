<?php

/**
 * Input layout of the Colorpack Geo Address field.
 * Override: templates/<template>/html/layouts/plugins/fields/colorpackgeo/field.php
 *
 * @var  array  $displayData  id, name, value (JSON), summary, config, class, required
 *
 * @copyright   (C) 2026 COLORPACK CREATION CO., LTD. <https://colorpack.co.th/>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$d   = $displayData;
$esc = static function ($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};
?>
<colorpack-geo class="cpgeo <?php echo $esc($d['class']); ?>"
    data-config="<?php echo $esc(json_encode($d['config'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
    <input type="hidden" data-cpgeo-value
        id="<?php echo $esc($d['id']); ?>"
        name="<?php echo $esc($d['name']); ?>"
        value="<?php echo $esc($d['value']); ?>">
    <div class="cpgeo__summary"><?php echo $d['summary'] !== '' ? $esc($d['summary']) : '&nbsp;'; ?></div>
    <noscript><div class="cpgeo__msg"><?php echo Text::_('PLG_FIELDS_COLORPACKGEO_UI_NOSCRIPT'); ?></div></noscript>
</colorpack-geo>
