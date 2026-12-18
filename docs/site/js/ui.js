/* ui.js — thème, langue, menus, copie de page, sommaire, lightbox, glossaire, pied de page, barre de lecture. */
(function () {
  const D = window.Docs; const { $, $$ } = D;
  D.ui = (k) => { const s = D.strings || {}; const l = (D.state && D.state.lang) || (D.config && D.config.defaultLang) || 'fr'; return (s[l] && s[l][k]) ?? (s[D.config && D.config.defaultLang] && s[D.config.defaultLang][k]) ?? k; };
  D.setTheme = (t) => { document.documentElement.dataset.theme = t; D.store.set('theme', t); D.applyStatic(); };
  D.toggleTheme = () => D.transition(() => D.setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'));
  D.setLang = (l) => D.go(D.hashFor(D.state.pageId || '', '', { lang: l }));
  D.applyStatic = () => {
    const dark = document.documentElement.dataset.theme === 'dark'; const tb = $('#theme-btn');
    if (tb) { tb.innerHTML = D.icon(dark ? 'sun' : 'moon'); tb.setAttribute('aria-label', dark ? D.ui('theme_light') : D.ui('theme_dark')); tb.title = tb.getAttribute('aria-label'); }
    const lb = $('#lang-btn'); if (lb) { lb.textContent = (D.state.lang || D.config.defaultLang).toUpperCase(); lb.setAttribute('aria-label', D.ui('switch_lang')); lb.title = D.ui('switch_lang'); lb.hidden = D.config.languages.length < 2; }
    const sb = $('#open-search'); if (sb) { $('span', sb).textContent = D.ui('search_btn'); sb.setAttribute('aria-label', D.ui('search_btn')); }
    $('#pin') && ($('#pin').placeholder = D.ui('search_ph'));
    $('#burger') && $('#burger').setAttribute('aria-label', D.ui('menu'));
    $('.skip') && ($('.skip').textContent = D.ui('skip'));
    const rl = $('#repo-link'); if (rl) { rl.setAttribute('aria-label', D.ui('repo')); rl.title = D.ui('repo'); }
    $('#pf-nav') && ($('#pf-nav').textContent = D.ui('hint_nav')); $('#pf-open') && ($('#pf-open').textContent = D.ui('hint_open')); $('#pf-close') && ($('#pf-close').textContent = D.ui('hint_close'));
    D.footer();
  };
  D.copyMenu = () => `<div class="cp"><button type="button" data-act="copy-md">${D.icon('copy')}${D.esc(D.ui('copy_page'))}</button><button type="button" data-act="cp-menu" aria-haspopup="true" aria-expanded="false" aria-label="${D.esc(D.ui('more'))}">${D.icon('chevron-down')}</button>
    <div class="menu"><button type="button" data-act="copy-md">${D.icon('copy')}<span>${D.esc(D.ui('copy_md'))}</span></button><button type="button" data-act="view-md">${D.icon('external')}<span>${D.esc(D.ui('view_md'))}</span></button><button type="button" data-act="copy-link">${D.icon('link')}<span>${D.esc(D.ui('copy_link'))}</span></button></div></div>`;
  const llmText = () => `# ${D.state.title}\n\nSource: ${location.href.split('#')[0]}${location.hash}\n\n${D.state.md.replace(/^\s*# .*\n/, '')}`;
  D.copyMarkdown = () => D.copy(llmText(), D.ui('copied_md'));
  D.viewMarkdown = () => { const url = URL.createObjectURL(new Blob([llmText()], { type: 'text/plain;charset=utf-8' })); window.open(url, '_blank', 'noopener'); setTimeout(() => URL.revokeObjectURL(url), 60000); };
  D.buildToc = (r) => {
    const hs = $$('#page .prose h2, #page .prose h3'); const el = $('#toc');
    const edit = D.config.repo && D.config.repo.editPattern ? D.config.repo.editPattern.replace('{version}', r.version).replace('{lang}', r.lang).replace('{page}', r.page.id) : '';
    el.innerHTML = `<div class="toc-in"><div class="toc-ind"></div><b>${D.esc(D.ui('on_this_page'))}</b>${hs.map((h) => `<a href="${D.hashFor(r.page.id, h.id, r)}" class="${h.tagName === 'H3' ? 'l3' : ''}" data-id="${h.id}">${D.esc(h.textContent.replace(/^#/, ''))}</a>`).join('')}</div>
      <div class="toc-links">${edit ? `<a href="${D.esc(edit)}" target="_blank" rel="noopener">${D.icon('repo')}${D.esc(D.ui('edit_page'))}</a>` : ''}</div>`;
    D.spy = () => {
      const links = $$('.toc-in a', el); if (!links.length) return; let cur = hs[0];
      hs.forEach((h) => { if (h.getBoundingClientRect().top <= 120) cur = h; });
      links.forEach((a) => a.classList.toggle('on', a.dataset.id === cur.id));
      const on = $('.toc-in a.on', el); const ind = $('.toc-ind', el); if (on && ind) { ind.style.height = on.offsetHeight + 'px'; ind.style.transform = `translateY(${on.offsetTop}px)`; }
    };
    D.spy();
  };
  D.lightbox = (src, alt) => { const d = $('#lightbox'); $('img', d).src = src; $('img', d).alt = alt || ''; try { d.showModal(); } catch { d.setAttribute('open', ''); } D.anim($('img', d), { opacity: [0, 1], scale: [0.94, 1] }, { type: 'spring', stiffness: 380, damping: 30 }); };
  D.footer = () => {
    const c = D.config, f = c.footer; const el = $('#footer'); if (!f || !el) return; const l = (D.state && D.state.lang) || c.defaultLang;
    const href = (h) => (/^page:/.test(h) ? D.hashFor(h.slice(5), '', { version: D.state.version || D.latest(), lang: l }) : h);
    const cols = (f.columns || []).map((col) => `<div><h3>${D.esc(D.tr(col.title, l))}</h3><ul>${col.links.map((k) => `<li><a href="${D.esc(href(k.href))}"${/^https?:/.test(k.href) ? ' target="_blank" rel="noopener"' : ''}>${D.esc(D.tr(k.label, l))}</a></li>`).join('')}</ul></div>`).join('');
    const soc = (f.social || []).map((s) => `<a class="ib" href="${D.esc(s.href)}" target="_blank" rel="noopener" aria-label="${D.esc(s.label)}">${D.icon(s.icon)}</a>`).join('');
    el.innerHTML = `<div class="fi"><div class="about"><a class="brand" href="#/"><img src="${D.esc(c.logo)}" alt="">${D.esc(c.name)}</a><p>${D.esc(D.tr(c.tagline, l))}</p><div class="social">${soc}</div></div>${cols}</div>
      <div class="fb"><span>${D.esc(D.tr(f.legal, l))}</span><span>${D.esc(D.ui('version'))} ${D.esc(c.version || '')}${c.updated ? ' · ' + D.esc(D.ui('updated')) + ' ' + D.esc(c.updated) : ''}</span></div>`;
  };
  D.initUI = () => {
    document.addEventListener('click', (e) => {
      const t = e.target;
      if (!t.closest('.sel') && !t.closest('.cp')) $$('.sel.open,.cp.open').forEach((x) => { x.classList.remove('open'); const b = $('button', x); b && b.setAttribute('aria-expanded', 'false'); });
      let b;
      if ((b = t.closest('#theme-btn'))) return D.toggleTheme();
      if ((b = t.closest('#lang-btn'))) { const ls = D.config.languages; return D.setLang(ls[(ls.indexOf(D.state.lang) + 1) % ls.length]); }
      if ((b = t.closest('#burger'))) return document.body.classList.toggle('nav-open');
      if (document.body.classList.contains('nav-open') && (t.closest('#sidebar a') || t === document.body)) document.body.classList.remove('nav-open');
      if ((b = t.closest('.sel > button'))) { const s = b.parentElement; const open = !s.classList.contains('open'); $$('.sel.open').forEach((x) => x.classList.remove('open')); s.classList.toggle('open', open); b.setAttribute('aria-expanded', String(open)); return; }
      if ((b = t.closest('[data-version]'))) return D.go(D.hashFor(D.state.pageId, '', { version: b.dataset.version }));
      if ((b = t.closest('[data-section]'))) { const s = D.nav[D.state.version].sections.find((x) => x.id === b.dataset.section); return D.go(D.hashFor(s.groups[0].pages[0].id)); }
      if ((b = t.closest('.grp > button'))) { const g = b.parentElement; g.classList.toggle('closed'); b.setAttribute('aria-expanded', String(!g.classList.contains('closed'))); return D.store.set('grp:' + g.dataset.grp, g.classList.contains('closed') ? 'closed' : 'open'); }
      if ((b = t.closest('[data-act]'))) {
        const a = b.dataset.act;
        if (a === 'cp-menu') { const c = b.closest('.cp'); c.classList.toggle('open'); b.setAttribute('aria-expanded', String(c.classList.contains('open'))); return; }
        $$('.cp.open').forEach((x) => x.classList.remove('open'));
        if (a === 'copy-md') return D.copyMarkdown(); if (a === 'view-md') return D.viewMarkdown(); if (a === 'copy-link') return D.copy(location.href, D.ui('link_copied'));
      }
      if ((b = t.closest('[data-copy]'))) { const code = $('code', b.closest('pre')); D.copy(code.textContent, D.ui('copied')); b.innerHTML = D.icon('check'); D.anim(b, { scale: [0.8, 1] }, { type: 'spring', stiffness: 500, damping: 18 }); setTimeout(() => (b.innerHTML = D.icon('copy')), 1400); return; }
      if ((b = t.closest('a.anc'))) { e.preventDefault(); const id = b.dataset.anchor; D.copy(location.origin + location.pathname + D.hashFor(D.state.pageId, id), D.ui('link_copied')); const el = document.getElementById(id); el && el.scrollIntoView(); return; }
      if ((b = t.closest('#page a[data-anchor]'))) { e.preventDefault(); const el = document.getElementById(b.dataset.anchor); el && el.scrollIntoView(); return; }
      if ((b = t.closest('#lightbox'))) { try { b.close(); } catch { b.removeAttribute('open'); } }
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { document.body.classList.remove('nav-open'); $$('.sel.open,.cp.open').forEach((x) => x.classList.remove('open')); } });
    let tip; const showTip = (e) => { const g = e.target.closest && e.target.closest('.gl'); if (!g) return; const def = D.glossary && D.glossary[g.dataset.term]; if (!def) return; tip = tip || $('#gl-tip'); tip.textContent = D.tr(def, D.state.lang); const r = g.getBoundingClientRect(); tip.style.left = Math.max(8, Math.min(r.left, innerWidth - 336)) + 'px'; tip.style.top = r.bottom + 8 + 'px'; tip.style.opacity = 1; };
    const hideTip = (e) => { if (tip && e.target.closest && e.target.closest('.gl')) tip.style.opacity = 0; };
    document.addEventListener('mouseover', showTip); document.addEventListener('mouseout', hideTip); document.addEventListener('focusin', showTip); document.addEventListener('focusout', hideTip);
    let tick = false; window.addEventListener('scroll', () => { if (tick) return; tick = true; requestAnimationFrame(() => { tick = false; const h = document.documentElement; $('#progress').style.transform = `scaleX(${Math.min(1, h.scrollTop / Math.max(1, h.scrollHeight - h.clientHeight))})`; D.spy && D.spy(); }); }, { passive: true });
  };
})();
