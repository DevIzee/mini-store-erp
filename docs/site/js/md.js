/* md.js — Markdown → HTML, avec les blocs du moteur de doc.
   Blocs : :::note|tip|warning|danger|critical [Titre] · :::steps · :::tabs (::tab Titre) · :::timeline
           ```tree · ```mermaid · ```lang title="chemin" · ::media src="…" alt="…" caption="…" capture="…" · ::video src="…" · [[terme]] · [texte](page:id#ancre) */
(function () {
  const D = window.Docs;
  const attrs = (s) => { const o = {}; String(s).replace(/(\w+)="([^"]*)"/g, (_, k, v) => (o[k] = v)); return o; };
  const parser = () => {
    const m = new marked.Marked({ gfm: true, breaks: false });
    m.use({ renderer: {
      heading({ tokens, depth }) {
        const text = this.parser.parseInline(tokens);
        const plain = tokens.map((t) => t.raw || t.text || '').join('').replace(/[`*_]/g, '');
        const id = D.slug(plain);
        return `<h${depth} id="${id}"><a class="anc" href="#" data-anchor="${id}" aria-label="#">#</a>${text}</h${depth}>`;
      },
      link({ href, title, tokens }) {
        const text = this.parser.parseInline(tokens);
        if (/^page:/.test(href)) return `<a href="${D.esc(href)}" data-page="${D.esc(href.slice(5))}">${text}</a>`;
        if (/^#/.test(href)) return `<a href="${D.esc(href)}" data-anchor="${D.esc(href.slice(1))}">${text}</a>`;
        const ext = /^https?:\/\//.test(href);
        return `<a href="${D.esc(href)}"${title ? ` title="${D.esc(title)}"` : ''}${ext ? ' target="_blank" rel="noopener noreferrer"' : ''}>${text}</a>`;
      },
      code({ text, lang }) {
        const info = String(lang || ''); const language = info.split(/\s+/)[0]; const a = attrs(info);
        if (language === 'tree') return D.tree(text);
        if (language === 'mermaid') return `<div class="code" data-mermaid><pre><code class="language-mermaid">${D.esc(text)}</code></pre></div>`;
        let body;
        try { body = language && window.hljs && hljs.getLanguage(language) ? hljs.highlight(text, { language }).value : D.esc(text); } catch { body = D.esc(text); }
        const head = a.title ? `<div class="code-h"><span>${D.esc(a.title)}</span><button class="cbtn" type="button" data-copy aria-label="Copier">${D.icon('copy')}</button></div>` : '';
        const btn = a.title ? '' : `<button class="cbtn" type="button" data-copy aria-label="Copier">${D.icon('copy')}</button>`;
        return `<div class="code">${head}<pre>${btn}<code class="hljs language-${D.esc(language)}">${body}</code></pre></div>`;
      },
    } });
    return m;
  };
  let P; const get = () => P || (P = parser());
  D.tree = (text) => {
    const rows = text.replace(/\s+$/, '').split('\n').map((l) => {
      const ind = l.match(/^ */)[0].length / 2; const raw = l.trim(); const [name, ...note] = raw.split(/\s+#\s+/);
      const dir = /\/$/.test(name);
      return `<div class="${dir ? 'd' : 'f'}" style="padding-left:${ind * 20}px">${D.icon(dir ? 'folder' : 'file')}<span>${D.esc(name)}</span>${note.length ? `<em>${D.esc(note.join(' # '))}</em>` : ''}</div>`;
    });
    return `<div class="tree">${rows.join('')}</div>`;
  };
  /* Pré-traitement : directives ::: et ::media, [[glossaire]] */
  function pre(src) {
    const out = []; const lines = src.replace(/\r\n/g, '\n').split('\n'); let i = 0;
    const inner = (stop) => { const buf = []; while (i < lines.length && !stop(lines[i])) buf.push(lines[i++]); return buf.join('\n'); };
    while (i < lines.length) {
      const l = lines[i];
      let m = l.match(/^:::(note|tip|warning|danger|critical)\s*(.*)$/);
      if (m) { i++; const body = inner((x) => /^:::\s*$/.test(x)); i++; out.push(callout(m[1], m[2], body)); continue; }
      m = l.match(/^:::(steps|timeline)\s*$/);
      if (m) { i++; const body = inner((x) => /^:::\s*$/.test(x)); i++; out.push(`<div class="${m[1] === 'steps' ? 'steps' : ''}">\n\n${m[1] === 'timeline' ? 'TIMELINE' + body : body}\n\n</div>`.replace('TIMELINE', '')); if (m[1] === 'timeline') out[out.length - 1] = out[out.length - 1].replace('<div class="">', '<div class="tl">'); continue; }
      if (/^:::tabs\s*$/.test(l)) { i++; const body = inner((x) => /^:::\s*$/.test(x)); i++; out.push(tabs(body)); continue; }
      m = l.match(/^::media\s+(.*)$/);
      if (m) { out.push(media(attrs(m[1]))); i++; continue; }
      m = l.match(/^::video\s+(.*)$/);
      if (m) { const a = attrs(m[1]); out.push(`<figure class="media"><video controls preload="metadata" src="${D.esc(a.src)}" style="width:100%;border-radius:10px"></video>${a.caption ? `<figcaption>${D.esc(a.caption)}</figcaption>` : ''}</figure>`); i++; continue; }
      if (/^```/.test(l)) { out.push(l); i++; out.push(inner((x) => /^```\s*$/.test(x))); out.push(lines[i] || '```'); i++; continue; }
      out.push(l); i++;
    }
    return out.join('\n').replace(/\[\[([^\]]+)\]\]/g, (_, t) => `<span class="gl" data-term="${D.esc(D.fold(t))}" tabindex="0">${D.esc(t)}</span>`);
  }
  const callout = (kind, title, body) => {
    const ic = { note: 'info', tip: 'tip', warning: 'warning', danger: 'danger', critical: 'danger' }[kind];
    const label = title || D.ui('callout.' + kind);
    return `<div class="callout ${kind}" role="note">${D.icon(ic)}<div><b>${D.esc(label)}</b>\n\n${body}\n\n</div></div>`;
  };
  const tabs = (body) => {
    const parts = body.split(/^::tab\s+/m).slice(1); const id = 't' + Math.random().toString(36).slice(2, 7);
    const list = parts.map((p, n) => `<button role="tab" type="button" aria-selected="${n === 0}" data-tab="${n}">${D.esc(p.split('\n')[0].trim())}</button>`).join('');
    const panels = parts.map((p, n) => `<div class="tabpanel" role="tabpanel" data-panel="${n}" ${n ? 'hidden' : ''}>\n\n${p.split('\n').slice(1).join('\n')}\n\n</div>`).join('');
    return `<div class="tabs" data-tabs="${id}"><div class="tablist" role="tablist">${list}</div>${panels}</div>`;
  };
  const media = (a) => {
    const cap = a.caption ? `<figcaption>${D.esc(a.caption)}</figcaption>` : '';
    const ph = D.esc(JSON.stringify({ src: a.src, alt: a.alt || '', capture: a.capture || '' }));
    return `<figure class="media"><img src="${D.esc(a.src)}" alt="${D.esc(a.alt || '')}" loading="lazy" data-ph="${ph}">${cap}</figure>`;
  };
  D.md = {
    render(src) { return get().parse(pre(src)); },
    /* Texte brut pour l'index de recherche */
    plain(src) { return src.replace(/```[\s\S]*?```/g, ' ').replace(/^:::.*$/gm, ' ').replace(/::(media|video|tab)\b.*$/gm, ' ').replace(/\[\[([^\]]+)\]\]/g, '$1').replace(/\[([^\]]+)\]\([^)]*\)/g, '$1').replace(/[#*_`>|~-]+/g, ' ').replace(/\s+/g, ' ').trim(); },
    headings(src) { const hs = []; let fence = false; src.split('\n').forEach((l) => { if (/^```/.test(l)) fence = !fence; const m = !fence && l.match(/^(#{2,3})\s+(.*)$/); if (m) { const t = m[2].replace(/[`*_]/g, '').trim(); hs.push({ level: m[1].length, text: t, id: D.slug(t) }); } }); return hs; },
  };
  /* Après insertion dans le DOM : placeholders de médias, onglets, copier, glossaire, Mermaid, schémas SVG */
  D.md.hydrate = (root, ctx) => {
    D.$$('img[data-ph]', root).forEach((img) => {
      img.addEventListener('error', () => {
        const d = JSON.parse(img.dataset.ph); const box = document.createElement('div'); box.className = 'media-ph';
        box.innerHTML = `${D.icon('image')}<div><b>${D.ui('media.todo')}</b><br>${D.ui('media.file')} <code>${D.esc(d.src)}</code>${d.capture ? `<br>${D.ui('media.what')} ${D.esc(d.capture)}` : ''}<br>${D.ui('media.format')}</div>`;
        img.replaceWith(box);
      }, { once: true });
      img.addEventListener('click', () => D.lightbox(img.currentSrc || img.src, img.alt));
    });
    D.$$('.tabs', root).forEach((tb) => {
      const key = 'tab:' + D.$$('[data-tab]', tb).map((b) => D.slug(b.textContent)).join('|');
      const pick = (n) => { D.$$('[data-tab]', tb).forEach((b, k) => b.setAttribute('aria-selected', String(k === n))); D.$$('[data-panel]', tb).forEach((p, k) => (p.hidden = k !== n)); };
      const saved = parseInt(D.store.get(key), 10); if (!isNaN(saved) && D.$$('[data-tab]', tb)[saved]) pick(saved);
      tb.addEventListener('click', (e) => { const b = e.target.closest('[data-tab]'); if (b) { pick(+b.dataset.tab); D.store.set(key, b.dataset.tab); } });
    });
    D.$$('.tl', root).forEach((tl) => { const ol = D.$('ul,ol', tl); if (ol) ol.className = 'timeline'; });
    D.$$('[data-mermaid]', root).forEach(D.mermaid);
    D.$$('svg.draw', root).forEach((svg) => {
      const els = D.$$('path,line,polyline,circle,rect', svg);
      els.forEach((p) => { try { const L = p.getTotalLength ? p.getTotalLength() : 0; if (L) { p.style.strokeDasharray = L; p.style.strokeDashoffset = L; } } catch {} });
      const run = () => D.anim(els.filter((p) => p.style.strokeDasharray), { strokeDashoffset: 0 }, { duration: 1.2, delay: D.stagger(0.12), ease: 'easeOut' }) || els.forEach((p) => (p.style.strokeDashoffset = 0));
      if ('IntersectionObserver' in window) { const io = new IntersectionObserver((en) => { if (en[0].isIntersecting) { io.disconnect(); run(); } }); io.observe(svg); } else run();
    });
  };
  D.mermaid = async (box) => {
    const code = D.$('code', box).textContent; const url = D.config.mermaidCdn;
    if (!url || !navigator.onLine) return box.insertAdjacentHTML('afterbegin', `<div class="code-h"><span>${D.ui('mermaid.offline')}</span></div>`);
    try {
      if (!window.mermaid) await new Promise((ok, ko) => { const s = document.createElement('script'); s.src = url; s.onload = ok; s.onerror = ko; document.head.append(s); });
      mermaid.initialize({ startOnLoad: false, theme: document.documentElement.dataset.theme === 'dark' ? 'dark' : 'neutral', securityLevel: 'strict' });
      const { svg } = await mermaid.render('m' + Math.random().toString(36).slice(2), code); box.className = 'mermaid-out'; box.innerHTML = svg;
    } catch { box.insertAdjacentHTML('afterbegin', `<div class="code-h"><span>${D.ui('mermaid.offline')}</span></div>`); }
  };
})();
