/* search.js — recherche plein texte (MiniSearch, dans le navigateur, hors ligne) + palette de commandes Ctrl/Cmd+K */
(function () {
  const D = window.Docs; const { $, $$ } = D;
  let built = null, building = null, sel = 0, rows = [];
  D.search = { reset() { built = null; building = null; } };
  const build = () => building || (building = (async () => {
    const r = D.parseRoute(); const pages = D.flat(r.version); const docs = [];
    const q = pages.slice(); const worker = async () => { while (q.length) { const p = q.shift(); let md = ''; try { md = await D.fetchText(`content/${r.version}/${r.lang}/${p.id}.md`); } catch { try { md = await D.fetchText(`content/${r.version}/${D.config.defaultLang}/${p.id}.md`); } catch {} }
      md = md.replace(/^---\n[\s\S]*?\n---\n?/, ''); docs.push({ id: p.id, title: D.tr(p.title, r.lang), group: D.tr(p.group.title, r.lang), headings: D.md.headings(md).map((h) => h.text).join(' · '), text: D.md.plain(md) }); } };
    await Promise.all([worker(), worker(), worker(), worker()]);
    const ms = new MiniSearch({ fields: ['title', 'headings', 'text'], storeFields: ['title', 'group', 'text'], processTerm: (t) => D.fold(t), searchOptions: { boost: { title: 4, headings: 2 }, prefix: true, fuzzy: 0.2 } });
    ms.addAll(docs); built = { ms, r }; return built;
  })());
  const actions = () => {
    const r = D.parseRoute(); const dark = document.documentElement.dataset.theme === 'dark'; const a = [
      { id: 'theme', label: dark ? D.ui('theme_light') : D.ui('theme_dark'), icon: dark ? 'sun' : 'moon', run: () => D.toggleTheme() },
      { id: 'copymd', label: D.ui('copy_md'), icon: 'copy', run: () => D.copyMarkdown() },
      { id: 'viewmd', label: D.ui('view_md'), icon: 'external', run: () => D.viewMarkdown() },
      { id: 'copylink', label: D.ui('copy_link'), icon: 'link', run: () => D.copy(location.href, D.ui('link_copied')) },
    ];
    D.config.languages.filter((l) => l !== r.lang).forEach((l) => a.push({ id: 'lang-' + l, label: `${D.ui('switch_lang')} (${l.toUpperCase()})`, icon: 'globe', run: () => D.setLang(l) }));
    D.versions().filter((v) => v.id !== r.version).forEach((v) => a.push({ id: 'ver-' + v.id, label: `${D.ui('go_version')} ${v.label}`, icon: 'book', run: () => D.go(D.hashFor(r.page.id, '', { version: v.id })) }));
    return a;
  };
  const snippet = (text, terms) => {
    const f = D.fold(text); let pos = -1; for (const t of terms) { const k = f.indexOf(t); if (k >= 0 && (pos < 0 || k < pos)) pos = k; }
    const s = Math.max(0, (pos < 0 ? 0 : pos) - 40); let ex = text.slice(s, s + 130); let out = D.esc(ex);
    terms.forEach((t) => { if (t.length > 1) out = out.replace(new RegExp('(' + t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig'), '<mark>$1</mark>'); });
    return (s > 0 ? '… ' : '') + out + (s + 130 < text.length ? ' …' : '');
  };
  const paint = (groups) => {
    rows = []; let html = '';
    groups.forEach((g) => { if (!g.items.length) return; html += `<div class="pres-h" role="presentation">${D.esc(g.title)}</div>`; g.items.forEach((it) => { rows.push(it); html += `<button class="pr" role="option" type="button" data-i="${rows.length - 1}" aria-selected="false"><span class="ic">${D.icon(it.icon)}</span><span class="t"><span>${it.html || D.esc(it.label)}</span>${it.sn ? `<span class="sn">${it.sn}</span>` : ''}</span>${it.hint ? `<small>${D.esc(it.hint)}</small>` : ''}</button>`; }); });
    $('#pres').innerHTML = html || `<div class="pempty">${D.esc(D.ui('nothing'))}</div>`; sel = 0; mark();
  };
  const mark = () => { $$('#pres .pr').forEach((b, i) => { b.setAttribute('aria-selected', String(i === sel)); if (i === sel) b.scrollIntoView({ block: 'nearest' }); }); $('#pin').setAttribute('aria-activedescendant', ''); };
  const update = async () => {
    const q = $('#pin').value.trim(); const acts = actions(); const cmdOnly = q.startsWith('>'); const term = cmdOnly ? q.slice(1).trim() : q;
    const act = acts.filter((a) => !term || D.fold(a.label).includes(D.fold(term))).map((a) => ({ ...a, hint: '' }));
    if (cmdOnly || !q) {
      const r = D.parseRoute(); const top = !q ? D.flat(r.version).slice(0, 5).map((p) => ({ icon: 'file', label: D.tr(p.title, r.lang), hint: D.tr(p.group.title, r.lang), run: () => D.go(D.hashFor(p.id, '', r)) })) : [];
      return paint([{ title: D.ui('pages'), items: top }, { title: D.ui('actions'), items: act }]);
    }
    const b = await build(); const terms = D.fold(q).split(/\s+/).filter(Boolean);
    let res = b.ms.search(q, { combineWith: 'AND' }); if (!res.length) res = b.ms.search(q, { combineWith: 'OR' });
    const pages = res.slice(0, 8).map((x) => ({ icon: 'file', label: x.title, html: D.esc(x.title), sn: snippet(x.text, terms), hint: x.group, run: () => D.go(D.hashFor(x.id, '', b.r)) }));
    paint([{ title: D.ui('pages'), items: pages }, { title: D.ui('actions'), items: act.slice(0, 4) }]);
  };
  D.openPalette = () => { const dlg = $('#palette'); if (dlg.open) return; try { dlg.showModal(); } catch { dlg.setAttribute('open', ''); } $('#pin').value = ''; update(); $('#pin').focus(); D.anim($('.pl', dlg), { opacity: [0, 1], y: [-14, 0], scale: [0.98, 1] }, { type: 'spring', stiffness: 520, damping: 34 }); build(); };
  D.closePalette = () => { const dlg = $('#palette'); try { dlg.close(); } catch { dlg.removeAttribute('open'); } };
  D.initPalette = () => {
    const dlg = $('#palette'); const pin = $('#pin');
    pin.addEventListener('input', update);
    dlg.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') { e.preventDefault(); sel = (sel + 1) % Math.max(rows.length, 1); mark(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = (sel - 1 + rows.length) % Math.max(rows.length, 1); mark(); }
      else if (e.key === 'Enter') { e.preventDefault(); const it = rows[sel]; if (it) { D.closePalette(); it.run(); } }
    });
    dlg.addEventListener('click', (e) => { if (e.target === dlg) return D.closePalette(); const b = e.target.closest('.pr'); if (b) { const it = rows[+b.dataset.i]; D.closePalette(); it && it.run(); } });
    document.addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); dlg.open ? D.closePalette() : D.openPalette(); } else if (e.key === '/' && !/input|textarea/i.test(document.activeElement.tagName) && !dlg.open) { e.preventDefault(); D.openPalette(); } });
    $('#open-search').addEventListener('click', D.openPalette);
  };
})();
