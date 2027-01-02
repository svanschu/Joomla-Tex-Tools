/**
 * General MathJax settings, needs to run before MathJax
 */
MathJax = {
    loader: {
        // The formulas are written by visitors: no scripts in links, no styles that cover the page
        load: ['ui/safe']
    },
    tex: {
        inlineMath: [['[katex]', '[/katex]'], ['\\(', '\\)']]
    }
};

// Setting "Formulas with $…$" of the plugin
if (Joomla.getOptions('plg_kunenatex', {}).dollar) {
    MathJax.tex.inlineMath.push(['$', '$']);
}
