/**
 * General MathJax settings, needs to run before MathJax
 */
MathJax = {
    tex: {
        inlineMath: [['{jatex}', '{/jatex}'], ['\\(', '\\)']]
    }
};

// Setting "Formulas with $…$" of the plugin
if (Joomla.getOptions('plg_jatex', {}).dollar) {
    MathJax.tex.inlineMath.push(['$', '$']);
}
