<?php
/**
 * @version     sw.build.version
 * @copyright   Copyright (C) 2014 - 2027 Sven Schultschik. All rights reserved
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
use SchuWeb\Plugin\Content\JaTeX\Extension\JaTeX;

/**
 * The plugin service provider
 * 
 * @since 2.0.0
 */
return new class () implements ServiceProviderInterface {
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     * @since    2.0.0
     */
    public function register(Container $container)
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new JaTeX((array) PluginHelper::getPlugin('content', 'jatex'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
