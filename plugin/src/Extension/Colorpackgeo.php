<?php

/**
 * @package     Colorpack.Plugin
 * @subpackage  Fields.Colorpackgeo
 *
 * @copyright   (C) 2026 COLORPACK CREATION CO., LTD. <https://colorpack.co.th/>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Colorpack\Plugin\Fields\Colorpackgeo\Extension;

use Joomla\CMS\Form\Form;
use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Fields plugin: "Address (Country → Province → District → Subdistrict)".
 *
 * Joomla 5/6 route events through FieldsPlugin::getSubscribedEvents(),
 * Joomla 4 calls the legacy method names — overriding the legacy method works on both.
 *
 * @since  1.0.0
 */
final class Colorpackgeo extends FieldsPlugin
{
    /** @var bool */
    protected $autoloadLanguage = true;

    public function onCustomFieldsPrepareDom($field, \DOMElement $parent, Form $form)
    {
        $node = parent::onCustomFieldsPrepareDom($field, $parent, $form);

        if (!$node) {
            return $node;
        }

        // Let the form find Colorpack\Plugin\Fields\Colorpackgeo\Field\ColorpackgeoField
        $node->setAttribute('addfieldprefix', 'Colorpack\\Plugin\\Fields\\Colorpackgeo\\Field');

        return $node;
    }
}
