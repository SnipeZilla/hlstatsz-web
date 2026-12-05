/*
 * Loaded at the end of the page of the plugin. t() is the site's: the strings of the plugin in the language of the
 * visitor.
 */
(function () {
    const form = document.querySelector('.example-form');
    if (!form) return;
    // Once is enough: the button is off while the form is sent
    form.addEventListener('submit', () => setTimeout(() => { form.querySelector('button').disabled = true; }));
})();
