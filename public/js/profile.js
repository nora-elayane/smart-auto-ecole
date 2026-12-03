/* =========================================================
   Smart Auto-École — Mon profil
   (la validation est refaite côté serveur ; ici : confort de saisie)
   ========================================================= */
(function () {
  "use strict";

  const C = window.PROFILE || {};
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

  const MAX = 2 * 1024 * 1024,
    TYPES = ["image/jpeg", "image/png", "image/webp"];

  /* ---------- Informations personnelles ---------- */
  const form = $("pfForm"),
    err = $("pfError");
  const showErr = (box, m) => {
    box.textContent = m;
    box.style.display = "block";
  };

  const photo = $("pfPhoto"),
    preview = $("pfPreview"),
    remove = $("pfRemove");
  photo.addEventListener("change", () => {
    err.style.display = "none";
    const f = photo.files[0];
    if (!f) return;
    if (!TYPES.includes(f.type)) {
      photo.value = "";
      return showErr(err, "Format de photo non accepté (JPG, PNG ou WebP).");
    }
    if (f.size > MAX) {
      photo.value = "";
      return showErr(err, "La photo est trop volumineuse (2 Mo maximum).");
    }
    const url = URL.createObjectURL(f);
    preview.innerHTML = '<img alt="" src="' + url + '">';
    if (remove) remove.checked = false;
  });
  if (remove)
    remove.addEventListener("change", () => {
      if (remove.checked) photo.value = "";
    });

  form.addEventListener("submit", (e) => {
    err.style.display = "none";
    const v = (n) => form.elements[n].value.trim();
    let m = "";
    if (!v("nom") || !v("prenom")) m = "Le nom et le prénom sont obligatoires.";
    else if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v("email")))
      m = "Adresse e-mail invalide.";
    else if (!/^[0-9+() .-]{8,15}$/.test(v("telephone")))
      m = "Numéro de téléphone invalide (8 à 15 caractères).";
    else if (!v("date_naissance")) m = "La date de naissance est obligatoire.";
    if (m) {
      e.preventDefault();
      showErr(err, m);
    }
  });

  /* ---------- Mot de passe ---------- */
  const pwForm = $("pwForm"),
    pwErr = $("pwError");
  const cur = $("pwCur"),
    nw = $("pwNew"),
    conf = $("pwConf"),
    bar = $("pwBar"),
    hint = $("pwHint"),
    match = $("pwMatch");

  document.querySelectorAll("[data-eye]").forEach((b) =>
    b.addEventListener("click", () => {
      const i = $(b.dataset.eye);
      i.type = i.type === "password" ? "text" : "password";
    }),
  );

  function score(p) {
    let s = 0;
    if (p.length >= 8) s++;
    if (p.length >= 12) s++;
    if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
    if (/\d/.test(p)) s++;
    if (/[^A-Za-z0-9]/.test(p)) s++;
    return Math.min(s, 4);
  }
  const LABELS = ["Très faible", "Faible", "Moyen", "Bon", "Excellent"],
    COLORS = ["#dc2626", "#dc2626", "#d97706", "#16a34a", "#16a34a"];
  function paint() {
    const p = nw.value;
    if (!p) {
      bar.style.width = "0";
      hint.textContent = "8 caractères minimum.";
    } else {
      const s = p.length < 8 ? 0 : Math.max(score(p), 1);
      bar.style.width = (s + 1) * 20 + "%";
      bar.style.background = COLORS[s];
      hint.textContent =
        p.length < 8
          ? "Encore " + (8 - p.length) + " caractère(s) minimum."
          : "Robustesse : " + LABELS[s];
    }
    if (conf.value) {
      const ok = conf.value === p;
      match.textContent = ok
        ? "✓ Les mots de passe correspondent"
        : "✗ Ne correspond pas";
      match.style.color = ok ? "var(--success)" : "var(--danger)";
    } else match.textContent = "";
  }
  nw.addEventListener("input", paint);
  conf.addEventListener("input", paint);

  pwForm.addEventListener("submit", (e) => {
    pwErr.style.display = "none";
    let m = "";
    if (!cur.value) m = "Saisissez votre mot de passe actuel.";
    else if (nw.value.length < 8)
      m = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
    else if (nw.value !== conf.value)
      m = "La confirmation ne correspond pas au nouveau mot de passe.";
    else if (nw.value === cur.value)
      m = "Le nouveau mot de passe doit être différent de l'actuel.";
    if (m) {
      e.preventDefault();
      showErr(pwErr, m);
    }
  });
})();
