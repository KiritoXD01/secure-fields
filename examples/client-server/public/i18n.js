(function () {
  var STORAGE_KEY = "secure-fields-example-lang";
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

    document.querySelectorAll("[data-lang]").forEach(function (el) {
      var blockLang = el.getAttribute("data-lang");
      if (blockLang === lang) {
        el.hidden = false;
        el.classList.remove("lang-hidden");
      } else {
        el.hidden = true;
        el.classList.add("lang-hidden");
      }
    });

    document.querySelectorAll(".lang-switch button[data-lang-set]").forEach(function (btn) {
      btn.setAttribute("aria-pressed", btn.getAttribute("data-lang-set") === lang ? "true" : "false");
    });

    var pageTitle = document.documentElement.getAttribute("data-title-" + lang);
    if (pageTitle) {
      document.title = pageTitle;
    }

    var submit = document.getElementById("submit-button");
    if (submit) {
      var label = submit.getAttribute("data-label-" + lang);
      if (label) {
        submit.textContent = label;
      }
    }

    try {
      localStorage.setItem(STORAGE_KEY, lang);
    } catch (e) {
      /* ignore */
    }
  }

  document.addEventListener("DOMContentLoaded", function () {
    applyLang(getStoredLang());
    document.querySelectorAll(".lang-switch button[data-lang-set]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        applyLang(btn.getAttribute("data-lang-set"));
      });
    });
  });
})();
