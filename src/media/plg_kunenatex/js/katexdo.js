document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.kunenatex').forEach(element => {
        // no shared macros: a formula must not change the formulas of other authors
        katex.render(element.textContent, element, {displayMode: true, throwOnError: false});
    });
});
