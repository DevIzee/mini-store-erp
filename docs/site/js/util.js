/* util.js — petits outils partagés. Espace de noms global : window.Docs */
(function () {
  const D = (window.Docs = window.Docs || {});
  D.$ = (s, r = document) => r.querySelector(s);
  D.$$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  D.store = {
    get(k) { try { return localStorage.getItem('docs:' + k); } catch { return null; } },
    set(k, v) { try { localStorage.setItem('docs:' + k, v); } catch {} },
  };
  D.reduced = () => !!(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches);
  D.esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  D.slug = (s) => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'section';
  D.fold = (s) => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  D.icon = (name, cls = '') => `<svg class="i ${cls}" aria-hidden="true"><use href="assets/icons/sprite.svg#${name}"/></svg>`;
  D.tr = (obj, lang) => (obj && typeof obj === 'object' ? obj[lang] || obj[D.config.defaultLang] || Object.values(obj)[0] : obj) || '';
  D.fetchJSON = async (u) => { const r = await fetch(u, { cache: 'no-store' }); if (!r.ok) throw new Error(u + ' → HTTP ' + r.status); return r.json(); };
  D.fetchText = async (u) => { const r = await fetch(u, { cache: 'no-store' }); if (!r.ok) throw new Error(u + ' → HTTP ' + r.status); return r.text(); };
  /* Animation : Motion si présent et si l'utilisateur n'a pas demandé « réduire les animations ». Ne casse jamais la page. */
  D.anim = (target, keyframes, opts) => {
    try { if (D.reduced() || !window.Motion || !target) return null; return window.Motion.animate(target, keyframes, opts); } catch { return null; }
  };
  D.stagger = (s) => { try { return window.Motion.stagger(s); } catch { return 0; } };
  D.toast = (msg) => {
    const box = D.$('#toasts'); if (!box) return;
    const t = document.createElement('div'); t.className = 'toast'; t.textContent = msg; box.append(t);
    D.anim(t, { opacity: [0, 1], y: [12, 0] }, { type: 'spring', stiffness: 420, damping: 32 });
    setTimeout(() => { const a = D.anim(t, { opacity: 0, y: 8 }, { duration: 0.2 }); a && a.finished ? a.finished.then(() => t.remove(), () => t.remove()) : t.remove(); }, 2200);
  };
  D.copy = async (text, okMsg) => {
    try { await navigator.clipboard.writeText(text); }
    catch { const ta = document.createElement('textarea'); ta.value = text; ta.style.cssText = 'position:fixed;opacity:0'; document.body.append(ta); ta.select(); try { document.execCommand('copy'); } catch {} ta.remove(); }
    D.toast(okMsg || D.ui('copied'));
  };
  /* Transition de vue (même page) avec repli sans effet */
  D.transition = (fn) => { if (document.startViewTransition && !D.reduced()) return document.startViewTransition(fn).updateCallbackDone; return Promise.resolve(fn()); };
  D.transition.vt = !!document.startViewTransition;
})();
