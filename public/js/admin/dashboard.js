document.addEventListener('DOMContentLoaded', initDashboard);
document.addEventListener('turbo:load', initDashboard);

function initDashboard() {

  /* ══════════════════════════
     LIVE DATE
  ══════════════════════════ */
  const dateEl = document.getElementById('pageDate');
  if (dateEl) {
    const now = new Date();
    dateEl.textContent = now.toLocaleDateString('en-US', {
      weekday:'long', year:'numeric', month:'long', day:'numeric'
    });
  }

  /* ══════════════════════════
     DARK MODE TOGGLE
  ══════════════════════════ */
  const themeBtn  = document.getElementById('themeToggle');
  const themeIcon = document.getElementById('themeIcon');

  // Apply saved theme on load
  if (localStorage.getItem('navs-theme') === 'dark') {
    document.body.classList.add('dark');
    if (themeIcon) themeIcon.className = 'fa fa-sun';
  }

  if (themeBtn) {
    // Remove any old listeners by cloning
    const newBtn = themeBtn.cloneNode(true);
    themeBtn.parentNode.replaceChild(newBtn, themeBtn);
    const freshIcon = newBtn.querySelector('i') || document.getElementById('themeIcon');

    newBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      const isDark = document.body.classList.toggle('dark');
      const icon = document.getElementById('themeIcon');
      if (icon) {
        icon.className = isDark ? 'fa fa-sun' : 'fa fa-moon';
        icon.style.transition = 'transform .4s ease';
        icon.style.transform  = 'rotate(180deg)';
        setTimeout(() => { icon.style.transform = 'rotate(0deg)'; }, 400);
      }
      localStorage.setItem('navs-theme', isDark ? 'dark' : 'light');
    });
  }

  /* ══════════════════════════
     NOTIFICATION BELL
  ══════════════════════════ */
  const notifBtn = document.querySelector('.icon-btn[title="Notifications"]');
  const notifDropdown = document.getElementById('notifDropdown');

  if (notifBtn) {
    const newNotif = notifBtn.cloneNode(true);
    notifBtn.parentNode.replaceChild(newNotif, notifBtn);

    newNotif.addEventListener('click', function(e) {
      e.stopPropagation();
      // Create dropdown if it doesn't exist
      let dd = document.getElementById('notifDropdown');
      if (!dd) {
        dd = document.createElement('div');
        dd.id = 'notifDropdown';
        dd.style.cssText = `
          position:absolute; top:calc(100% + 10px); right:0;
          width:320px; background:var(--surface);
          border:1px solid var(--border); border-radius:14px;
          box-shadow:0 12px 40px rgba(0,0,0,0.15);
          z-index:999; overflow:hidden;
          animation: fadeDown .2s ease;
        `;
        dd.innerHTML = `
          <div style="padding:14px 18px;border-bottom:1px solid var(--border);
            display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:14px;font-weight:700;color:var(--text)">Notifications</span>
            <span style="font-size:11px;color:var(--primary);font-weight:600;cursor:pointer"
              onclick="document.getElementById('notifDropdown').remove()">Clear all</span>
          </div>
          <div style="padding:8px 0;max-height:280px;overflow-y:auto;" id="notifList">
            <div style="padding:32px 20px;text-align:center;color:var(--muted)">
              <i class="fa fa-bell" style="font-size:28px;opacity:.25;display:block;margin-bottom:8px"></i>
              <span style="font-size:13px">No new notifications</span>
            </div>
          </div>
        `;
        // Add fadeDown keyframes if not exist
        if (!document.getElementById('notifStyle')) {
          const s = document.createElement('style');
          s.id = 'notifStyle';
          s.textContent = `@keyframes fadeDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }`;
          document.head.appendChild(s);
        }
        newNotif.style.position = 'relative';
        newNotif.appendChild(dd);

        // Load pending requests as notifications
        fetch(window.location.origin + '/pending')
          .then(r => r.text())
          .then(html => {
            const parser = new DOMParser();
            const doc    = parser.parseFromString(html, 'text/html');
            const rows   = doc.querySelectorAll('#pendingBody tr[data-status="pending"]');
            const list   = document.getElementById('notifList');
            if (!list) return;
            if (rows.length === 0) return;
            list.innerHTML = '';
            rows.forEach(row => {
              const name  = row.querySelector('.pr-name-cell span')?.textContent?.trim() || 'Unknown';
              const date  = row.querySelector('.pr-date')?.textContent?.trim() || '';
              const item  = document.createElement('div');
              item.style.cssText = `padding:12px 18px;border-bottom:1px solid var(--border);
                display:flex;gap:12px;align-items:flex-start;cursor:pointer;
                transition:background .2s;`;
              item.onmouseover = () => item.style.background = 'var(--surface2)';
              item.onmouseout  = () => item.style.background = '';
              item.onclick     = () => window.location.href = '/pending';
              item.innerHTML   = `
                <div style="width:36px;height:36px;border-radius:50%;background:rgba(155,28,28,.10);
                  display:grid;place-items:center;flex-shrink:0;font-size:14px;color:var(--primary)">
                  <i class="fa fa-user-clock"></i>
                </div>
                <div>
                  <div style="font-size:13px;font-weight:600;color:var(--text)">${name} requested approval</div>
                  <div style="font-size:11px;color:var(--muted);margin-top:2px">${date}</div>
                </div>`;
              list.appendChild(item);
            });
          })
          .catch(() => {});

        // Close on outside click
        setTimeout(() => {
          document.addEventListener('click', function closeNotif(ev) {
            if (!newNotif.contains(ev.target)) {
              dd.remove();
              document.removeEventListener('click', closeNotif);
            }
          });
        }, 50);
      } else {
        dd.remove();
      }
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
     STAT CARD STAGGER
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

  /* ══════════════════════════
     ADMIN CHAT FAB (bottom right)
  ══════════════════════════ */
  const chatFab = document.querySelector('.chat-fab');
  if (chatFab) {
    const newFab = chatFab.cloneNode(true);
    chatFab.parentNode.replaceChild(newFab, chatFab);
    newFab.addEventListener('click', (e) => {
      e.preventDefault();
      window.location.href = newFab.getAttribute('href') || '/chat';
    });
  }

} // end initDashboard