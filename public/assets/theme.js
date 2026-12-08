(function () {
  try {
    var theme = localStorage.getItem('linkkeeper_theme');
    if (theme === 'dark' || (!theme && matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    }
  } catch (error) {
    document.documentElement.classList.remove('dark');
  }
})();
