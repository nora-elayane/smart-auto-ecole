/* =========================================================
   Smart Auto-École — Examens : formulaire "Programmer un examen" (UC11)
   Les règles sont revérifiées côté serveur ; ici : confort de saisie.
   ========================================================= */
(function () {
  "use strict";

  const C = window.EXAMEN_FORM || {};
  const $ = (id) => document.getElementById(id);
  const esc = (s) =>
    String(s ?? "").replace(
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

  function showToast(type, msg) {
    type = type === "error" ? "danger" : type || "info";
    const t = document.createElement("div");
    t.className = "custom-toast toast-" + type;
    t.innerHTML =
      '<span class="toast-indicator"></span><span>' + esc(msg) + "</span>";
    document.body.appendChild(t);
    setTimeout(() => t.classList.add("toast-hide"), 3500);
    setTimeout(() => t.remove(), 4000);
  }
  if (C.flash && C.flash.message) showToast(C.flash.type, C.flash.message);

  const form = $("exForm"),
    errorBox = $("exError"),
    fDate = $("fDate");
  function showError(msg) {
    errorBox.textContent = msg;
    errorBox.style.display = "block";
  }

  const fmt = (ymd) =>
    new Date(ymd + "T00:00:00").toLocaleDateString("fr-FR", {
      day: "numeric",
      month: "long",
      year: "numeric",
    });

  form.addEventListener("submit", (e) => {
    errorBox.style.display = "none";
    if (!fDate.value) {
      e.preventDefault();
      return showError("Veuillez choisir la date de l'examen.");
    }
    if (fDate.value < new Date().toLocaleDateString("sv-SE")) {
      e.preventDefault();
      return showError("La date de l'examen ne peut pas être dans le passé.");
    }
    if (!C.isEdit && !form.querySelector('input[name="id_contrat"]:checked')) {
      e.preventDefault();
      return showError("Veuillez choisir un candidat.");
    }
  });

  if (C.isEdit) return;

  /* ---------- Candidats : éligibilité selon le type, filtre, recherche ---------- */
  const list = $("pickList"),
    cat = $("catFilter"),
    search = $("pickSearch"),
    summary = $("exSummary");
  const labels = Array.from(list.querySelectorAll("label[data-id]"));
  const currentType = () =>
    (form.querySelector('input[name="type"]:checked') || {}).value || "Code";

  /** Raison pour laquelle le candidat ne peut pas passer ce type d'examen (ou '') */
  function reason(id, type) {
    const s = (C.situations || {})[id] || {};
    const mine = s[type] || { nb: 0, reussi: false, pending: null };
    if (mine.reussi) return "Déjà réussi";
    if (mine.pending) return "Déjà programmé le " + fmt(mine.pending);
    if (type === "Conduite" && C.codeFirst) {
      const code = s.Code || { reussi: false };
      if (!code.reussi) return "Code non réussi";
    }
    const reste = (C.restes || {})[id] || 0;
    if (reste > 0)
      return (
        "Reste à payer : " +
        reste.toLocaleString("fr-FR", {
          minimumFractionDigits: 0,
          maximumFractionDigits: 2,
        }) +
        " MAD"
      );
    return "";
  }
  const tentative = (id, type) =>
    (((C.situations || {})[id] || {})[type] || { nb: 0 }).nb + 1;

  function refresh() {
    const type = currentType();
    labels.forEach((l) => {
      const id = l.dataset.id,
        radio = l.querySelector("input"),
        why = l.querySelector(".ex-why");
      const r = reason(id, type);
      radio.disabled = !!r;
      l.classList.toggle("is-off", !!r);
      why.textContent = r || "Tentative n°" + tentative(id, type);
      why.classList.toggle("bad", !!r);
      if (r && radio.checked) radio.checked = false;
    });
    updateSummary();
    applyFilter();
  }

  function updateSummary() {
    const sel = list.querySelector("input:checked");
    if (!sel) {
      summary.textContent = "Sélectionnez un candidat pour voir sa tentative.";
      return;
    }
    const l = sel.closest("label"),
      type = currentType();
    summary.innerHTML =
      "<b>" +
      esc(l.querySelector(".ex-pick-main span").textContent) +
      "</b> passera l’examen de " +
      esc(type.toLowerCase()) +
      " — <b>tentative n°" +
      tentative(l.dataset.id, type) +
      "</b>.";
  }

  function applyFilter() {
    const c = cat.value,
      q = search.value.trim().toLowerCase();
    let n = 0;
    labels.forEach((l) => {
      const ok =
        (!c || l.dataset.cat === c) && (!q || l.dataset.search.includes(q));
      l.style.display = ok ? "" : "none";
      if (ok) n++;
    });
    let none = list.querySelector(".ex-pick-none");
    if (!n && labels.length) {
      if (!none) {
        none = document.createElement("div");
        none.className = "ex-pick-empty ex-pick-none";
        none.textContent = "Aucun candidat ne correspond.";
        list.appendChild(none);
      }
    } else if (none) none.remove();
  }

  form
    .querySelectorAll('input[name="type"]')
    .forEach((r) => r.addEventListener("change", refresh));
  list.addEventListener("change", updateSummary);
  cat.addEventListener("change", applyFilter);
  search.addEventListener("input", applyFilter);
  refresh();
})();
