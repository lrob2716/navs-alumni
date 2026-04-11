document.addEventListener('turbo:load', function() {

  /* ══════════════════════════
     LIVE DATE
  ══════════════════════════ */
  const dateEl = document.getElementById('pageDate');
  if (dateEl) {
    const now = new Date();
    dateEl.textContent = now.toLocaleDateString('en-US', { weekday:'long', year:'numeric', month:'long', day:'numeric' });
  }

  /* ══════════════════════════
     DARK MODE TOGGLE
  ══════════════════════════ */
  const themeBtn  = document.getElementById('themeToggle');
  const themeIcon = document.getElementById('themeIcon');

  if (localStorage.getItem('navs-theme') === 'dark') {
    document.body.classList.add('dark');
    if (themeIcon) themeIcon.className = 'fa fa-sun';
  }

  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const isDark = document.body.classList.toggle('dark');
      themeIcon.className = isDark ? 'fa fa-sun' : 'fa fa-moon';
      localStorage.setItem('navs-theme', isDark ? 'dark' : 'light');
      themeIcon.style.transform = 'rotate(180deg)';
      setTimeout(() => { themeIcon.style.transform = 'rotate(0deg)'; themeIcon.style.transition = 'transform .4s ease'; }, 10);
    });
  }

  /* ══════════════════════════
     COUNTER ANIMATION
  ══════════════════════════ */
  function animateCounter(el) {
    const target   = parseInt(el.dataset.target, 10);
    const duration = 1500;
    const start    = performance.now();
    const update   = now => {
      const p = Math.min((now - start) / duration, 1);
      const e = 1 - Math.pow(1 - p, 4);
      el.textContent = Math.floor(e * target).toLocaleString();
      if (p < 1) requestAnimationFrame(update);
      else el.textContent = target.toLocaleString();
    };
    requestAnimationFrame(update);
  }

  const counterObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) { animateCounter(e.target); counterObs.unobserve(e.target); }
    });
  }, { threshold: 0.5 });

  document.querySelectorAll('.stat-num[data-target]').forEach(el => counterObs.observe(el));

  /* ══════════════════════════
     HAMBURGER / SIDEBAR
  ══════════════════════════ */
  const hamburger = document.getElementById('hamburger');
  const sidebar   = document.getElementById('sidebar');
  if (hamburger && sidebar) {
    hamburger.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target))
        sidebar.classList.remove('open');
    });
  }

  /* ══════════════════════════
     ACTIVE NAV + BREADCRUMB
  ══════════════════════════ */
  document.querySelectorAll('.nav-item').forEach(item => {
    item.addEventListener('click', function () {
      document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
      this.classList.add('active');
      const label = this.querySelector('.nav-label')?.textContent ?? 'Dashboard';
      const bc = document.getElementById('bcCurrent');
      if (bc) bc.textContent = label;
    });
  });

  /* ══════════════════════════
     STAT CARD STAGGER ENTRANCE
  ══════════════════════════ */
  document.querySelectorAll('.stat-card').forEach((card, i) => {
    card.style.opacity   = '0';
    card.style.transform = 'translateY(24px)';
    card.style.transition= 'opacity .5s ease, transform .5s ease, box-shadow .32s, border-color .32s';
    setTimeout(() => {
      card.style.opacity   = '1';
      card.style.transform = 'translateY(0)';
    }, 80 + i * 90);
  });

  /* ══════════════════════════
     PANEL SCROLL ENTRANCE
  ══════════════════════════ */
  const panelObs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.style.opacity   = '1';
        e.target.style.transform = 'translateY(0)';
        panelObs.unobserve(e.target);
      }
    });
  }, { threshold: 0.08 });

  document.querySelectorAll('.panel').forEach(p => {
    p.style.opacity   = '0';
    p.style.transform = 'translateY(18px)';
    p.style.transition= 'opacity .5s ease, transform .5s ease';
    panelObs.observe(p);
  });

  /* ══════════════════════════
     TABLE ROW ENTRANCE
  ══════════════════════════ */
  document.querySelectorAll('.data-table tbody tr').forEach((tr, i) => {
    tr.style.opacity   = '0';
    tr.style.transform = 'translateX(-8px)';
    tr.style.transition= 'opacity .38s ease, transform .38s ease';
    setTimeout(() => {
      tr.style.opacity   = '1';
      tr.style.transform = 'translateX(0)';
    }, 420 + i * 80);
  });

}); // end turbo:load