(function () {
  var html = document.documentElement;
  try {
    if (localStorage.getItem('navs_theme') === 'dark') {
      html.classList.add('dark');
    } else {
      html.classList.remove('dark');
      localStorage.setItem('navs_theme', 'light');
    }
    // Sidebar hidden with the hamburger button (desktop): applied before the page paints.
    if (localStorage.getItem('navs_sidebar') === 'collapsed') html.classList.add('sb-collapsed');
    // No sliding until the first frame is drawn (dashboard.js removes this).
    html.classList.add('sb-preload');
  } catch (e) { /* storage blocked: defaults apply */ }
})();
