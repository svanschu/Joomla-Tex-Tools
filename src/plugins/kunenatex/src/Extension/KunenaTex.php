<?php
/**
 * KaTeX Kunena plugin
 *
 * @version     sw.build.version
 * @copyright   Copyright (C) 2012 - 2027 Sven Schultschik. All rights reserved
 * @license     GPL-3.0-or-later
 * @author      Sven Schultschik (extensions@schultschik.de)
 * @link        extensions.schultschik.de
 */

namespace SchuWeb\Plugin\Kunena\KunenaTex\Extension;

// No direct access
\defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Application\BeforeCompileHeadEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use Kunena\Forum\Libraries\BBCode\KunenaBBCode;

/**
 * Adds the BBCode [tex]…[/tex] to Kunena and loads MathJax or KaTeX where a formula is shown
 *
 * @since __BUMP_VERSION__
 */
final class KunenaTex extends CMSPlugin implements SubscriberInterface
{
    /**
     * @return  array
     *
     * @since   __BUMP_VERSION__
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onKunenaBbcodeConstruct' => 'addTag',
            'onBeforeCompileHead'     => 'addLibraryForPage',
        ];
    }

    /**
     * Registers the tag in the BBCode parser
     *
     * @param   Event  $event  The onKunenaBbcodeConstruct event. Kunena 7 names the argument, Kunena 6 does not.
     *
     * @return  void
     *
     * @since   __BUMP_VERSION__
     */
    public function addTag(Event $event): void
    {
        $bbcode = array_values($event->getArguments())[0] ?? null;

        if (!$bbcode instanceof KunenaBBCode) {
            return;
        }

        $bbcode->addRule(
            'tex',
            [
                'mode'          => KunenaBBCode::BBCODE_MODE_CALLBACK,
                'method'        => $this->renderTag(...),
                'allow_in'      => ['listitem', 'block', 'columns'],
                // No BBCode, links and smileys inside, and the parser escapes the text
                'content'       => KunenaBBCode::BBCODE_VERBATIM,
                'before_tag'    => 'sns',
                'after_tag'     => 'sn',
                'before_endtag' => 'sn',
                'after_endtag'  => 'sns',
                'plain_start'   => "\n",
                'plain_end'     => "\n",
            ]
        );
    }

    /**
     * Callback of the BBCode parser
     *
     * @param   KunenaBBCode  $bbcode   The parser
     * @param   int           $action   Check of the tag or output
     * @param   string        $name     The name of the tag
     * @param   mixed         $default  The value of [tex=…]
     * @param   mixed         $params   The parameters of the tag
     * @param   string        $content  The formula, already escaped
     *
     * @return  bool|string
     *
     * @since   __BUMP_VERSION__
     */
    private function renderTag($bbcode, $action, $name, $default, $params, $content): bool|string
    {
        if ($action === KunenaBBCode::BBCODE_CHECK) {
            return true;
        }

        $this->useLibrary();

        return '<div class="kunenatex">' . ($this->isMathJax() ? '\[' . $content . '\]' : $content) . "</div>\n";
    }

    /**
     * Requests MathJax for formulas in the short form, which do not need the tag
     *
     * @param   BeforeCompileHeadEvent  $event  The onBeforeCompileHead event
     *
     * @return  void
     *
     * @since   __BUMP_VERSION__
     */
    public function addLibraryForPage(BeforeCompileHeadEvent $event): void
    {
        $app      = $this->getApplication();
        $document = $event->getDocument();

        if (
            $app->isClient('site')
            && $document instanceof HtmlDocument
            && $app->getInput()->get('option') === 'com_kunena'
            && $this->isMathJax()
            && $this->hasShortForm($this->flatten($document->getBuffer()))
        ) {
            $this->useLibrary();
        }
    }

    /**
     * Whether MathJax would find a formula in the text
     *
     * @param   string  $html  The text to check
     *
     * @return  bool
     *
     * @since   __BUMP_VERSION__
     */
    private function hasShortForm(string $html): bool
    {
        // Scripts often contain a $
        $text    = preg_replace('#<(script|style)\b.*?</\1>#is', '', $html) ?? $html;
        $pattern = '/\[katex\]|\\\\\(|\\\\\[|\\\\begin\s*\{|\$\$' . ($this->isDollarEnabled() ? '|\$[^$]+\$' : '') . '/';

        // false: the text could not be checked, a library too much is better than an unreadable formula
        return preg_match($pattern, $text) !== 0;
    }

    /**
     * Joins the nested buffer of the document
     *
     * @param   mixed  $buffer  The buffer
     *
     * @return  string
     *
     * @since   __BUMP_VERSION__
     */
    private function flatten(mixed $buffer): string
    {
        return \is_array($buffer) ? implode("\n", array_map($this->flatten(...), $buffer)) : (string) $buffer;
    }

    /**
     * Loads the selected renderer
     *
     * @return  void
     *
     * @since   __BUMP_VERSION__
     */
    private function useLibrary(): void
    {
        $app = $this->getApplication();

        // Kunena also parses messages for mails and feeds
        if (!$app->isClient('site') || !$app->getDocument() instanceof HtmlDocument) {
            return;
        }

        $document = $app->getDocument();
        $wa       = $document->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('plg_kunenatex');

        if (!$this->isMathJax()) {
            $cdn = $this->params->get('katexcdn') === 'cdn' ? '.cdn' : '';

            $wa->useStyle('plg_kunenatex.katex.css' . $cdn)
                ->useScript('plg_kunenatex.katex.js' . $cdn)
                ->useScript('plg_kunenatex.katexdo.js');

            return;
        }

        if ($this->isDollarEnabled()) {
            $document->addScriptOptions('plg_kunenatex', ['dollar' => true]);
        }

        if ($this->params->get('mathjaxcdn') !== 'cdn') {
            $wa->useScript('plg_kunenatex.mathjax');
        } elseif ($this->params->get('mathjaxcdnsource') === 'url' && $this->params->get('mathjax')) {
            $wa->registerAndUseScript(
                'plg_kunenatex.mathjax.url',
                $this->params->get('mathjax'),
                [],
                ['id' => 'MathJax-script', 'async' => true],
                ['plg_kunenatex.mathjax.config']
            );
        } else {
            $wa->useScript('plg_kunenatex.mathjax.cdn');
        }
    }

    /**
     * @return  bool
     *
     * @since   __BUMP_VERSION__
     */
    private function isMathJax(): bool
    {
        return $this->params->get('usetexrender', 'mathjax') !== 'katex';
    }

    /**
     * Whether $…$ is a formula. Versions before 3.0.0 had no option and always treated it as one, so without a stored
     * value it is on. New installations store the default of the manifest (off).
     *
     * @return  bool
     *
     * @since   __BUMP_VERSION__
     */
    private function isDollarEnabled(): bool
    {
        return (bool) $this->params->get('dollarmath', 1);
    }
}
