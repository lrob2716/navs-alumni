'use strict';

document.getElementById('alPhotoInput')?.addEventListener('change', function () {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    const src = e.target.result;
    document.querySelectorAll('.al-profile-avatar img, #alAvatarPreview').forEach(el => {
      el.src = src;
    });
  };
  reader.readAsDataURL(file);
});

window.alRemovePhoto = function () {
  const flag = document.getElementById('alRemovePhotoFlag');
  if (flag) flag.value = '1';
  document.querySelectorAll('#alAvatarPreview, #headerAvatar, #heroAvatar, #sbAvatar').forEach(el => {
    el.innerHTML = '<i class="fa fa-user"></i>';
  });
  document.getElementById('alPhotoRemove')?.style.setProperty('display', 'none');
};