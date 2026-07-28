'use strict';

// Whole-page fade-in/out on navigation is handled globally by layout.js -
// this just adds a small entrance transition for the password form card
// itself, matching the same pattern used on the Announcements page.
const settingsCard = document.querySelector('.al-form-card');
if (settingsCard) {
  settingsCard.style.opacity = '0';
  settingsCard.style.transform = 'translateY(8px)';
  settingsCard.style.transition = 'opacity .35s ease, transform .35s ease';
  setTimeout(() => {
    settingsCard.style.opacity = '1';
    settingsCard.style.transform = 'none';
  }, 80);
}