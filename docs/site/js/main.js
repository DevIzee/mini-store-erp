/* main.js — démarrage. Fichier classique (pas de module) pour pouvoir afficher un message même en double-clic (file://). */
(function () {
  const D = window.Docs; const { $ } = D;
  const msg = (html) => { document.body.innerHTML = `<div class="localmsg">${html}</div>`; };
  if (location.protocol === 'file:') {
    return msg(`<h1 style="font-size:24px">Page ouverte par double-clic</h1><p>Le navigateur bloque la lecture des autres fichiers dans ce mode. Double-cliquez sur <code>ouvrir-doc-en-local.bat</code> (dans le dossier au-dessus de <code>site</code>), ou envoyez le dossier <code>site</code> chez votre hébergeur.</p>
      <h2 style="font-size:20px">Opened by double-click</h2><p>The browser blocks reading other files in this mode. Double-click <code>ouvrir-doc-en-local.bat</code> (in the folder above <code>site</code>), or upload the <code>site</code> folder to your host.</p>`);
  }
  (async () => {
    try {
      [D.config, D.nav, D.strings] = await Promise.all([D.fetchJSON('config.json'), D.fetchJSON('nav.json'), D.fetchJSON('ui.json')]);
      try { D.glossary = await D.fetchJSON('glossary.json'); } catch { D.glossary = {}; }
    } catch (e) { return msg(`<h1 style="font-size:22px">Erreur de chargement</h1><p>${D.esc(e.message)}</p>`); }
    const c = D.config; D.config.languages = c.languages || ['fr']; D.config.defaultLang = c.defaultLang || D.config.languages[0];
    const saved = D.store.get('theme'); document.documentElement.dataset.theme = saved === 'dark' || saved === 'light' ? saved : c.defaultTheme === 'dark' ? 'dark' : 'light';
    $('#brand').innerHTML = `<img src="${D.esc(c.logo)}" alt=""><span>${D.esc(c.name)}</span>`;
    const rl = $('#repo-link'); if (c.repo && c.repo.url) rl.href = c.repo.url; else rl.hidden = true;
    D.initUI(); D.initPalette(); window.addEventListener('hashchange', D.render); D.render();
  })();
})();
