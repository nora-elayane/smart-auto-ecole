/* =========================================================
   Smart Auto-École — Paramètres
   (la validation est refaite côté serveur ; ici : confort de saisie)
   ========================================================= */
(function () {
  "use strict";

  const C = window.SETTINGS || {};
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

  document.addEventListener("submit", (e) => {
    const msg = e.target.getAttribute && e.target.getAttribute("data-confirm");
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  /* ---------- Onglets ---------- */
  const tabs = document.querySelectorAll(".st-tabs button"),
    panes = document.querySelectorAll(".st-pane");
  tabs.forEach((b) =>
    b.addEventListener("click", () => {
      tabs.forEach((x) => x.classList.toggle("on", x === b));
      panes.forEach((p) => {
        p.hidden = p.dataset.pane !== b.dataset.tab;
      });
      try {
        const u = new URL(location.href);
        u.searchParams.set("tab", b.dataset.tab);
        history.replaceState(null, "", u);
      } catch (e) {}
    }),
  );

  const show = (box, m) => {
    box.textContent = m;
    box.style.display = "block";
  };

  /* ---------- Auto-école ---------- */
  const form = $("schoolForm"),
    err = $("schoolError"),
    file = $("stLogoFile"),
    preview = $("stLogo"),
    rm = $("stRemoveLogo");
  const MAX = 2 * 1024 * 1024,
    TYPES = ["image/jpeg", "image/png", "image/webp"];
  file.addEventListener("change", () => {
    err.style.display = "none";
    const f = file.files[0];
    if (!f) return;
    if (!TYPES.includes(f.type)) {
      file.value = "";
      return show(err, "Format de logo non accepté (JPG, PNG ou WebP).");
    }
    if (f.size > MAX) {
      file.value = "";
      return show(err, "Le logo est trop volumineux (2 Mo maximum).");
    }
    preview.innerHTML = '<img alt="Logo" src="' + URL.createObjectURL(f) + '">';
    if (rm) rm.checked = false;
  });
  if (rm)
    rm.addEventListener("change", () => {
      if (rm.checked) file.value = "";
    });

  form.addEventListener("submit", (e) => {
    err.style.display = "none";
    const v = (n) => form.elements[n].value.trim();
    let m = "";
    if (!v("nom_ecole")) m = "Le nom de l'auto-école est obligatoire.";
    else if (v("email") && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v("email")))
      m = "Adresse e-mail invalide.";
    else if (v("telephone") && !/^[0-9+() .-]{6,20}$/.test(v("telephone")))
      m = "Numéro de téléphone invalide.";
    else if (v("fax") && !/^[0-9+() .-]{6,20}$/.test(v("fax")))
      m = "Numéro de fax invalide.";
    if (m) {
      e.preventDefault();
      show(err, m);
    }
  });

  /* ---------- Catégories (fenêtre ajout / modification) ---------- */
  const dlg = $("dlgCat"),
    cf = $("catForm"),
    cerr = $("catError");
  dlg.addEventListener("click", (e) => {
    if (e.target === dlg || e.target.closest("[data-close]")) dlg.close();
  });
  function openCat(d) {
    cf.reset();
    cerr.style.display = "none";
    const edit = !!d;
    cf.action = edit ? cf.dataset.update : cf.dataset.store;
    $("cId").value = edit ? d.id : "";
    $("cTitle").textContent = edit
      ? "Modifier la catégorie"
      : "Nouvelle catégorie";
    if (edit) {
      $("cCode").value = d.code;
      $("cPrix").value = String(d.prix).replace(".", ",");
      $("cDesc").value = d.description;
    }
    dlg.showModal();
    $("cCode").focus();
  }
  $("btnCat").addEventListener("click", () => openCat(null));
  document
    .querySelectorAll(".js-edit-cat")
    .forEach((b) => b.addEventListener("click", () => openCat(b.dataset)));
  cf.addEventListener("submit", (e) => {
    cerr.style.display = "none";
    let m = "";
    const code = $("cCode").value.trim(),
      prix = parseFloat($("cPrix").value.replace(/\s/g, "").replace(",", "."));
    if (!/^[A-Za-z0-9+ ]{1,10}$/.test(code))
      m = "Code invalide (1 à 10 caractères : lettres, chiffres, +).";
    else if (!(prix >= 0)) m = "Prix de base invalide.";
    if (m) {
      e.preventDefault();
      show(cerr, m);
    }
  });
})();
