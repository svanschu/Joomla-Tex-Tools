<?php
/**
 * @version     sw.build.version
 * @copyright   Copyright (C) 2027 Sven Schultschik. All rights reserved
 * @license     GPL-3.0-or-later
 * @author      Sven Schultschik (extensions@schultschik.de)
 * @link        extensions.schultschik.de
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;

/**
 * Checks the requirements and takes over the settings and files of earlier versions
 *
 * @since  __BUMP_VERSION__
 */
class PlgContentJatexInstallerScript extends InstallerScript
{
    /**
     * @since   __BUMP_VERSION__
     */
    public function __construct()
    {
        $this->minimumJoomla = '5.4';
        $this->minimumPhp    = '8.1';
    }

    /**
     * @param   string            $type    install, update, discover_install or uninstall
     * @param   InstallerAdapter  $parent  The adapter
     *
     * @return  bool
     *
     * @since   __BUMP_VERSION__
     */
    public function preflight($type, $parent)
    {
        if (!parent::preflight($type, $parent)) {
            return false;
        }

        // The installer only adds files, so MathJax of the earlier version would stay next to the new one.
        // A link is a development installation, its target is the repository.
        $media = JPATH_ROOT . '/media/plg_jatex';

        if ($type === 'update' && !is_link($media) && is_dir($media . '/js/mathjax')) {
            Folder::delete($media . '/js/mathjax');
        }

        return true;
    }

    /**
     * @param   string            $type    install, update, discover_install or uninstall
     * @param   InstallerAdapter  $parent  The adapter
     *
     * @return  void
     *
     * @since   __BUMP_VERSION__
     */
    public function postflight($type, $parent)
    {
        if ($type === 'update') {
            $this->keepDollarMath();
        }
    }

    /**
     * Before 3.0.0 $…$ was always a formula. Store that, otherwise the form would show the default for new
     * installations (off) and the next save would switch it off.
     *
     * @return  void
     *
     * @since   __BUMP_VERSION__
     */
    private function keepDollarMath(): void
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $where = [
            $db->quoteName('type') . ' = ' . $db->quote('plugin'),
            $db->quoteName('folder') . ' = ' . $db->quote('content'),
            $db->quoteName('element') . ' = ' . $db->quote('jatex'),
        ];

        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__extensions'))
            ->where($where);
        $params = new Registry($db->setQuery($query)->loadResult());

        if ($params->exists('dollarmath')) {
            return;
        }

        $params->set('dollarmath', '1');

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote($params->toString()))
            ->where($where);
        $db->setQuery($query)->execute();
    }
}
