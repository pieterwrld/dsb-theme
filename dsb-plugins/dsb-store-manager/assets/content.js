/* DSB Store Manager — behaviours of the content pages on top of admin.js:
 * range outputs, the live hero-card preview, nested menu children, the live
 * shipping-promise preview and copy buttons. Vanilla JS, no build step. */
(function () {
  "use strict";

  /* Range sliders show their value. */
  document.addEventListener("input", function (e) {
    if (!e.target.matches || !e.target.matches("[data-dsb-range]")) return;
    var out = e.target.parentElement.querySelector("[data-dsb-range-out]");
    if (out) out.textContent = e.target.value + (out.getAttribute("data-suffix") || "");
  });

  /* ------------------------------------------------------------------ */
  /* Live 3×2 preview of the hero cards                                  */
  /* ------------------------------------------------------------------ */

  function renderCards(list) {
    var preview = document.querySelector("[data-dsb-card-preview]");
    if (!preview) return;
    var items = Array.prototype.filter.call(list.children, function (el) {
      return el.matches("[data-dsb-sort-item]");
    });
    preview.innerHTML = "";
    items.forEach(function (item) {
      var on = item.querySelector('input[type=checkbox][name$="[enabled]"]');
      var label = item.querySelector("[data-dsb-title-source]");
      var img = item.querySelector("[data-dsb-image-img]");
      var x = item.querySelector("[data-dsb-focal-x]");
      var y = item.querySelector("[data-dsb-focal-y]");
      var card = document.createElement("div");
      card.className = "dsb-preview-card" + (on && !on.checked ? " is-off" : "");
      if (img && img.getAttribute("src") && !img.hidden) {
        var pic = document.createElement("img");
        pic.src = img.getAttribute("src");
        pic.alt = "";
        if (x && y) pic.style.objectPosition = x.value + "% " + y.value + "%";
        pic.onerror = function () {
          pic.remove();
        };
        card.appendChild(pic);
      }
      var span = document.createElement("span");
      span.textContent = (label && label.value) || "—";
      card.appendChild(span);
      preview.appendChild(card);
    });
  }

  var cardList = document.querySelector("[data-dsb-cards] [data-dsb-sort-list]");
  if (cardList) {
    var schedule = (function () {
      var raf = 0;
      return function () {
        if (raf) return;
        raf = window.requestAnimationFrame(function () {
          raf = 0;
          renderCards(cardList);
        });
      };
    })();
    new MutationObserver(schedule).observe(cardList, { subtree: true, childList: true, attributes: true, attributeFilter: ["src", "hidden", "value"] });
    cardList.addEventListener("input", schedule);
    cardList.addEventListener("change", schedule);
    cardList.addEventListener("click", function () {
      window.setTimeout(schedule, 0);
    });
    renderCards(cardList);
  }

  /* ------------------------------------------------------------------ */
  /* A preview that cannot load (a storefront photo while the storefront  */
  /* is unreachable) shows the empty state instead of a broken icon.      */
  /* ------------------------------------------------------------------ */

  function previewState(img, broken) {
    var field = img.closest("[data-dsb-image]");
    if (!field) return;
    var empty = field.querySelector(".dsb-image__empty");
    if (empty && !empty.hasAttribute("data-text")) empty.setAttribute("data-text", empty.textContent);
    if (broken) {
      img.hidden = true;
      field.classList.remove("has-image");
      if (empty) empty.textContent = "Voorbeeld niet te laden";
    } else if (empty) {
      empty.textContent = empty.getAttribute("data-text");
    }
  }
  document.addEventListener(
    "error",
    function (e) {
      var img = e.target;
      if (img && img.matches && img.matches("img[data-dsb-image-img]")) previewState(img, !!img.getAttribute("src"));
    },
    true
  );
  document.addEventListener(
    "load",
    function (e) {
      var img = e.target;
      if (img && img.matches && img.matches("img[data-dsb-image-img]")) previewState(img, false);
    },
    true
  );
  Array.prototype.forEach.call(document.querySelectorAll("img[data-dsb-image-img]"), function (img) {
    if (img.getAttribute("src") && img.complete && img.naturalWidth === 0) previewState(img, true);
  });

  /* ------------------------------------------------------------------ */
  /* Nested children (menu sub-items): own placeholders __p__ / __c__     */
  /* ------------------------------------------------------------------ */

  document.addEventListener("click", function (e) {
    var btn = e.target.closest && e.target.closest("[data-dsb-add-child]");
    if (!btn) return;
    e.preventDefault();
    var tpl = document.getElementById(btn.getAttribute("data-dsb-add-child"));
    if (!tpl) return;
    var parentKey = btn.getAttribute("data-parent-key") || "0";
    var key = "c" + Date.now().toString(36) + Math.floor(Math.random() * 1000);
    var html = tpl.innerHTML.replace(/__p__/g, parentKey).replace(/__c__/g, key);
    var holder = document.createElement("div");
    holder.innerHTML = html.trim();
    var list = btn.closest("[data-dsb-children]").querySelector("[data-dsb-sort-list]");
    var node = holder.firstElementChild;
    list.appendChild(node);
    Array.prototype.forEach.call(list.children, function (item, i) {
      var order = item.querySelector("[data-dsb-order]");
      if (order) order.value = String(i);
    });
    var body = node.querySelector(".dsb-sort__body");
    if (body) body.hidden = false;
    var first = node.querySelector("input[type=text]");
    if (first) first.focus();
    var form = btn.closest("[data-dsb-form]");
    if (form) form.dispatchEvent(new Event("change", { bubbles: true }));
  });

  /* ------------------------------------------------------------------ */
  /* Live shipping promise                                                */
  /* ------------------------------------------------------------------ */

  var promise = document.querySelector("[data-dsb-promise]");
  if (promise) {
    var fill = function (tpl, vars) {
      return tpl.replace(/\{([a-z_]+)\}/g, function (m, k) {
        return Object.prototype.hasOwnProperty.call(vars, k) ? vars[k] : m;
      });
    };
    var update = function () {
      var get = function (name, fallback) {
        var el = document.querySelector('[data-dsb-var="' + name + '"]');
        return el && el.value !== "" ? el.value : fallback;
      };
      var min = parseInt(get("delivery_min", "1"), 10) || 0;
      var max = parseInt(get("delivery_max", "2"), 10) || 0;
      var vars = {
        cutoff: get("cutoff", "17:30"),
        delivery_min: String(min),
        delivery_max: String(max),
        delivery_range: min === max ? String(min) : min + "–" + max,
        return_days: get("return_days", promise.getAttribute("data-return-days") || "14"),
      };
      promise.textContent = fill(promise.getAttribute("data-tpl-a"), vars) + " · " + fill(promise.getAttribute("data-tpl-b"), vars);
    };
    document.addEventListener("input", function (e) {
      if (e.target.matches && e.target.matches("[data-dsb-var]")) update();
    });
  }

  /* ------------------------------------------------------------------ */
  /* Section rows: the switch in the bar greys the row out right away      */
  /* ------------------------------------------------------------------ */

  document.addEventListener("change", function (e) {
    var input = e.target;
    if (!input || input.type !== "checkbox" || !input.closest) return;
    if (!input.closest(".dsb-sort__bar")) return;
    var row = input.closest("[data-dsb-sort-item]");
    if (row) row.classList.toggle("is-disabled", !input.checked);
  });

  /* ------------------------------------------------------------------ */
  /* Copy buttons (the one-time secret)                                   */
  /* ------------------------------------------------------------------ */

  document.addEventListener("click", function (e) {
    var btn = e.target.closest && e.target.closest("[data-dsb-copy]");
    if (!btn) return;
    e.preventDefault();
    var target = document.getElementById(btn.getAttribute("data-dsb-copy"));
    if (!target) return;
    var text = target.value || target.textContent || "";
    var done = function () {
      var old = btn.textContent;
      btn.textContent = "Gekopieerd";
      window.setTimeout(function () {
        btn.textContent = old;
      }, 1600);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done, function () {
        target.select && target.select();
      });
    } else if (target.select) {
      target.select();
      document.execCommand("copy");
      done();
    }
  });
})();
