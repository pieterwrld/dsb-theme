#!/usr/bin/env node
/**
 * Screenshot a route at phone and desktop width, and report what a build log
 * cannot: console errors, how many scroll reveals actually fired, and the
 * real page height.
 *
 * Captures one viewport at a time while scrolling, NOT fullPage. A fullPage
 * shot is taken in one pass, so IntersectionObserver never fires for the
 * sections below the fold and they photograph blank — which reads as a bug
 * that is not there.
 *
 *   npm run shoot                     the homepage, both widths
 *   npm run shoot -- /collectie/dior  another route
 *   npm run shoot -- / --mobile       one width only
 */
import { mkdirSync } from "node:fs";
import { createRequire } from "node:module";

/* Playwright lives in the image, not in this project's node_modules. ESM
   resolution never looks there; CJS require does, so borrow it. */
const { chromium } = createRequire(import.meta.url)("playwright");

const args = process.argv.slice(2);
/* indexOf returns -1 when a flag is absent, and args[-1 + 1] is args[0] —
   which is the route. Read flags explicitly instead. */
const flag = (name, fallback) => {
  const i = args.indexOf(name);
  return i >= 0 && args[i + 1] ? args[i + 1] : fallback;
};

const route = args.find((a) => a.startsWith("/")) ?? "/";
const base = flag("--url", "http://localhost:3100").replace(/\/$/, "");
const out = flag("--out", "/tmp/shots");

const SIZES = [
  { tag: "desktop", width: 1440, height: 900 },
  { tag: "mobile", width: 390, height: 844 },
].filter((s) =>
  args.includes("--mobile") ? s.tag === "mobile"
  : args.includes("--desktop") ? s.tag === "desktop"
  : true
);

mkdirSync(out, { recursive: true });
const browser = await chromium.launch();
let failed = false;

for (const size of SIZES) {
  const page = await browser.newPage({
    viewport: { width: size.width, height: size.height },
    deviceScaleFactor: 1,
  });
  const errors = [];
  page.on("console", (m) => m.type() === "error" && errors.push(m.text()));
  page.on("pageerror", (e) => errors.push(String(e)));

  const res = await page.goto(base + route, { waitUntil: "networkidle", timeout: 60000 });
  await page.waitForTimeout(700);

  const height = await page.evaluate(() => document.body.scrollHeight);
  const shots = Math.min(14, Math.ceil(height / size.height));
  const slug = route.replace(/\//g, "_") || "_home";

  for (let i = 0; i < shots; i++) {
    await page.evaluate((y) => window.scrollTo(0, y), i * size.height);
    await page.waitForTimeout(520);
    await page.screenshot({ path: `${out}/${size.tag}${slug}-${String(i).padStart(2, "0")}.png` });
  }

  const reveals = await page.evaluate(() => {
    const all = document.querySelectorAll(".reveal,.reveal-quiet,.reveal-clip,.reveal-wipe");
    let shown = 0;
    all.forEach((el) => getComputedStyle(el).opacity === "1" && shown++);
    return `${shown}/${all.length}`;
  });

  if (res?.status() !== 200 || errors.length) failed = true;
  console.log(
    `${size.tag.padEnd(8)} status=${res?.status()} height=${height} shots=${shots} reveals=${reveals}` +
      (errors.length ? `\n  CONSOLE ERRORS: ${JSON.stringify(errors.slice(0, 5))}` : "")
  );
  await page.close();
}

await browser.close();
console.log(`\n${failed ? "problems found" : "clean"} — images in ${out}\n`);
process.exit(failed ? 1 : 0);
