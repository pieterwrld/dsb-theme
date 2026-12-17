/* DSB Store Manager — admin UI kit. Vanilla JS, no build step.
 *
 * Behaviours are attached by data attributes so every page gets them for
 * free: image pickers, focal points, link controls, sortable lists with
 * drag-and-drop and keyboard buttons, repeaters, search filters, confirms
 * and an unsaved-changes guard.
 */
(function () {
  "use strict";

  var cfg = window.DSB_SM || { i18n: {} };
  var t = function (key, fallback) {
    return (cfg.i18n && cfg.i18n[key]) || fallback;
  };

  /* ---------------------------------------------------------------- */
  /* Dirty state                                                        */
  /* ---------------------------------------------------------------- */

  function markDirty(form) {
    if (!form || form.dataset.dsbDirty === "1") return;
    form.dataset.dsbDirty = "1";
    var label = form.querySelector("[data-dsb-dirty-label]");
    if (label) label.textContent = t("unsaved", "Niet opgeslagen wijzigingen");
    var bar = form.querySelector("[data-dsb-savebar]");
    if (bar) bar.classList.add("is-dirty");
  }

  document.addEventListener("input", function (e) {
    markDirty(e.target.closest && e.target.closest("[data-dsb-form]"));
  });
  document.addEventListener("change", function (e) {
    markDirty(e.target.closest && e.target.closest("[data-dsb-form]"));
  });
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (form.matches && form.matches("[data-dsb-confirm-submit]")) {
      if (!window.confirm(form.getAttribute("data-dsb-confirm-submit"))) {
        e.preventDefault();
        return;
      }
    }
    if (form.dataset) form.dataset.dsbSubmitting = "1";
  });
  window.addEventListener("beforeunload", function (e) {
    var dirty = document.querySelector('[data-dsb-form][data-dsb-dirty="1"]:not([data-dsb-submitting="1"])');
    if (dirty) {
      e.preventDefault();
      e.returnValue = "";
    }
  });

  /* ---------------------------------------------------------------- */
  /* Image picker + focal point                                         */
  /* ---------------------------------------------------------------- */

  function setImage(field, attachment) {
    var img = field.querySelector("[data-dsb-image-img]");
    var id = field.querySelector("[data-dsb-image-id]");
    var state = field.querySelector("[data-dsb-image-state]");
    var remove = field.querySelector("[data-dsb-image-remove]");
    var pick = field.querySelector("[data-dsb-image-pick]");
    var alt = field.querySelector('input[name$="[alt]"]');

    if (attachment) {
      var size = (attachment.sizes && (attachment.sizes.medium_large || attachment.sizes.large || attachment.sizes.full)) || attachment;
      img.src = size.url;
      img.hidden = false;
      id.value = String(attachment.id);
      if (alt && !alt.value && attachment.alt) alt.value = attachment.alt;
      state.textContent = attachment.filename || attachment.title || "";
      remove.hidden = false;
      pick.textContent = "Wijzigen";
      field.classList.add("has-image");
    } else {
      var def = field.getAttribute("data-default-src") || "";
      id.value = "0";
      img.src = def;
      img.hidden = !def;
      state.textContent = def ? t("default_img", "Standaardafbeelding") : field.getAttribute("data-auto-label") || "";
      remove.hidden = true;
      pick.textContent = t("choose", "Afbeelding kiezen");
      field.classList.toggle("has-image", !!def);
    }
    markDirty(field.closest("[data-dsb-form]"));
  }

  document.addEventListener("click", function (e) {
    var pick = e.target.closest && e.target.closest("[data-dsb-image-pick]");
    if (pick) {
      e.preventDefault();
      var field = pick.closest("[data-dsb-image]");
      if (!window.wp || !wp.media) return;
      var frame = wp.media({
        title: t("choose", "Afbeelding kiezen"),
        button: { text: t("use", "Deze afbeelding gebruiken") },
        library: { type: "image" },
        multiple: false,
      });
      frame.on("select", function () {
        setImage(field, frame.state().get("selection").first().toJSON());
      });
      frame.open();
      return;
    }
    var remove = e.target.closest && e.target.closest("[data-dsb-image-remove]");
    if (remove) {
      e.preventDefault();
      setImage(remove.closest("[data-dsb-image]"), null);
    }
  });

  function setFocal(preview, x, y) {
    var field = preview.closest("[data-dsb-image]");
    x = Math.max(0, Math.min(100, Math.round(x)));
    y = Math.max(0, Math.min(100, Math.round(y)));
    field.querySelector("[data-dsb-focal-x]").value = String(x);
    field.querySelector("[data-dsb-focal-y]").value = String(y);
    var dot = preview.querySelector("[data-dsb-focal-dot]");
    if (dot) {
      dot.style.left = x + "%";
      dot.style.top = y + "%";
    }
    var img = preview.querySelector("img");
    if (img) img.style.objectPosition = x + "% " + y + "%";
    markDirty(field.closest("[data-dsb-form]"));
  }

  document.addEventListener("click", function (e) {
    var preview = e.target.closest && e.target.closest("[data-dsb-focal]");
    if (!preview) return;
    var img = preview.querySelector("img");
    if (!img || img.hidden) return;
    var r = img.getBoundingClientRect();
    setFocal(preview, ((e.clientX - r.left) / r.width) * 100, ((e.clientY - r.top) / r.height) * 100);
  });

  document.addEventListener("keydown", function (e) {
    var preview = e.target.closest && e.target.closest("[data-dsb-focal]");
    if (!preview) return;
    var keys = { ArrowLeft: [-5, 0], ArrowRight: [5, 0], ArrowUp: [0, -5], ArrowDown: [0, 5] };
    var step = keys[e.key];
    if (!step) return;
    e.preventDefault();
    var field = preview.closest("[data-dsb-image]");
    var x = parseInt(field.querySelector("[data-dsb-focal-x]").value, 10) || 50;
    var y = parseInt(field.querySelector("[data-dsb-focal-y]").value, 10) || 50;
    setFocal(preview, x + step[0], y + step[1]);
  });

  /* ---------------------------------------------------------------- */
  /* Link controls                                                      */
  /* ---------------------------------------------------------------- */

  document.addEventListener("change", function (e) {
    if (!e.target.matches || !e.target.matches("[data-dsb-link-type]")) return;
    var wrap = e.target.closest("[data-dsb-link]");
    var type = e.target.value;
    wrap.querySelectorAll("[data-dsb-link-value]").forEach(function (el) {
      el.hidden = el.getAttribute("data-dsb-link-value") !== type;
    });
  });

  /* ---------------------------------------------------------------- */
  /* Sortable lists                                                     */
  /* ---------------------------------------------------------------- */

  function renumber(list) {
    var items = Array.prototype.filter.call(list.children, function (el) {
      return el.matches("[data-dsb-sort-item]");
    });
    items.forEach(function (item, i) {
      var order = Array.prototype.find.call(item.querySelectorAll("[data-dsb-order]"), function (input) {
        return input.closest("[data-dsb-sort-item]") === item;
      });
      if (order) order.value = String(i);
    });
  }

  // Keep the visible position numbers (1,2,3…) in step with the DOM order.
  function renumberPositions(list) {
    if (!list) return;
    var n = 0;
    Array.prototype.forEach.call(list.children, function (el) {
      if (!el.matches || !el.matches("[data-dsb-sort-item]")) return;
      var badge = el.querySelector(".dsb-order-pos");
      if (badge) badge.textContent = String(++n);
    });
  }

  function announce(text) {
    var live = document.getElementById("dsb-live");
    if (!live) {
      live = document.createElement("div");
      live.id = "dsb-live";
      live.className = "screen-reader-text";
      live.setAttribute("aria-live", "polite");
      document.body.appendChild(live);
    }
    live.textContent = text;
  }

  document.addEventListener("click", function (e) {
    var move = e.target.closest && e.target.closest("[data-dsb-move]");
    if (move) {
      e.preventDefault();
      var item = move.closest("[data-dsb-sort-item]");
      var list = item.parentElement;
      var dir = move.getAttribute("data-dsb-move");
      if (dir === "up" && item.previousElementSibling) {
        list.insertBefore(item, item.previousElementSibling);
      } else if (dir === "down" && item.nextElementSibling) {
        list.insertBefore(item.nextElementSibling, item);
      } else if (dir === "top" && list.firstElementChild !== item) {
        list.insertBefore(item, list.firstElementChild);
        item.scrollIntoView({ block: "nearest" });
      } else if (dir === "bottom" && list.lastElementChild !== item) {
        list.appendChild(item);
      }
      renumber(list);
      renumberPositions(list);
      move.focus();
      announce(t("moved", "Volgorde aangepast."));
      markDirty(item.closest("[data-dsb-form]"));
      return;
    }
    var collapse = e.target.closest && e.target.closest("[data-dsb-collapse]");
    if (collapse) {
      e.preventDefault();
      var it = collapse.closest("[data-dsb-sort-item]");
      var body = it.querySelector(".dsb-sort__body");
      var open = body.hidden;
      body.hidden = !open;
      collapse.setAttribute("aria-expanded", open ? "true" : "false");
      return;
    }
    var remove = e.target.closest && e.target.closest("[data-dsb-remove]");
    if (remove) {
      e.preventDefault();
      if (!window.confirm(t("remove", "Weet je zeker dat je dit wilt verwijderen?"))) return;
      var row = remove.closest("[data-dsb-sort-item], [data-dsb-row]");
      var form = row.closest("[data-dsb-form]");
      var parent = row.parentElement;
      row.remove();
      if (parent) renumber(parent);
      markDirty(form);
      return;
    }
    var add = e.target.closest && e.target.closest("[data-dsb-add]");
    if (add) {
      e.preventDefault();
      var tpl = document.getElementById(add.getAttribute("data-dsb-add"));
      if (!tpl) return;
      var key = "n" + Date.now().toString(36) + Math.floor(Math.random() * 1000);
      var html = tpl.innerHTML.replace(/__i__/g, key);
      var holder = document.createElement("div");
      holder.innerHTML = html.trim();
      var target = add.closest("[data-dsb-sort]");
      var listEl = target ? target.querySelector("[data-dsb-sort-list]") : add.previousElementSibling;
      var node = holder.firstElementChild;
      listEl.appendChild(node);
      renumber(listEl);
      var firstInput = node.querySelector("input[type=text], select, textarea");
      var body2 = node.querySelector(".dsb-sort__body");
      if (body2) body2.hidden = false;
      if (firstInput) firstInput.focus();
      markDirty(add.closest("[data-dsb-form]"));
    }
  });

  // Drag-and-drop with the handle. Items only move within their own list.
  var dragging = null;
  document.addEventListener("dragstart", function (e) {
    var handle = e.target.closest && e.target.closest("[data-dsb-drag]");
    if (!handle) return;
    dragging = handle.closest("[data-dsb-sort-item]");
    dragging.classList.add("is-dragging");
    e.dataTransfer.effectAllowed = "move";
    try {
      e.dataTransfer.setData("text/plain", "");
      e.dataTransfer.setDragImage(dragging, 20, 20);
    } catch (err) {
      /* Safari */
    }
  });
  document.addEventListener("dragover", function (e) {
    if (!dragging) return;
    var over = e.target.closest && e.target.closest("[data-dsb-sort-item]");
    if (!over || over === dragging || over.parentElement !== dragging.parentElement) return;
    e.preventDefault();
    var r = over.getBoundingClientRect();
    var after = e.clientY > r.top + r.height / 2;
    over.parentElement.insertBefore(dragging, after ? over.nextSibling : over);
  });
  document.addEventListener("dragend", function () {
    if (!dragging) return;
    dragging.classList.remove("is-dragging");
    renumber(dragging.parentElement);
    renumberPositions(dragging.parentElement);
    markDirty(dragging.closest("[data-dsb-form]"));
    dragging = null;
  });

  // Live title: the first text input of an item names it in the bar.
  document.addEventListener("input", function (e) {
    if (!e.target.matches || !e.target.matches("[data-dsb-title-source]")) return;
    var item = e.target.closest("[data-dsb-sort-item]");
    var title = item && item.querySelector("[data-dsb-sort-title]");
    if (title) title.textContent = e.target.value || "—";
  });

  /* ---------------------------------------------------------------- */
  /* Search filters, select-all, confirms                               */
  /* ---------------------------------------------------------------- */

  document.addEventListener("input", function (e) {
    if (!e.target.matches || !e.target.matches("[data-dsb-filter]")) return;
    var scope = e.target.closest("[data-dsb-filter-scope]") || document;
    var q = e.target.value.trim().toLowerCase();
    scope.querySelectorAll("[data-dsb-filter-item]").forEach(function (el) {
      el.hidden = q !== "" && el.textContent.toLowerCase().indexOf(q) === -1;
    });
  });

  document.addEventListener("change", function (e) {
    if (!e.target.matches || !e.target.matches("[data-dsb-select-all]")) return;
    var scope = e.target.closest("[data-dsb-select-scope]") || document;
    scope.querySelectorAll('input[type=checkbox][data-dsb-select-item]').forEach(function (box) {
      if (!box.closest("[hidden]")) box.checked = e.target.checked;
    });
    scope.dispatchEvent(new CustomEvent("dsb:selection", { bubbles: true }));
  });

  document.addEventListener("click", function (e) {
    var el = e.target.closest && e.target.closest("[data-dsb-confirm]");
    if (el && !window.confirm(el.getAttribute("data-dsb-confirm"))) {
      e.preventDefault();
      e.stopPropagation();
    }
  });

  // Copy buttons: data-dsb-copy="<input id>".
  document.addEventListener("click", function (e) {
    var btn = e.target.closest && e.target.closest("[data-dsb-copy]");
    if (!btn) return;
    var field = document.getElementById(btn.getAttribute("data-dsb-copy"));
    if (!field) return;
    var label = btn.textContent;
    var done = function () {
      btn.textContent = (window.DSB_SM && DSB_SM.i18n && DSB_SM.i18n.copied) || "Gekopieerd";
      window.setTimeout(function () { btn.textContent = label; }, 1600);
    };
    var fallback = function () {
      field.focus();
      field.select();
      try { document.execCommand("copy"); done(); } catch (err) { /* selected; the user can copy */ }
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(field.value).then(done, fallback);
    } else {
      fallback();
    }
  });

  // WooCommerce's product search fields need a nudge after we add rows.
  document.addEventListener("click", function (e) {
    if (e.target.closest && e.target.closest("[data-dsb-add]") && window.jQuery) {
      window.setTimeout(function () {
        window.jQuery(document.body).trigger("wc-enhanced-select-init");
      }, 0);
    }
  });

  /* ---------------------------------------------------------------- */
  /* Volgorde — live save (fetch, no page reload)                       */
  /* ---------------------------------------------------------------- */

  function orderSave(form, reset) {
    if (!cfg.ajax) return false; // no endpoint known → let the form submit the classic way
    var saveBtns = form.querySelectorAll("[data-dsb-order-save], [data-dsb-order-reset]");
    var label = form.querySelector("[data-dsb-dirty-label]");
    var bar = form.querySelector("[data-dsb-savebar]");
    saveBtns.forEach(function (b) { b.disabled = true; });
    if (bar) bar.classList.remove("is-dirty");
    if (label) label.textContent = t("saving", "Bezig met opslaan…");

    var body = new FormData();
    body.append("action", "dsb_sm_order_ajax");
    body.append("nonce", cfg.nonce || "");
    body.append("context", form.getAttribute("data-context") || "");
    if (reset) {
      body.append("reset", "1");
    } else {
      form.querySelectorAll('[data-dsb-sort-list] input[name="pins[]"]').forEach(function (inp) {
        body.append("pins[]", inp.value);
      });
    }

    fetch(cfg.ajax, { method: "POST", credentials: "same-origin", body: body })
      .then(function (r) { return r.json().catch(function () { return null; }); })
      .then(function (res) {
        saveBtns.forEach(function (b) { b.disabled = false; });
        if (res && res.success) {
          form.dataset.dsbDirty = "0";
          if (bar) bar.classList.remove("is-dirty");
          if (label) label.textContent = (res.data && res.data.message) || t("saved", "Opgeslagen ✓");
          if (reset) window.setTimeout(function () { window.location.reload(); }, 700);
        } else {
          if (bar) bar.classList.add("is-dirty");
          if (label) label.textContent = (res && res.data && res.data.message) || t("save_error", "Opslaan mislukt. Probeer opnieuw.");
        }
      })
      .catch(function () {
        saveBtns.forEach(function (b) { b.disabled = false; });
        if (bar) bar.classList.add("is-dirty");
        if (label) label.textContent = t("save_error", "Opslaan mislukt. Controleer je verbinding.");
      });
    return true;
  }

  // Save: the button is type=submit, so this also catches Enter. Classic POST
  // stays the fallback when JS or the AJAX endpoint is unavailable.
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form.matches || !form.matches("[data-dsb-order-form]")) return;
    if (e.defaultPrevented) return;
    if (orderSave(form, false)) e.preventDefault();
  });

  // Reset: a plain button (no classic submit), guarded by data-dsb-confirm,
  // which runs first and cancels this click if the user says no.
  document.addEventListener("click", function (e) {
    var reset = e.target.closest && e.target.closest("[data-dsb-order-reset]");
    if (!reset || e.defaultPrevented) return;
    var form = reset.closest("[data-dsb-order-form]");
    if (form) orderSave(form, true);
  });
})();
