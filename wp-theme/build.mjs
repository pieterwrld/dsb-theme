#!/usr/bin/env node
/**
 * Builds the WordPress theme's assets from the storefront's own sources, so
 * the two never drift:
 *
 *   1. config/defaults.json      ← dsb-plugins/dsb-store-manager/config/defaults.json
 *   2. assets/brand, assets/media ← public/brand, public/media
 *   3. assets/css/app.css         ← src/app/globals.css (+ wp-theme/src/*.css),
 *      compiled by Tailwind v4 against the theme's PHP and JS instead of src/
 *   4. dist/dsb-theme.zip and dist/dsb-store-manager.zip (with --zip) — for
 *      upload in wp-admin (deploy/README.md, "Without SSH")
 *
 *   node wp-theme/build.mjs [--css-only] [--zip]
 *
 * --css-only skips steps 1–2. The CSS step is safe to run concurrently: each
 * run writes its own input file and swaps app.css in atomically.
 */
import { execFileSync } from "node:child_process";
import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, renameSync, rmSync, writeFileSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const here = dirname(fileURLToPath(import.meta.url));
const repo = resolve(here, "..");
const theme = join(here, "dsb-theme");
const work = join(here, ".build");

mkdirSync(work, { recursive: true });
const cssOnly = process.argv.includes("--css-only");

if (!cssOnly) {
  // 1. Configuration defaults, shared with the plugin and the Next app.
  mkdirSync(join(theme, "config"), { recursive: true });
  cpSync(join(repo, "dsb-plugins/dsb-store-manager/config/defaults.json"), join(theme, "config/defaults.json"));

  // 2. The storefront's own images.
  for (const dir of ["brand", "media"]) {
    rmSync(join(theme, "assets", dir), { recursive: true, force: true });
    cpSync(join(repo, "public", dir), join(theme, "assets", dir), { recursive: true });
  }
}

// 3. CSS: the storefront's stylesheet, scanning the theme instead of src/.
const globals = readFileSync(join(repo, "src/app/globals.css"), "utf8");
if (!globals.startsWith('@import "tailwindcss";')) {
  throw new Error('globals.css no longer starts with @import "tailwindcss"; update wp-theme/build.mjs');
}
const fonts = `
@font-face {
  font-family: "Geist";
  src: url("../fonts/Geist-Variable.woff2") format("woff2");
  font-weight: 100 900;
  font-style: normal;
  font-display: swap;
}
@font-face {
  font-family: "Geist Mono";
  src: url("../fonts/GeistMono-Variable.woff2") format("woff2");
  font-weight: 100 900;
  font-style: normal;
  font-display: swap;
}
/* The metric-matched fallbacks next/font gives the storefront: Arial sized to
   Geist's metrics, so text keeps its box while the web font loads and glyphs
   Geist lacks (the sale badge's ✦, the links' →) come from the same face as
   there. The stacks below are the storefront's own, plus the generic family:
   no system UI font in between, which would draw those glyphs differently. */
@font-face {
  font-family: "Geist Fallback";
  src: local("Arial");
  ascent-override: 95.94%;
  descent-override: 28.16%;
  line-gap-override: 0%;
  size-adjust: 104.76%;
}
@font-face {
  font-family: "Geist Mono Fallback";
  src: local("Arial");
  ascent-override: 74.67%;
  descent-override: 21.92%;
  line-gap-override: 0%;
  size-adjust: 134.59%;
}
:root {
  --font-geist-sans: "Geist", "Geist Fallback", sans-serif;
  --font-geist-mono: "Geist Mono", "Geist Mono Fallback", monospace;
}
`;
const extras = existsSync(join(here, "src"))
  ? readdirSync(join(here, "src"))
      .filter((f) => f.endsWith(".css"))
      .sort()
      .map((f) => `\n/* ---- wp-theme/src/${f} ---- */\n` + readFileSync(join(here, "src", f), "utf8"))
      .join("\n")
  : "";
const input =
  '@import "tailwindcss" source(none);\n' +
  '@source "../dsb-theme/**/*.php";\n' +
  '@source "../dsb-theme/assets/js/**/*.js";\n' +
  fonts +
  globals.slice('@import "tailwindcss";'.length) +
  extras;
const inputFile = join(work, `input-${process.pid}.css`);
const outFile = join(theme, "assets/css/app.css");
const tmpOut = `${outFile}.${process.pid}.tmp`;
writeFileSync(inputFile, input);

const cli = join(repo, "node_modules/.bin/tailwindcss");
try {
  execFileSync(cli, ["-i", inputFile, "-o", tmpOut, "--minify"], { stdio: "inherit", cwd: here });
  renameSync(tmpOut, outFile);
} finally {
  rmSync(inputFile, { force: true });
  rmSync(tmpOut, { force: true });
}

// 4. Optional zip for upload.
if (process.argv.includes("--zip")) {
  mkdirSync(join(here, "dist"), { recursive: true });
  const zip = join(here, "dist/dsb-theme.zip");
  rmSync(zip, { force: true });
  execFileSync("zip", ["-rq", zip, "dsb-theme", "-x", "*.DS_Store"], { cwd: here, stdio: "inherit" });
  console.log("zip:", zip);
  // The store manager plugin, for Plugins → Upload, without its test tools.
  const pluginZip = join(here, "dist/dsb-store-manager.zip");
  rmSync(pluginZip, { force: true });
  execFileSync("zip", ["-rq", pluginZip, "dsb-store-manager", "-x", "*.DS_Store", "dsb-store-manager/tests/*"], {
    cwd: join(here, "../dsb-plugins"),
    stdio: "inherit",
  });
  console.log("zip:", pluginZip);
}
console.log("theme assets built");
