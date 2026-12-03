<?php

/**
 * @package     Colorpack.Plugin
 * @subpackage  Fields.Colorpackgeo
 *
 * @copyright   (C) 2026 COLORPACK CREATION CO., LTD. <https://colorpack.co.th/>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Colorpack\Plugin\Fields\Colorpackgeo\Extension\Colorpackgeo;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $config = (array) PluginHelper::getPlugin('fields', 'colorpackgeo');

                // Joomla 5.4+ / 6: config only. Joomla 4.4 – 5.3: dispatcher first.
                if (version_compare(JVERSION, '5.4', '>=')) {
                    $plugin = new Colorpackgeo($config);
                } else {
                    $dispatcher = $container->get(DispatcherInterface::class);
                    $plugin     = new Colorpackgeo($dispatcher, $config);
                }

                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
