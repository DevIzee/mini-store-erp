/* nav.js — routage par hash (#/version/langue/page:ancre), barre latérale, rendu d'une page. */
(function () {
  const D = window.Docs; const { $, $$ } = D;
  D.state = { version: null, lang: null, pageId: null, md: '', title: '' };
  D.versions = () => D.config.versions;
  D.latest = () => (D.config.versions.find((v) => v.latest) || D.config.versions[0]).id;
  D.flat = (version) => { const out = []; (D.nav[version]?.sections || []).forEach((s) => s.groups.forEach((g) => g.pages.forEach((p) => out.push({ ...p, section: s, group: g })))); return out; };
  D.hashFor = (page, anchor, o = {}) => `#/${o.version || D.state.version}/${o.lang || D.state.lang}/${page}${anchor ? ':' + anchor : ''}`;
  D.go = (hash) => { if (location.hash === hash) D.render(); else location.hash = hash; };
  D.parseRoute = () => {
    const m = location.hash.match(/^#\/([^/]+)\/([^/]+)\/([^:]*?)(?::(.*))?$/) || [];
    let version = D.versions().some((v) => v.id === m[1]) ? m[1] : D.latest();
    let lang = D.config.languages.includes(m[2]) ? m[2] : D.store.get('lang') && D.config.languages.includes(D.store.get('lang')) ? D.store.get('lang') : D.config.defaultLang;
    const pages = D.flat(version); const page = pages.find((p) => p.id === m[3]) || pages[0];
    return { version, lang, page, anchor: m[4] || '' };
  };
  const frontMatter = (src) => {
    const m = src.match(/^---\n([\s\S]*?)\n---\n?/); const fm = {};
    if (m) { m[1].split('\n').forEach((l) => { const k = l.match(/^(\w+):\s*(.*)$/); if (k) fm[k[1]] = k[2].replace(/^["']|["']$/g, ''); }); src = src.slice(m[0].length); }
    return { fm, body: src };
  };
  const dateFmt = (s, lang) => { const d = new Date(s); return isNaN(d) ? s : d.toLocaleDateString(lang, { day: 'numeric', month: 'short', year: 'numeric' }); };
  D.renderSidebar = (r) => {
    const sb = $('#sidebar'); const v = D.versions().find((x) => x.id === r.version); const sec = r.page.section;
    const sel = (cls, label, value, items) => `<div class="sel ${cls}"><button type="button" aria-haspopup="true" aria-expanded="false"><span class="lab"><small>${D.esc(label)}</small>${D.esc(value)}</span>${D.icon('chevron-down')}</button><div class="menu">${items}</div></div>`;
    const vItems = D.versions().map((x) => `<button type="button" data-version="${x.id}" class="${x.id === r.version ? 'cur' : ''}">${D.esc(x.label)}${x.latest ? ` <span class="badge">${D.esc(D.ui('latest'))}</span>` : ''}</button>`).join('');
    const sItems = D.nav[r.version].sections.map((s) => `<button type="button" data-section="${s.id}" class="${s.id === sec.id ? 'cur' : ''}">${D.esc(D.tr(s.title, r.lang))}</button>`).join('');
    let html = '';
    if (D.versions().length > 1) html += sel('ver', D.ui('version'), v.label + (v.latest ? ' · ' + D.ui('latest') : ''), vItems);
    if (D.nav[r.version].sections.length > 1) html += sel('sec', D.ui('section'), D.tr(sec.title, r.lang), sItems);
    html += sec.groups.map((g) => {
      const has = g.pages.some((p) => p.id === r.page.id); const closed = !has && D.store.get('grp:' + g.id) === 'closed';
      return `<div class="grp ${closed ? 'closed' : ''}" data-grp="${g.id}"><button type="button" aria-expanded="${!closed}">${D.esc(D.tr(g.title, r.lang))}${D.icon('chevron-down')}</button><div class="grp-body"><div>${g.pages.map((p) => `<a href="${D.hashFor(p.id, '', r)}" class="${p.id === r.page.id ? 'on' : ''}" ${p.id === r.page.id ? 'aria-current="page"' : ''}>${D.esc(D.tr(p.title, r.lang))}</a>`).join('')}</div></div></div>`;
    }).join('');
    sb.innerHTML = html;
    $('#topnav').innerHTML = D.nav[r.version].sections.map((s) => `<a href="${D.hashFor(s.groups[0].pages[0].id, '', r)}" class="${s.id === sec.id ? 'on' : ''}">${D.esc(D.tr(s.title, r.lang))}</a>`).join('');
  };
  D.render = async () => {
    const r = D.parseRoute(); const prevKey = D.state.version + D.state.lang; const first = !D.state.pageId;
    D.state.version = r.version; D.state.lang = r.lang; D.state.pageId = r.page.id; D.store.set('lang', r.lang);
    document.documentElement.lang = r.lang; D.applyStatic && D.applyStatic();
    D.renderSidebar(r);
    const page = $('#page'); page.innerHTML = '<div class="skel"><i></i><i></i><i></i><i style="width:70%"></i></div>';
    let md, fallback = false;
    try { md = await D.fetchText(`content/${r.version}/${r.lang}/${r.page.id}.md`); }
    catch (e) {
      if (r.lang !== D.config.defaultLang) { try { md = await D.fetchText(`content/${r.version}/${D.config.defaultLang}/${r.page.id}.md`); fallback = true; } catch {} }
      if (md == null) { page.innerHTML = `<h1>${D.esc(D.ui('not_found'))}</h1><p>${D.esc(String(e.message || e))}</p>`; return; }
    }
    const { fm, body0 } = (() => { const x = frontMatter(md); return { fm: x.fm, body0: x.body }; })();
    let body = body0; let title = fm.title || D.tr(r.page.title, r.lang);
    D.state.md = body; D.state.title = title; D.state.raw = md;
    const html = D.md.render(body.replace(/^\s*# .*\n/, ''));
    const stale = fm.verified && (Date.now() - new Date(fm.verified)) / 864e5 > (D.config.staleDays || 90);
    const fresh = [fm.updated ? `<span class="badge">${D.esc(D.ui('updated'))} ${D.esc(dateFmt(fm.updated, r.lang))}</span>` : '', fm.verified ? `<span class="badge ${stale ? 'old' : ''}">${D.esc(stale ? D.ui('stale') : D.ui('verified'))} ${D.esc(dateFmt(fm.verified, r.lang))}</span>` : ''].join('');
    const idx = D.flat(r.version); const i = idx.findIndex((p) => p.id === r.page.id); const prev = idx[i - 1], next = idx[i + 1];
    const bc = `${D.esc(D.tr(r.page.section.title, r.lang))} ${D.icon('chevron-right')} ${D.esc(D.tr(r.page.group.title, r.lang))}`;
    const swap = () => {
      page.innerHTML = `<div class="bc">${bc}</div><div class="title-row"><h1>${D.esc(title)}</h1>${D.copyMenu()}</div>${fresh ? `<div class="fresh">${fresh}</div>` : ''}<div class="prose">${html}</div>`;
      $('#pager').innerHTML = (prev ? `<a href="${D.hashFor(prev.id, '', r)}"><small>${D.icon('arrow-left')} ${D.esc(D.ui('prev'))}</small>${D.esc(D.tr(prev.title, r.lang))}</a>` : '') + (next ? `<a class="next" href="${D.hashFor(next.id, '', r)}"><small>${D.esc(D.ui('next'))} ${D.icon('arrow-right')}</small>${D.esc(D.tr(next.title, r.lang))}</a>` : '');
      const v = D.versions().find((x) => x.id === r.version); const bn = [];
      if (!v.latest) bn.push(`${D.esc(D.ui('old_version'))} <a href="${D.hashFor(r.page.id, '', { version: D.latest() })}">${D.esc(D.ui('go_latest'))}</a>`);
      if (fallback) bn.push(D.esc(D.ui('translation_soon')));
      $('#banner').innerHTML = bn.join('<br>');
      D.md.hydrate(page, r); D.fixLinks(page, r); D.buildToc(r);
      document.title = `${title} — ${D.config.name}`;
    };
    await D.transition(swap);
    if (!D.transition.vt) D.anim(page, { opacity: [0, 1], y: [6, 0] }, { duration: 0.25 });
    if (r.anchor && document.getElementById(r.anchor)) document.getElementById(r.anchor).scrollIntoView(); else window.scrollTo(0, 0);
    if (first) D.anim($$('#sidebar .grp-body a'), { opacity: [0, 1], x: [-6, 0] }, { delay: D.stagger(0.015), duration: 0.35 });
    if (prevKey !== r.version + r.lang) D.search && D.search.reset();
  };
  D.fixLinks = (root, r) => $$('a[data-page]', root).forEach((a) => { const [id, an] = a.dataset.page.split('#'); a.setAttribute('href', D.hashFor(id, an, r)); a.removeAttribute('data-page'); });
})();
