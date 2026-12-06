/* =========================================================
   Smart Auto-École — Paiements & Finances
   (toute la validation est refaite côté serveur ; ici : confort de saisie)
   ========================================================= */
(function () {
  'use strict';

  const C = window.FINANCE || {};
  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- Toast (toast.css) ---------- */
  function showToast(type, msg) {
    type = (type === 'error') ? 'danger' : (type || 'info');
    const t = document.createElement('div');
    t.className = 'custom-toast toast-' + type;
    t.innerHTML = '<span class="toast-indicator"></span><span>' + esc(msg) + '</span>';
    document.body.appendChild(t);
    setTimeout(() => t.classList.add('toast-hide'), 3500);
    setTimeout(() => t.remove(), 4000);
  }
  if (C.flash && C.flash.message) showToast(C.flash.type, C.flash.message);

  /* ---------- Confirmations ---------- */
  document.addEventListener('submit', e => {
    const msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  if (C.isCandidat) return;

  const num = v => parseFloat(String(v).replace(/[\s  ]/g, '').replace(',', '.'));
  const fmt = n => n.toLocaleString('fr-FR', { maximumFractionDigits: 2 }) + ' MAD';

  /* ---------- Onglets ---------- */
  const tabs = document.querySelectorAll('.fi-tabs button'), panes = document.querySelectorAll('.fi-pane');
  function openTab(name) {
    tabs.forEach(b => b.classList.toggle('on', b.dataset.tab === name));
    panes.forEach(p => { p.hidden = p.dataset.pane !== name; });
    const f = document.querySelector('#periodForm input[name="tab"]'); if (f) f.value = name;
    try { const u = new URL(location.href); u.searchParams.set('tab', name); history.replaceState(null, '', u); } catch (e) {}
  }
  tabs.forEach(b => b.addEventListener('click', () => openTab(b.dataset.tab)));

  /* ---------- Filtres de tableaux ---------- */
  function applyFilter(tableId) {
    const t = $(tableId), rows = t.querySelectorAll('tbody tr[data-search]');
    const q = (document.querySelector('.fi-filter[data-for="' + tableId + '"]') || {}).value || '';
    const sel = document.querySelector('.fi-filter-sel[data-for="' + tableId + '"]');
    const attr = sel ? sel.dataset.attr : null, val = sel ? sel.value : '';
    let shown = 0;
    rows.forEach(r => {
      const ok = (!q || r.dataset.search.includes(q.trim().toLowerCase())) && (!val || r.dataset[attr] === val);
      r.hidden = !ok; if (ok) shown++;
    });
    const none = t.querySelector('.fi-none');
    if (none) {
      none.hidden = rows.length > 0 && shown > 0;
      if (rows.length && !shown) none.querySelector('td').textContent = 'Aucun résultat ne correspond à votre recherche.';
    }
  }
  document.querySelectorAll('.fi-filter').forEach(i => i.addEventListener('input', () => applyFilter(i.dataset.for)));
  document.querySelectorAll('.fi-filter-sel').forEach(s => s.addEventListener('change', () => applyFilter(s.dataset.for)));

  /* ---------- Fenêtres (dialog) ---------- */
  function openDlg(d) { d.showModal(); }
  document.querySelectorAll('dialog').forEach(d => {
    d.addEventListener('click', e => { if (e.target === d || e.target.closest('[data-close]')) d.close(); });
  });

  /* ----- Encaisser ----- */
  const dlgP = $('dlgPaiement'), pContrat = $('pContrat'), pMontant = $('pMontant'), pInfo = $('pInfo'), pErr = $('pError');
  const INFO0 = pInfo.textContent;
  const reste = () => { const o = pContrat.selectedOptions[0]; return o && o.dataset.reste ? num(o.dataset.reste) : 0; };
  function syncContrat() {
    const r = reste();
    pInfo.textContent = r ? 'Reste à payer : ' + fmt(r) + ' — le montant ne peut pas le dépasser.' : INFO0;
  }
  pContrat.addEventListener('change', () => { syncContrat(); if (reste() && !pMontant.value) pMontant.focus(); });
  $('pSolder').addEventListener('click', () => { const r = reste(); if (r) pMontant.value = String(r).replace('.', ','); else pContrat.focus(); });

  function openPaiement(idContrat) {
    $('fPay').reset(); pErr.style.display = 'none';
    pContrat.value = idContrat ? String(idContrat) : '';
    syncContrat(); openDlg(dlgP);
    if (idContrat) $('pSolder').click();
  }
  $('btnPaiement').addEventListener('click', () => openPaiement(null));
  document.querySelectorAll('.js-encaisser').forEach(b => b.addEventListener('click', () => openPaiement(b.dataset.contrat)));

  $('fPay').addEventListener('submit', e => {
    pErr.style.display = 'none';
    const m = num(pMontant.value); let msg = '';
    if (!pContrat.value) msg = 'Veuillez choisir un contrat.';
    else if (!(m > 0)) msg = 'Saisissez un montant valide.';
    else if (m - reste() > 0.001) msg = 'Le montant dépasse le reste à payer (' + fmt(reste()) + ').';
    if (msg) { e.preventDefault(); pErr.textContent = msg; pErr.style.display = 'block'; }
  });

  /* ----- Dépense (ajout / modification) ----- */
  const dlgD = $('dlgDepense'), fDep = $('fDep'), dErr = $('dError'), dType = $('dType'), dDesc = $('dDesc');
  function syncType() {
    const autre = dType.value === 'Autre';
    dDesc.required = autre; $('dDescHint').textContent = autre ? '(obligatoire pour « Autre »)' : '(optionnel)';
  }
  dType.addEventListener('change', syncType);

  function openDepense(d) {
    fDep.reset(); dErr.style.display = 'none';
    const edit = !!d;
    fDep.action = edit ? fDep.dataset.update : fDep.dataset.store;
    $('dId').value = edit ? d.id : '';
    $('dTitle').textContent = edit ? 'Modifier la dépense' : 'Ajouter une dépense';
    $('dSubmit').textContent = edit ? 'Enregistrer les modifications' : 'Enregistrer la dépense';
    if (edit) {
      dType.value = d.type; $('dMontant').value = String(d.montant).replace('.', ','); dDesc.value = d.description;
      $('dDate').value = d.date; $('dMode').value = d.mode; $('dRef').value = d.reference;
    }
    syncType(); openDlg(dlgD);
  }
  $('btnDepense').addEventListener('click', () => openDepense(null));
  document.querySelectorAll('.js-edit-depense').forEach(b => b.addEventListener('click', () => openDepense(b.dataset)));

  fDep.addEventListener('submit', e => {
    dErr.style.display = 'none'; let msg = '';
    if (!(num($('dMontant').value) > 0)) msg = 'Saisissez un montant valide.';
    else if (dType.value === 'Autre' && !dDesc.value.trim()) msg = 'Précisez la nature de la dépense dans la description.';
    if (msg) { e.preventDefault(); dErr.textContent = msg; dErr.style.display = 'block'; }
  });

  /* ---------- Info-bulle du graphique ---------- */
  const tip = $('fiTip');
  if (tip) {
    const plot = tip.parentElement;
    const show = col => {
      tip.textContent = col.dataset.tip; tip.classList.add('on');
      const pr = plot.getBoundingClientRect(), cr = col.getBoundingClientRect();
      const x = cr.left - pr.left + cr.width / 2;
      tip.style.left = Math.min(Math.max(x, tip.offsetWidth / 2), pr.width - tip.offsetWidth / 2) + 'px';
    };
    plot.querySelectorAll('.fi-col').forEach(c => {
      c.addEventListener('mouseenter', () => show(c)); c.addEventListener('focus', () => show(c));
      c.addEventListener('mouseleave', () => tip.classList.remove('on')); c.addEventListener('blur', () => tip.classList.remove('on'));
    });
  }
})();