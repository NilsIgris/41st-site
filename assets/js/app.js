// Confort d'utilisation. Le site fonctionne aussi sans JavaScript.
(function () {
  "use strict";

  // Sur téléphone, le menu défile jusqu'à la page ouverte
  var actif = document.querySelector(".top nav a[aria-current]");
  if (actif) {
    window.addEventListener("load", function () {
      var menu = actif.parentNode;
      menu.scrollLeft += actif.getBoundingClientRect().left - menu.getBoundingClientRect().left - 60;
    });
  }

  // Copier un texte (annonce Discord, mots de passe provisoires)
  document.querySelectorAll("[data-copier]").forEach(function (b) {
    b.hidden = false;
    var libelle = b.textContent;
    b.addEventListener("click", function () {
      var zone = document.getElementById(b.dataset.copier);
      function fini(ok) {
        b.textContent = ok ? "Copié" : "Appuie sur Ctrl+C";
        setTimeout(function () { b.textContent = libelle; }, 2500);
      }
      function ancien() {
        zone.focus();
        zone.select();
        var ok = false;
        try { ok = document.execCommand("copy"); } catch (e) { ok = false; }
        fini(ok);
      }
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(zone.value).then(function () { fini(true); }, ancien);
      } else {
        ancien();
      }
    });
  });

  // Filtre immédiat du registre
  document.querySelectorAll("[data-filtre]").forEach(function (champ) {
    var table = document.getElementById(champ.dataset.filtre);
    if (!table) { return; }
    var vide = document.getElementById(champ.dataset.filtre + "-vide");
    var net = function (s) { return s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f.\-]/g, ""); };
    champ.addEventListener("input", function () {
      var q = net(champ.value.trim()), n = 0;
      table.querySelectorAll("tbody tr, [data-item]").forEach(function (tr) {
        var ok = net(tr.textContent).indexOf(q) >= 0;
        tr.hidden = !ok;
        if (ok) { n++; }
      });
      (table.tagName === "TABLE" ? table.parentNode : table).hidden = n === 0;
      if (vide) { vide.hidden = n > 0; }
    });
  });

  // Tableaux en cartes sur téléphone : chaque case reprend le titre de sa colonne
  document.querySelectorAll("table.cartes").forEach(function (t) {
    var titres = Array.prototype.map.call(t.querySelectorAll("thead th"), function (th) { return th.textContent; });
    t.querySelectorAll("tbody tr").forEach(function (tr) {
      Array.prototype.forEach.call(tr.children, function (td, i) { td.dataset.titre = titres[i] || ""; });
    });
    t.classList.add("pretes");
  });

  // Remise de médaille : le bouton annonce ce qui va se passer
  var envoi = document.querySelector("[data-envoi]");
  if (envoi) {
    var resume = document.querySelector("[data-selection]");
    var motif = document.querySelector(".remise textarea[name=motif]");
    var maj = function () {
      var c = document.querySelector("input[name=medaille_id]:checked");
      if (!c) { return; }
      envoi.textContent = c.dataset.mode === "direct" ? envoi.dataset.direct : envoi.dataset.proposer;
      motif.required = c.dataset.mode !== "direct";
      resume.hidden = false;
      resume.textContent = c.dataset.nom;
    };
    document.querySelectorAll("input[name=medaille_id]").forEach(function (r) { r.addEventListener("change", maj); });
    maj();
  }

  // Mise en forme dans l'éditeur de documents
  var corps = document.querySelector("textarea[name=corps]");
  if (corps) {
    var outils = document.querySelector("[data-outils]");
    if (outils) { outils.hidden = false; }
    var modifie = false;
    corps.addEventListener("input", function () { modifie = true; });
    corps.form.addEventListener("submit", function () { modifie = false; });
    window.addEventListener("beforeunload", function (e) { if (modifie) { e.preventDefault(); e.returnValue = ""; } });
    var remplacer = function (debut, fin, texte, selDebut, selFin) {
      corps.setRangeText(texte, debut, fin, "end");
      corps.focus();
      corps.setSelectionRange(selDebut, selFin);
      modifie = true;
    };
    document.querySelectorAll("[data-autour]").forEach(function (b) {
      b.addEventListener("click", function () {
        var m = b.dataset.autour, s = corps.selectionStart, f = corps.selectionEnd, t = corps.value.slice(s, f) || "texte";
        remplacer(s, f, m + t + m, s + m.length, s + m.length + t.length);
      });
    });
    document.querySelectorAll("[data-debut]").forEach(function (b) {
      b.addEventListener("click", function () {
        var s = corps.value.lastIndexOf("\n", corps.selectionStart - 1) + 1, f = corps.selectionEnd;
        var t = corps.value.slice(s, f).split("\n").map(function (l) { return b.dataset.debut + l; }).join("\n");
        remplacer(s, f, t, s + t.length, s + t.length);
      });
    });
    document.querySelectorAll("[data-inserer]").forEach(function (b) {
      b.hidden = false;
      b.addEventListener("click", function () {
        var t = "\n\n" + b.dataset.inserer + "\n\n", s = corps.selectionStart;
        remplacer(s, corps.selectionEnd, t, s + t.length, s + t.length);
      });
    });
  }

  // Un double clic n'envoie pas deux fois le même formulaire
  document.querySelectorAll("form[method=post]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (f.dataset.envoye) { e.preventDefault(); return; }
      f.dataset.envoye = "1";
      setTimeout(function () { delete f.dataset.envoye; }, 8000);
    });
  });

  // Un seul menu « Gérer » ouvert à la fois
  document.addEventListener("click", function (e) {
    document.querySelectorAll("details.menu[open]").forEach(function (d) {
      if (!d.contains(e.target)) { d.open = false; }
    });
  });
})();
