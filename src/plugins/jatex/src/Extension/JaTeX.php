<?php
/**
 * JaTeX content plugin
 *
 * @version     sw.build.version
 * @copyright   Copyright (C) 2014 - 2027 Sven Schultschik. All rights reserved
 * @license     GPL-3.0-or-later
 * @author      Sven Schultschik (extensions@schultschik.de)
 * @link        extensions.schultschik.de
 */

namespace SchuWeb\Plugin\Content\JaTeX\Extension;

// No direct access
\defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Application\BeforeCompileHeadEvent;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

/**
 * Turns {jatex}…{/jatex} into markup for MathJax or KaTeX and loads the library where a formula is shown
 *
 * @since 1.0.0
 */
final class JaTeX extends CMSPlugin implements SubscriberInterface
{
    /**
     * The contexts of onContentPrepare the plugin works for
     *
     * @since __BUMP_VERSION__
     */
    private const CONTEXTS = ['com_content.article', 'com_content.featured', 'com_content.category'];

    /**
     * @return  array
     *
     * @since   2.0.0
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentPrepare'    => 'replaceShortcodes',
            'onBeforeCompileHead' => 'addLibraryForPage',
        ];
    }

    /**
     * Replaces the shortcodes in the text and requests the library if there is a formula.
     *
     * Everything has to be requested here and not later: Joomla stores it together with a cached view or module. When
     * the cached version is shown, the content plugins are not even loaded.
     *
     * @param   Event  $event  The onContentPrepare event
     *
     * @return  void
     *
     * @since   2.0.0
     */
    public function replaceShortcodes(Event $event): void
    {
        if (!$this->getApplication()->isClient('site')) {
            return;
        }

        // Extensions may still dispatch a generic event
        if ($event instanceof ContentPrepareEvent) {
            $context = $event->getContext();
            $item    = $event->getItem();
        } else {
            [$context, $item] = array_values($event->getArguments()) + [null, null];
        }

        if (!\in_array($context, self::CONTEXTS, true) || !\is_object($item) || empty($item->text)) {
            return;
        }

        // null: the text could not be processed, leave it as it is
        $item->text = preg_replace_callback(
            '/\{jatex(?: options:)?([^}]*)\}(.*?)\{\/jatex\}/s',
            fn (array $match): string => $this->render($match[2], array_map('trim', explode(',', $match[1]))),
            $item->text,
            -1,
            $count
        ) ?? $item->text;

        if (
            $count
            || $this->hasShortForm($item->text)
            // addLibraryForPage() does not run for a cached page, so be prepared for formulas next to the text
            || ($this->isMathJax() && $this->getApplication()->get('caching'))
        ) {
            $this->useLibrary();
        }
    }

    /**
     * Requests MathJax for formulas outside of the prepared text, e.g. in a title or a module next to the article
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

        if (!$app->isClient('site') || !$document instanceof HtmlDocument || !$this->isMathJax()) {
            return;
        }

        $input = $app->getInput();

        if (
            $input->get('option') === 'com_content'
            && \in_array('com_content.' . $input->get('view'), self::CONTEXTS, true)
            && $this->hasShortForm($this->flatten($document->getBuffer()))
        ) {
            $this->useLibrary();
        }
    }

    /**
     * The markup for one formula
     *
     * @param   string    $formula  The formula as it is in the text, so already HTML
     * @param   string[]  $options  The options of the shortcode
     *
     * @return  string
     *
     * @since   __BUMP_VERSION__
     */
    private function render(string $formula, array $options): string
    {
        $inline = \in_array('inline', $options, true);
        $class  = $inline ? ' jatex-inline' : '';

        if (!$this->isMathJax()) {
            return '<span class="jatex' . $class . '">' . $formula . '</span>';
        }

        return $inline
            ? '<span class="latex' . $class . '">\(' . $formula . '\)</span>'
            : '<div class="latex">\[' . $formula . '\]</div>';
    }

    /**
     * Whether MathJax would find a formula in the text. KaTeX only renders the shortcode.
     *
     * @param   string  $html  The text to check
     *
     * @return  bool
     *
     * @since   __BUMP_VERSION__
     */
    private function hasShortForm(string $html): bool
    {
        if (!$this->isMathJax()) {
            return false;
        }

        // Scripts often contain a $
        $text    = preg_replace('#<(script|style)\b.*?</\1>#is', '', $html) ?? $html;
        $pattern = '/\{jatex\}|\\\\\(|\\\\\[|\\\\begin\s*\{|\$\$' . ($this->isDollarEnabled() ? '|\$[^$]+\$' : '') . '/';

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
        $document = $this->getApplication()->getDocument();

        if (!$document instanceof HtmlDocument) {
            return;
        }

        $wa = $document->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('plg_jatex');

        if (!$this->isMathJax()) {
            $cdn = $this->params->get('katexcdn') === 'cdn' ? '.cdn' : '';

            $wa->useStyle('plg_jatex.katex.css' . $cdn)
                ->useScript('plg_jatex.katex.js' . $cdn)
                ->useScript('plg_jatex.katexdo.js');

            return;
        }

        if ($this->isDollarEnabled()) {
            $document->addScriptOptions('plg_jatex', ['dollar' => true]);
        }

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
