/**
 * MathJax settings for the copy that is shipped with the plugin. Needs to run after the general settings and before
 * MathJax. Without it MathJax 4 loads its fonts from cdn.jsdelivr.net.
 */
MathJax.loader = {
    ...MathJax.loader,
    paths: {
        fonts: '[mathjax]/fonts'
    }
};
MathJax.startup = {
    ready() {
        MathJax.startup.defaultReady();
        // the SVG output and its fonts are not part of the package
        MathJax.startup.document.menu?.menu?.findID('Settings', 'Renderer', 'SVG')?.disable();
    }
};

// A visitor may have chosen SVG in the menu of an earlier version. MathJax would try to load it and show no formula.
try {
    const key = 'MathJax-Menu-Settings';
    const settings = JSON.parse(localStorage.getItem(key));
    if (settings?.renderer === 'SVG') {
        delete settings.renderer;
        localStorage.setItem(key, JSON.stringify(settings));
    }
} catch (error) {
    // no access to the storage, then MathJax has no stored settings either
}
