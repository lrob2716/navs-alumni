window.adminAiOpen    = window.adminAiOpen    ?? false;
window.adminAiHistory = window.adminAiHistory ?? [];

window.toggleAdminAI = function() {
  window.adminAiOpen = !window.adminAiOpen;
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
    const res = await fetch('/admin/ai-chat', {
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
      window.appendAiMessage('Something went wrong. Please try again.', 'assistant');
    }
  } catch(e) {
    document.getElementById('aiTyping')?.remove();
    window.appendAiMessage('Network error. Please check your connection.', 'assistant');
  } finally {
    if (btn) btn.disabled = false;
    input?.focus();
  }
};