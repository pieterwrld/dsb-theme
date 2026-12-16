/*
 * The checkout (inc/area-checkout.php, woocommerce/checkout/*.php).
 *
 * WooCommerce's own checkout.js does the work: fields, totals, shipping,
 * the gateways and placing the order. This file adds what the shop's layout
 * needs on top of it:
 *  - the coupon bar above the form, applied without leaving the page;
 *  - the "Je bestelling" link at the top on a phone, kept in step with the
 *    total whenever WooCommerce recalculates it.
 *
 * WooCommerce announces its updates as jQuery events on document.body, so
 * those are heard through jQuery; everything else is plain DOM.
 */
(() => {
  "use strict";

  const params = window.wc_checkout_params;
  const $ = window.jQuery;

  /* ---------------------------------------------------------------- coupon */

  const coupon = document.querySelector("[data-co-coupon]");
  if (coupon && params) {
    const input = coupon.querySelector('input[name="coupon_code"]');
    const button = coupon.querySelector('button[type="submit"]');
    const msg = coupon.querySelector("[data-co-coupon-msg]");

    const say = (text, tone) => {
      if (!msg) return;
      msg.textContent = text;
      msg.dataset.tone = tone || "";
      if (input) {
        if (tone === "error") {
          input.setAttribute("aria-invalid", "true");
          input.setAttribute("aria-describedby", msg.id);
        } else {
          input.removeAttribute("aria-invalid");
          input.removeAttribute("aria-describedby");
        }
      }
    };

    /* WooCommerce answers with its notices as HTML; only their text is shown. */
    const noticeText = (html) => {
      const box = document.createElement("div");
      box.innerHTML = html;
      return (box.textContent || "").replace(/\s+/g, " ").trim();
    };

    coupon.addEventListener("submit", (e) => {
      e.preventDefault();
      const code = input ? input.value.trim() : "";
      if (!code) {
        say("Vul eerst een kortingscode in.", "error");
        input && input.focus();
        return;
      }
      if (coupon.classList.contains("is-busy")) return;
      coupon.classList.add("is-busy");
      button && (button.disabled = true);
      say("", "");

      const email = document.querySelector('form.checkout input[name="billing_email"]');
      const body = new URLSearchParams({
        security: params.apply_coupon_nonce,
        coupon_code: code,
        billing_email: email ? email.value : "",
      });

      fetch(String(params.wc_ajax_url).replace("%%endpoint%%", "apply_coupon"), {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
        body,
      })
        .then((r) => r.text())
        .then((html) => {
          const failed = /woocommerce-error|is-error/.test(html);
          const text = noticeText(html);
          if (failed) {
            say(text || "Deze kortingscode werkt niet.", "error");
            input && input.focus();
          } else {
            say(text || "Je kortingscode is toegepast.", "ok");
            input && (input.value = "");
          }
          if ($) {
            $(document.body).trigger("applied_coupon_in_checkout", [code]);
            $(document.body).trigger("update_checkout", { update_shipping_method: false });
          }
        })
        .catch(() => say("Er ging iets mis. Probeer het nog een keer.", "error"))
        .finally(() => {
          coupon.classList.remove("is-busy");
          button && (button.disabled = false);
        });
    });

    input &&
      input.addEventListener("input", () => {
        if (msg && msg.dataset.tone === "error") say("", "");
      });
  }

  /* ------------------------------------------------ the summary link (phone) */

  const jump = document.querySelector("[data-co-jump]");
  const syncJump = () => {
    if (!jump) return;
    const total = document.querySelector(".woocommerce-checkout-review-order-table .order-total td");
    const slot = jump.querySelector("[data-co-jump-total]");
    if (total && slot) {
      const amount = total.querySelector(".woocommerce-Price-amount");
      slot.innerHTML = (amount || total).outerHTML;
    }
  };

  if (jump) {
    jump.addEventListener("click", (e) => {
      const target = document.getElementById("dsb-co-summary");
      if (!target) return;
      e.preventDefault();
      const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      target.scrollIntoView({ behavior: reduce ? "auto" : "smooth", block: "start" });
      target.setAttribute("tabindex", "-1");
      target.focus({ preventScroll: true });
    });
  }

  /* WooCommerce scrolls to its own notices after a failed order; nothing to add there. */
  if ($) $(document.body).on("updated_checkout", syncJump);
})();
