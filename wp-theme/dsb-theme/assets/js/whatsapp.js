/**
 * The WhatsApp button (WhatsAppWidget.tsx): opens a small panel of prefilled
 * questions. The links themselves are printed by parts/whatsapp-widget.php.
 *
 * Closes on Escape (focus back on the button), on a press outside the panel,
 * and when a question is chosen. Closed, the panel is inert, so the keyboard
 * cannot wander into it.
 */
(() => {
  "use strict";

  const root = document.querySelector("[data-wa-root]");
  if (!root) return;
  const panel = root.querySelector("[data-wa-panel]");
  const fab = root.querySelector("[data-wa-fab]");
  if (!panel || !fab) return;
  const icons = root.querySelectorAll("[data-wa-icon]");
  const links = panel.querySelectorAll("[data-wa-link]");
  const closeBtn = panel.querySelector("[data-wa-close]");

  let open = false;

  function set(next, { focusButton = false } = {}) {
    open = next;
    panel.classList.toggle("is-open", open);
    panel.setAttribute("aria-hidden", open ? "false" : "true");
    panel.toggleAttribute("inert", !open);
    links.forEach((a) => (a.tabIndex = open ? 0 : -1));
    icons.forEach((i) => i.classList.toggle("is-open", open));
    fab.setAttribute("aria-expanded", open ? "true" : "false");
    fab.setAttribute("aria-label", open ? "WhatsApp sluiten" : "Stel je vraag via WhatsApp");
    if (!open && focusButton) fab.focus();
  }

  fab.addEventListener("click", () => set(!open));
  closeBtn && closeBtn.addEventListener("click", () => set(false, { focusButton: true }));
  links.forEach((a) => a.addEventListener("click", () => set(false)));

  document.addEventListener("keydown", (e) => {
    if (open && e.key === "Escape") set(false, { focusButton: true });
  });
  document.addEventListener("mousedown", (e) => {
    if (open && !panel.contains(e.target) && !fab.contains(e.target)) set(false);
  });
  /* A touch outside closes it too (mousedown alone misses some touch
     browsers that suppress compatibility mouse events). */
  document.addEventListener(
    "touchstart",
    (e) => {
      if (open && !panel.contains(e.target) && !fab.contains(e.target)) set(false);
    },
    { passive: true }
  );
  /* Back from WhatsApp (bfcache restore): start closed, as a fresh page does. */
  window.addEventListener("pageshow", (e) => e.persisted && open && set(false));
})();
