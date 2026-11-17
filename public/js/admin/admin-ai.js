window.adminAiOpen    = false;   // every page starts with the panel closed
window.adminAiHistory = [];      // reloaded from the server when the panel opens

// Load the saved conversation once, so the panel shows the same chat as Messages.
window.loadAdminAiHistory = async function () {
  const container = document.getElementById('adminAiMessages');
  if (!container || container.dataset.loaded || !window.__AI_ROUTES__) return;
  container.dataset.loaded = '1';
  try {
    const res  = await fetch(window.__AI_ROUTES__.history, { headers: { Accept: 'application/json' } });
    const data = await res.json();
    const list = (data.messages || []).slice(-20);
    if (!list.length) return;
    const qa = document.getElementById('aiQuickActions');
    if (qa) qa.style.display = 'none';
    list.forEach(m => window.appendAiMessage(m.content, m.role));
    window.adminAiHistory = list.map(m => ({ role: m.role, content: m.content }));
  } catch (e) { /* the panel still works without the history */ }
};

// A small notice in the corner (admin pages have no shared toast).
window.adminAiNotice = function (text) {
  document.getElementById('adminAiNotice')?.remove();
  const el = document.createElement('div');
  el.id = 'adminAiNotice';
  el.setAttribute('role', 'status');
  el.style.cssText = 'position:fixed;right:24px;bottom:24px;z-index:10001;max-width:360px;padding:12px 16px;border-radius:12px;background:#1f2430;color:#fff;font-size:13px;line-height:1.5;box-shadow:0 12px 32px rgba(0,0,0,.25);';
  el.textContent = text;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 6000);
};

// Hide the assistant button for this admin (Settings → AI Assistant brings it back).
window.hideAdminAI = async function () {
  if (!window.__AI_ROUTES__) return;
  try {
    const res = await fetch(window.__AI_ROUTES__.visibility, {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify({ visible: false }),
    });
    if (!res.ok) throw new Error();
    const data = await res.json();
    document.getElementById('adminAiPanel')?.remove();
    document.getElementById('adminAiFab')?.remove();
    window.adminAiOpen = false;
    window.adminAiNotice(data.message);
  } catch (e) {
    window.adminAiNotice('The assistant could not be hidden. Please try again.');
  }
};

window.toggleAdminAI = function() {
  window.adminAiOpen = !window.adminAiOpen;
  if (window.adminAiOpen) window.loadAdminAiHistory();
  const panel = document.getElementById('adminAiPanel');
  const icon  = document.getElementById('adminAiFabIcon');
  if (window.adminAiOpen) {
    panel.style.opacity = '1'; panel.style.pointerEvents = 'all';
    panel.style.transform = 'translateY(0) scale(1)';
    if (icon) icon.className = 'fa fa-xmark';
    document.getElementById('adminAiInput')?.focus();
  } else {
    panel.style.opacity = '0'; panel.style.pointerEvents = 'none';
    panel.style.transform = 'translateY(20px) scale(0.95)';
    if (icon) icon.className = 'fa fa-robot';
  }
};

window.aiQuickSend = function(text) {
  const input = document.getElementById('adminAiInput');
  if (input) input.value = text;
  window.sendAdminAI();
};

window.appendAiMessage = function(text, role) {
  const container = document.getElementById('adminAiMessages');
  if (!container) return;
  const isAI = role === 'assistant';
  const wrap = document.createElement('div');
  wrap.style.cssText = `display:flex;gap:10px;align-items:flex-start;${!isAI ? 'flex-direction:row-reverse;' : ''}`;
  const avatar = document.createElement('div');
  avatar.style.cssText = `width:30px;height:30px;border-radius:50%;flex-shrink:0;display:grid;place-items:center;font-size:13px;color:#fff;background:${isAI ? 'linear-gradient(135deg,#9b1c1c,#c41e1e)' : 'linear-gradient(135deg,#374151,#1f2937)'};`;
  avatar.innerHTML = isAI ? '<i class="fa fa-robot"></i>' : 'A';
  const bubble = document.createElement('div');
  bubble.style.cssText = `padding:10px 14px;border-radius:16px;font-size:13px;line-height:1.6;max-width:78%;white-space:pre-wrap;word-break:break-word;${isAI ? 'background:#f3f4f6;color:#111827;border-bottom-left-radius:4px;' : 'background:#9b1c1c;color:#fff;border-bottom-right-radius:4px;'}`;
  bubble.textContent = text;
  wrap.appendChild(avatar); wrap.appendChild(bubble);
  container.appendChild(wrap);
  container.scrollTop = container.scrollHeight;
};

window.appendTyping = function() {
  const container = document.getElementById('adminAiMessages');
  if (!container) return;
  const wrap = document.createElement('div');
  wrap.id = 'aiTyping';
  wrap.style.cssText = 'display:flex;gap:10px;align-items:flex-start;';
  wrap.innerHTML = `<div style="width:30px;height:30px;border-radius:50%;flex-shrink:0;background:linear-gradient(135deg,#9b1c1c,#c41e1e);display:grid;place-items:center;font-size:13px;color:#fff;"><i class="fa fa-robot"></i></div><div style="background:#f3f4f6;border-radius:16px;border-bottom-left-radius:4px;padding:12px 16px;display:flex;gap:5px;align-items:center;"><span style="width:7px;height:7px;background:#9ca3af;border-radius:50%;animation:aiDot .8s infinite;animation-delay:0s"></span><span style="width:7px;height:7px;background:#9ca3af;border-radius:50%;animation:aiDot .8s infinite;animation-delay:.2s"></span><span style="width:7px;height:7px;background:#9ca3af;border-radius:50%;animation:aiDot .8s infinite;animation-delay:.4s"></span></div>`;
  container.appendChild(wrap);
  container.scrollTop = container.scrollHeight;
  if (!document.getElementById('aiDotStyle')) {
    const s = document.createElement('style'); s.id = 'aiDotStyle';
    s.textContent = `@keyframes aiDot{0%,60%,100%{transform:translateY(0);opacity:.4}30%{transform:translateY(-5px);opacity:1}}`;
    document.head.appendChild(s);
  }
};

window.sendAdminAI = async function() {
  const input = document.getElementById('adminAiInput');
  const btn   = document.getElementById('adminAiSendBtn');
  const text  = input?.value.trim();
  if (!text) return;
  const qa = document.getElementById('aiQuickActions');
  if (qa) qa.style.display = 'none';
  input.value = ''; input.style.height = '';
  if (btn) btn.disabled = true;
  window.appendAiMessage(text, 'user');
  window.adminAiHistory.push({ role: 'user', content: text });
  window.appendTyping();
  try {
    const res = await fetch(window.__AI_ROUTES__.chat, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' },
      body: JSON.stringify({ message: text, history: window.adminAiHistory }),
    });
    document.getElementById('aiTyping')?.remove();
    if (res.ok) {
      const data = await res.json();
      const reply = data.reply || 'Sorry, I could not process that.';
      window.appendAiMessage(reply, 'assistant');
      window.adminAiHistory.push({ role: 'assistant', content: reply });
      if (window.adminAiHistory.length > 20) window.adminAiHistory = window.adminAiHistory.slice(-20);
    } else {
      const data = await res.json().catch(() => ({}));
      const msg = res.status === 429
        ? 'You have asked a lot of questions in a short time. Please wait a minute, then try again.'
        : (window.requestErrorMessage ? window.requestErrorMessage(res, data, 'Something went wrong. Please try again.') : 'Something went wrong. Please try again.');
      window.appendAiMessage(msg, 'assistant');
      window.adminAiHistory.pop();   // the unanswered question is not sent again as history
    }
  } catch(e) {
    document.getElementById('aiTyping')?.remove();
    window.appendAiMessage('Network error. Please check your connection.', 'assistant');
  } finally {
    if (btn) btn.disabled = false;
    input?.focus();
  }
};