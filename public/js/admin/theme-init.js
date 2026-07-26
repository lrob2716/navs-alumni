(function () {
  if (localStorage.getItem('navs_theme') === 'dark') {
    document.documentElement.classList.add('dark');
  } else {
    document.documentElement.classList.remove('dark');
    localStorage.setItem('navs_theme', 'light');
  }
})(); 