/* =========================================================
   Smart Auto-École — Examens : liste (UC12)
   ========================================================= */
(function () {
  "use strict";

  const C = window.EXAMENS || {};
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

  /* ---------- Toast (toast.css) ---------- */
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

  /* ---------- Confirmations (formulaires data-confirm) ---------- */
  document.addEventListener("submit", (e) => {
    const msg = e.target.getAttribute && e.target.getAttribute("data-confirm");
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  /* ---------- Filtres : type, statut, recherche ---------- */
  const fType = $("fType"),
    fStatut = $("fStatut"),
    fSearch = $("fSearch");
  const rows = Array.from(
    document.querySelectorAll("#exTable tbody tr[data-type]"),
  );
  const empty = $("exEmpty");

  function applyFilters() {
    const t = fType.value,
      s = fStatut.value,
      q = fSearch ? fSearch.value.trim().toLowerCase() : "";
    let shown = 0;
    rows.forEach((tr) => {
      const ok =
        (!t || tr.dataset.type === t) &&
        (!s || tr.dataset.statut === s) &&
        (!q || tr.dataset.search.includes(q));
      tr.style.display = ok ? "" : "none";
      if (ok) shown++;
    });
    if (empty) {
      empty.style.display =
        rows.length && !shown ? "" : rows.length ? "none" : "";
      if (rows.length && !shown)
        empty.querySelector("td").textContent =
          "Aucun examen ne correspond à votre recherche.";
    }
  }
  [fType, fStatut].forEach(
    (el) => el && el.addEventListener("change", applyFilters),
  );
  if (fSearch) fSearch.addEventListener("input", applyFilters);
})();
