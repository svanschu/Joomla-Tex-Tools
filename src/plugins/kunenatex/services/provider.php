<?php
/**
 * @version     sw.build.version
 * @copyright   Copyright (C) 2027 Sven Schultschik. All rights reserved
 * @license     GPL-3.0-or-later
 * @author      Sven Schultschik (extensions@schultschik.de)
 * @link        extensions.schultschik.de
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use SchuWeb\Plugin\Kunena\KunenaTex\Extension\KunenaTex;

/**
 * The plugin service provider
 *
 * @since __BUMP_VERSION__
 */
return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     * @since   __BUMP_VERSION__
     */
    public function register(Container $container)
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new KunenaTex((array) PluginHelper::getPlugin('kunena', 'kunenatex'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
