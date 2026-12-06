/* =========================================================
   Smart Auto-École — Recherche & filtres de listes (réutilisable)
   Fonctionne sur n'importe quel tableau HTML existant : aucune modification
   des lignes n'est nécessaire, les colonnes sont retrouvées par le texte de
   leur en-tête (sans tenir compte des accents ni des majuscules).

   Utilisation (en bas de la vue, après le tableau) :
     <script src="<?= BASE_URL ?>/js/listFilter.js"></script>
     <script>
       ListFilter.init({
         table:   '.table',                       // sélecteur du tableau (le premier trouvé)
         noun:    'véhicule',                     // pour le compteur ("3 véhicules")
         search:  'Rechercher (immatriculation, marque…)',
         filters: [
           { col: 'Statut' },                     // liste déroulante (valeurs prises dans la colonne)
           { col: 'Assurance', type: 'expiry' },  // Valide / expire sous 30 jours / expirée
           { col: 'Date', type: 'date' },         // période du … au …
           { col: 'Prix',  type: 'number' }       // min / max
         ]
       });
     </script>
   Options d'un filtre : col (texte de l'en-tête), label, type ('select' par défaut | 'expiry' | 'date' | 'number'),
   options (liste de valeurs imposée pour 'select'), all (libellé de "tout").
   ========================================================= */
(function () {
  "use strict";

  const norm = (s) =>
    String(s ?? "")
      .normalize("NFD")
      .replace(/[̀-ͯ]/g, "")
      .toLowerCase()
      .replace(/\s+/g, " ")
      .trim();
  const text = (el) =>
    (el.innerText || el.textContent || "").replace(/\s+/g, " ").trim();

  /* "30/09/2026" ou "2026-09-30" -> timestamp (minuit local) ou null */
  function parseDate(s) {
    s = String(s).trim();
    let m = s.match(/(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})/);
    if (m) return new Date(+m[3], +m[2] - 1, +m[1]).getTime();
    m = s.match(/(\d{4})-(\d{2})-(\d{2})/);
    if (m) return new Date(+m[1], +m[2] - 1, +m[3]).getTime();
    return null;
  }
  /* "3 000,50 MAD" -> 3000.5 ; "#12" -> 12 ; sinon null */
  function parseNum(s) {
    const m = String(s)
      .replace(/[\s  ]/g, "")
      .replace(",", ".")
      .match(/-?\d+(\.\d+)?/);
    return m ? parseFloat(m[0]) : null;
  }
  const pretty = (t) =>
    t && t === t.toUpperCase() && t.length > 1
      ? t.charAt(0) + t.slice(1).toLowerCase()
      : t;
  const DAY = 86400000;
  const today = () => {
    const d = new Date();
    return new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
  };
  function expiryState(ts) {
    // 'expired' | 'soon' | 'valid'
    const t = today();
    return ts < t ? "expired" : ts - t <= 30 * DAY ? "soon" : "valid";
  }
  const EXPIRY = {
    valid: "Valide",
    soon: "Expire sous 30 jours",
    expired: "Expirée",
  };

  function el(tag, cls, html) {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (html != null) e.innerHTML = html;
    return e;
  }
  const esc = (s) =>
    String(s).replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );

  function init(cfg) {
    const table = document.querySelector(cfg.table || "table");
    if (!table) {
      console.warn("[ListFilter] tableau introuvable :", cfg.table);
      return;
    }

    const heads = Array.from(table.querySelectorAll("thead th"));
    const headNorm = heads.map((h) => norm(text(h)));
    const body = table.tBodies[0];
    const rows = Array.from(body.rows).filter(
      (r) => r.cells.length > 1 && !r.classList.contains("lf-empty"),
    );
    const storeKey = "lf:" + location.pathname + ":" + (cfg.table || "table");

    const colIndex = (name) => {
      const n = norm(name);
      let i = headNorm.indexOf(n);
      return i >= 0 ? i : headNorm.findIndex((h) => h && h.includes(n));
    };
    // Colonnes consultées par la recherche : celles qui ont un titre (ni case à cocher, ni "Actions")
    const searchCols = headNorm
      .map((h, i) => (h && h !== "actions" && h !== "action" ? i : -1))
      .filter((i) => i >= 0);
    const cellOf = (row, i) => row.cells[i];

    /* ---------- Données par ligne ---------- */
    const data = rows.map((r) => ({
      row: r,
      hay: norm(
        searchCols
          .map((i) => (cellOf(r, i) ? text(cellOf(r, i)) : ""))
          .join(" "),
      ),
    }));

    /* ---------- Barre d'outils ---------- */
    const bar = el("div", "lf-bar");
    const searchBox = el("label", "lf-search");
    searchBox.innerHTML =
      '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>';
    const input = el("input", "form-control");
    input.type = "search";
    input.placeholder =
      typeof cfg.search === "string" ? cfg.search : "Rechercher…";
    input.setAttribute("aria-label", "Rechercher dans la liste");
    searchBox.appendChild(input);
    if (cfg.search !== false) bar.appendChild(searchBox);

    const controls = []; // { cfg, idx, kind, get() -> state, set(state), reset(), test(row) }
    (cfg.filters || []).forEach((f) => {
      const idx = colIndex(f.col);
      if (idx < 0) {
        console.warn(
          "[ListFilter] colonne « " +
            f.col +
            " » introuvable. Colonnes disponibles :",
          heads.map((h) => text(h)).filter(Boolean),
        );
        return;
      }
      const type = f.type || "select";
      const label = f.label || pretty(text(heads[idx])) || f.col;
      const wrap = el("div", "lf-field");
      let c;

      if (type === "select" || type === "expiry") {
        const sel = el("select", "form-control");
        sel.setAttribute("aria-label", label);
        let opts;
        if (type === "expiry") opts = Object.entries(EXPIRY);
        else {
          const vals =
            f.options ||
            Array.from(
              new Set(
                rows
                  .map((r) => (cellOf(r, idx) ? text(cellOf(r, idx)) : ""))
                  .filter(Boolean),
              ),
            );
          vals.sort((a, b) => a.localeCompare(b, "fr", { numeric: true }));
          opts = vals.map((v) => [norm(v), v]);
        }
        sel.innerHTML =
          '<option value="">' +
          esc(f.all || label + " : tous") +
          "</option>" +
          opts
            .map(
              (o) =>
                '<option value="' + esc(o[0]) + '">' + esc(o[1]) + "</option>",
            )
            .join("");
        wrap.appendChild(sel);
        c = {
          get: () => sel.value,
          set: (v) => {
            sel.value = v || "";
            if (sel.value !== (v || "")) sel.value = "";
          },
          reset: () => {
            sel.value = "";
          },
          active: () => sel.value !== "",
          onchange: (fn) => sel.addEventListener("change", fn),
          test: (row) => {
            const cell = cellOf(row, idx);
            const t = cell ? text(cell) : "";
            if (type === "expiry") {
              const ts = parseDate(t);
              return ts !== null && expiryState(ts) === sel.value;
            }
            return norm(t) === sel.value;
          },
        };
      } else if (type === "date") {
        const a = el("input", "form-control"),
          b = el("input", "form-control");
        a.type = b.type = "date";
        a.setAttribute("aria-label", label + " : du");
        b.setAttribute("aria-label", label + " : au");
        wrap.classList.add("lf-range");
        wrap.innerHTML = '<span class="lf-lbl">' + esc(label) + "</span>";
        wrap.append(a, el("span", "lf-sep", "→"), b);
        c = {
          get: () => [a.value, b.value],
          set: (v) => {
            a.value = (v && v[0]) || "";
            b.value = (v && v[1]) || "";
          },
          reset: () => {
            a.value = b.value = "";
          },
          active: () => !!(a.value || b.value),
          onchange: (fn) => {
            a.addEventListener("change", fn);
            b.addEventListener("change", fn);
          },
          test: (row) => {
            const cell = cellOf(row, idx);
            const ts = cell ? parseDate(text(cell)) : null;
            if (ts === null) return false;
            if (a.value && ts < parseDate(a.value)) return false;
            if (b.value && ts > parseDate(b.value)) return false;
            return true;
          },
        };
      } else if (type === "number") {
        const a = el("input", "form-control"),
          b = el("input", "form-control");
        a.type = b.type = "number";
        a.placeholder = "Min";
        b.placeholder = "Max";
        a.step = b.step = "any";
        a.min = b.min = "0";
        a.setAttribute("aria-label", label + " minimum");
        b.setAttribute("aria-label", label + " maximum");
        wrap.classList.add("lf-range", "lf-num");
        wrap.innerHTML = '<span class="lf-lbl">' + esc(label) + "</span>";
        wrap.append(a, el("span", "lf-sep", "–"), b);
        c = {
          get: () => [a.value, b.value],
          set: (v) => {
            a.value = (v && v[0]) || "";
            b.value = (v && v[1]) || "";
          },
          reset: () => {
            a.value = b.value = "";
          },
          active: () => !!(a.value || b.value),
          onchange: (fn) => {
            a.addEventListener("input", fn);
            b.addEventListener("input", fn);
          },
          test: (row) => {
            const cell = cellOf(row, idx);
            const n = cell ? parseNum(text(cell)) : null;
            if (n === null) return false;
            if (a.value !== "" && n < parseFloat(a.value)) return false;
            if (b.value !== "" && n > parseFloat(b.value)) return false;
            return true;
          },
        };
      } else {
        console.warn("[ListFilter] type de filtre inconnu :", type);
        return;
      }

      c.name = f.col;
      controls.push(c);
      bar.appendChild(wrap);
    });

    const resetBtn = el(
      "button",
      "btn btn-secondary lf-reset",
      "Réinitialiser",
    );
    resetBtn.type = "button";
    resetBtn.hidden = true;
    const counter = el("div", "lf-count");
    counter.setAttribute("role", "status");
    counter.setAttribute("aria-live", "polite");
    bar.append(resetBtn, counter);

    const anchor = table.closest(".table-wrapper") || table;
    anchor.parentNode.insertBefore(bar, anchor);

    /* ---------- Ligne "aucun résultat" ---------- */
    const empty = el("tr", "lf-empty");
    empty.innerHTML =
      '<td colspan="' +
      (heads.length || 1) +
      '">Aucun résultat ne correspond à votre recherche.</td>';
    empty.hidden = true;
    body.appendChild(empty);

    /* ---------- Application des filtres ---------- */
    const noun = cfg.noun || "résultat";
    const plural = cfg.nounPlural || noun + "s";
    function apply() {
      const tokens = norm(input.value).split(" ").filter(Boolean);
      let shown = 0;
      data.forEach((d) => {
        const ok =
          tokens.every((t) => d.hay.includes(t)) &&
          controls.every((c) => !c.active() || c.test(d.row));
        d.row.classList.toggle("lf-hidden", !ok);
        if (ok) shown++;
      });
      empty.hidden = !(data.length && !shown) && data.length > 0;
      const active = tokens.length > 0 || controls.some((c) => c.active());
      resetBtn.hidden = !active;
      counter.textContent = active
        ? shown +
          " sur " +
          data.length +
          " " +
          (data.length > 1 ? plural : noun)
        : data.length + " " + (data.length > 1 ? plural : noun);
      save();
    }

    function save() {
      try {
        sessionStorage.setItem(
          storeKey,
          JSON.stringify({ q: input.value, f: controls.map((c) => c.get()) }),
        );
      } catch (e) {}
    }
    function restore() {
      try {
        const s = JSON.parse(sessionStorage.getItem(storeKey) || "null");
        if (!s) return;
        input.value = s.q || "";
        controls.forEach((c, i) => c.set(s.f && s.f[i]));
      } catch (e) {}
    }

    let timer;
    input.addEventListener("input", () => {
      clearTimeout(timer);
      timer = setTimeout(apply, 120);
    });
    input.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        input.value = "";
        apply();
      }
    });
    controls.forEach((c) => c.onchange(apply));
    resetBtn.addEventListener("click", () => {
      input.value = "";
      controls.forEach((c) => c.reset());
      apply();
      input.focus();
    });

    /* ---------- Tri par clic sur l'en-tête ---------- */
    if (cfg.sortable !== false) {
      let sortState = { idx: -1, dir: 1 };
      const keyFor = (idx) => {
        const sample =
          rows
            .map((r) => (cellOf(r, idx) ? text(cellOf(r, idx)) : ""))
            .find(Boolean) || "";
        if (
          parseDate(sample) !== null &&
          /\d{1,2}[\/.-]\d{1,2}[\/.-]\d{4}|\d{4}-\d{2}-\d{2}/.test(sample)
        )
          return (t) => parseDate(t) ?? -Infinity;
        if (/^#?\s*-?[\d\s.,  ]+(\s*(MAD|DH|%))?$/i.test(sample))
          return (t) => parseNum(t) ?? -Infinity;
        return (t) => norm(t);
      };
      heads.forEach((th, idx) => {
        if (
          !headNorm[idx] ||
          headNorm[idx] === "actions" ||
          headNorm[idx] === "action"
        )
          return;
        th.classList.add("lf-sortable");
        th.tabIndex = 0;
        th.setAttribute("role", "button");
        const go = () => {
          sortState = { idx, dir: sortState.idx === idx ? -sortState.dir : 1 };
          heads.forEach((h) => h.removeAttribute("data-lf-sort"));
          th.setAttribute("data-lf-sort", sortState.dir === 1 ? "asc" : "desc");
          const key = keyFor(idx);
          const sorted = data.slice().sort((a, b) => {
            const ka = key(a.row.cells[idx] ? text(a.row.cells[idx]) : ""),
              kb = key(b.row.cells[idx] ? text(b.row.cells[idx]) : "");
            return (
              (typeof ka === "string"
                ? ka.localeCompare(kb, "fr", { numeric: true })
                : ka - kb) * sortState.dir
            );
          });
          sorted.forEach((d) => body.insertBefore(d.row, empty));
        };
        th.addEventListener("click", go);
        th.addEventListener("keydown", (e) => {
          if (e.key === "Enter" || e.key === " ") {
            e.preventDefault();
            go();
          }
        });
      });
    }

    restore();
    apply();
    return { apply, reset: () => resetBtn.click() };
  }

  window.ListFilter = { init };
})();
