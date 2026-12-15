/* Runs in <head> before first paint so the saved theme applies without a flash. */
(function () {
    try {
        var t = localStorage.getItem('oludnam-theme');
        if (t === 'dark' || t === 'light') {
            document.documentElement.setAttribute('data-theme', t);
        }
    } catch (e) { /* storage unavailable: keep default */ }
})();
