// Tema dipasang sebelum halaman tampil supaya tidak berkedip. Pilihan: dark (default) | light | system.
(function () {
    var root = document.documentElement;
    function apply(pref) {
        var light = pref === 'light' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: light)').matches);
        root.classList.toggle('light', light);
        root.classList.toggle('dark', !light);
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', light ? '#F8F6F1' : '#0E0D0B');
    }
    var pref = 'dark';
    try { pref = localStorage.getItem('kalibra:theme') || 'dark'; } catch (e) {}
    apply(pref);
    window.kalibraTheme = {
        get: function () { try { return localStorage.getItem('kalibra:theme') || 'dark'; } catch (e) { return 'dark'; } },
        set: function (p) { try { localStorage.setItem('kalibra:theme', p); } catch (e) {} apply(p); window.dispatchEvent(new CustomEvent('kalibra:theme')); },
    };
    window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', function () { if (window.kalibraTheme.get() === 'system') apply('system'); });
})();
