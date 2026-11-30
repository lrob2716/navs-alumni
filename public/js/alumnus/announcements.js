'use strict';

// Whole-page fade-in/out on navigation is handled globally by layout.js -
// this just adds a staggered entrance for the announcement cards themselves,
// so the list feels a little more alive on top of the page-level fade.
document.querySelectorAll('.al-ann-card').forEach((card, i) => {
  card.style.opacity = '0';
  card.style.transform = 'translateY(8px)';
  card.style.transition = 'opacity .35s ease, transform .35s ease';
  setTimeout(() => {
    card.style.opacity = '1';
    card.style.transform = 'none';
  }, 80 + Math.min(i, 8) * 60);   // long lists: the rest appear together
});