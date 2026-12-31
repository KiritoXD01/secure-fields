(function () {
  var STORAGE_KEY = "secure-fields-site-lang";
  var DEFAULT_LANG = "es";
  var SUPPORTED = ["es", "en"];

  function getStoredLang() {
    try {
      var stored = localStorage.getItem(STORAGE_KEY);
      if (stored && SUPPORTED.indexOf(stored) !== -1) {
        return stored;
      }
    } catch (e) {
      /* ignore */
    }
    return DEFAULT_LANG;
  }

  function applyLang(lang) {
    if (SUPPORTED.indexOf(lang) === -1) {
      lang = DEFAULT_LANG;
    }

    document.documentElement.lang = lang;

    var blocks = document.querySelectorAll("[data-lang]");
    blocks.forEach(function (el) {
      var blockLang = el.getAttribute("data-lang");
      if (blockLang === lang) {
        el.hidden = false;
        el.classList.remove("lang-hidden");
      } else {
        el.hidden = true;
        el.classList.add("lang-hidden");
      }
    });

    var buttons = document.querySelectorAll(".lang-switch button[data-lang-set]");
    buttons.forEach(function (btn) {
      var btnLang = btn.getAttribute("data-lang-set");
      btn.setAttribute("aria-pressed", btnLang === lang ? "true" : "false");
    });

    document.querySelectorAll("td[data-label-es]").forEach(function (td) {
      var label = lang === "en" ? td.getAttribute("data-label-en") : td.getAttribute("data-label-es");
      if (label) {
        td.setAttribute("data-label", label);
      }
    });

    var root = document.documentElement;
    var pageTitle = root.getAttribute("data-title-" + lang);
    if (pageTitle) {
      document.title = pageTitle;
    }

    try {
      localStorage.setItem(STORAGE_KEY, lang);
    } catch (e) {
      /* ignore */
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    var initial = getStoredLang();
    applyLang(initial);

    document.querySelectorAll(".lang-switch button[data-lang-set]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        applyLang(btn.getAttribute("data-lang-set"));
      });
    });
  });
})();