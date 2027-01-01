<?php
/**
 * JaTeX content plugin
 * 
 * @version     sw.build.version
 * @copyright   Copyright (C) 2014 - 2025 Sven Schultschik. All rights reserved
 * @license     GPL-3.0-or-later
 * @author      Sven Schultschik (extensions@schultschik.de)
 * @link        extensions.schultschik.de
 */

namespace SchuWeb\Plugin\Content\JaTeX\Extension;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Event;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\SubscriberInterface;
use Joomla\CMS\Factory;

class JaTeX extends CMSPlugin implements SubscriberInterface
{
    /**
     * 
     * 
     * @since 2.0.0
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare' => 'replaceShortcodes',
        ];
    }

    protected $pconf = null;

    public function __construct(&$subject, $config)
    {
        parent::__construct($subject, $config);
        $this->loadLanguage();
    }

    /**
     * Callback method to convert the latex code
     * 
     * @since 1.0.0
     */
    static function convertLatex($treffer)
    {
        $pconf = PluginHelper::getPlugin('content', 'jatex');
        $pconf = json_decode($pconf->params);

        $class = '';
        if (!empty($treffer[1])) {

            $pieces = explode(',', $treffer[1]);

            foreach ($pieces as $piece) {
                switch ($piece) {
                    case "inline":
                        $class = "jatex-inline";
                        $css = ".jatex-inline{display:inline;}
                            .jatex-inline div.MathJax_Display{display: inline !important; width: auto;}";
                        Factory::getDocument()
                            ->addStyleDeclaration($css);
                        break;
                }
            }
        }

        $html  = '';
        $style = '';
        if ($pconf->usetexrender == 'mathjax') {
            $html .= "<div class=\"latex {$class}\" {$style}>\[" . $treffer[2] . "\]</div>";
        }

        if ($pconf->usetexrender == 'katex') {
            $html .= "<span class=\"jatex {$class}\" {$style}>
                " . $treffer[2] . "
            </span>";

        }

        return $html;
    }

    /**
     * this will be called whenever the onContentPrepare event is triggered
     * 
     * @since 2.0.0
     */
    public function replaceShortcodes(Event $event): void
    {
        if (!$this->getApplication()->isClient(identifier: 'site')) {
            return;
        }

        [$context, $article, $params, $page] = array_values(array: $event->getArguments());

        if (
            $context !== "com_content.article"
            && $context !== "com_content.featured"
            && $context !== "com_content.category"
        )
            return;

        $text = preg_replace_callback(
            pattern: "/\{jatex(?: options:)??(.*)\}((?:.|\n)*)\{\/jatex\}/U",
            callback: ['SchuWeb\Plugin\Content\JaTeX\Extension\JaTeX', 'convertLatex'],
            subject: $article->text
        );

        if ($text != NULL) {
            $article->text = $text;
        } else {
            //TODO add Log entry on faile
        }

        switch ($this->params->get('usetexrender')) {
            case 'mathjax':
                $this->replaceShortcodesMathjax();
                break;
            case 'katex':
                $this->replaceShortcodesKatex();
                break;
        }
    }

    /**
     * this will be called whenever the onContentPrepare event is triggered
     * 
     * @since 2.1.0
     */
    private function replaceShortcodesMathjax()
    {
        $wa = $this->getApplication()->getDocument()->getWebAssetManager();

        if ($this->params->get('mathjaxcdn') !== 'cdn') {
            $wa->useScript('plg_jatex.mathjax');
        } elseif ($this->params->get('mathjaxcdnsource') === 'url' && $this->params->get('mathjax')) {
            $wa->registerAndUseScript(
                'plg_jatex.mathjax.url',
                $this->params->get('mathjax'),
                [],
                ['id' => 'MathJax-script', 'async' => true],
                ['plg_jatex.mathjax.config']
            );
        } else {
            $wa->useScript('plg_jatex.mathjax.cdn');
        }

        Factory::getDocument()
            ->addScriptDeclaration("
		    function jatex() {
		        var elements = document.querySelectorAll('.latex');
		        Array.prototype.forEach.call(elements, function(item, index){
					item.style.display = '';
				});
		    };
		    
		    function ready(fn) {
                if (document.attachEvent ? document.readyState === \"complete\" : document.readyState !== \"loading\"){
                    fn();
                } else {
                    document.addEventListener('DOMContentLoaded', fn);
                }
			};
			
			ready(jatex);
			"
            );
    }

    /**
     * this will be called whenever the onContentPrepare event is triggered
     * 
     * @since 2.1.0
     */
    private function replaceShortcodesKatex()
    {
        $wa  = $this->getApplication()->getDocument()->getWebAssetManager();
        $cdn = $this->params->get('katexcdn') === 'cdn' ? '.cdn' : '';

        $wa->useStyle('plg_jatex.katex.css' . $cdn)
            ->useScript('plg_jatex.katex.js' . $cdn);

        $wa->useScript('plg_jatex.katexdo.js');
    }
}
