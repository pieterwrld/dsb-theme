#!/usr/bin/env node
/**
 * One command for the three checks that catch what a browser will not tell
 * you: types, a real production build, and references to design tokens that
 * no longer exist.
 *
 * The token check exists because a removed token fails SILENTLY — CSS drops
 * the whole declaration, so `rounded-[var(--radius-lg)]` renders as a square
 * corner and `text-[var(--accent)]` as inherited colour. The page still
 * builds, still ships, and just looks slightly wrong everywhere.
 *
 *   npm run verify            types + tokens + build
 *   npm run verify -- --fast  types + tokens only
 */
import { execFileSync } from "node:child_process";
import { readFileSync, readdirSync, statSync } from "node:fs";
import { join } from "node:path";

const fast = process.argv.includes("--fast");
const fail = [];

const step = (name, fn) => {
  const t = Date.now();
  process.stdout.write(`  ${name} … `);
  try {
    fn();
    console.log(`ok (${((Date.now() - t) / 1000).toFixed(1)}s)`);
  } catch (e) {
    console.log("FAILED");
    fail.push(name);
    const out = e.stdout?.toString() || e.message || "";
    console.log(out.split("\n").slice(-40).join("\n"));
  }
};

const run = (cmd, args) =>
  execFileSync(cmd, args, { stdio: "pipe", encoding: "utf8" });

/**
 * Every token that is defined somewhere a browser will see it: declared in
 * the stylesheet, or handed in from TypeScript — an inline style object, or
 * a next/font `variable`. Both are real definitions, so neither counts as a
 * dead reference; only a token nothing declares at all does.
 */
function definedTokens() {
  const found = new Set();
  const walk = (dir) => {
    for (const entry of readdirSync(dir)) {
      const p = join(dir, entry);
      if (statSync(p).isDirectory()) {
        walk(p);
        continue;
      }
      const body = readFileSync(p, "utf8");
      if (entry.endsWith(".css")) {
        for (const m of body.matchAll(/(--[a-z0-9-]+)\s*:/g)) found.add(m[1]);
      } else if (/\.tsx?$/.test(entry)) {
        for (const m of body.matchAll(/["'](--[a-z0-9-]+)["']/g)) found.add(m[1]);
      }
    }
  };
  walk("src");
  return found;
}

/** Every token the components reference through var(). */
function usedTokens() {
  const hits = new Map();
  const walk = (dir) => {
    for (const entry of readdirSync(dir)) {
      const p = join(dir, entry);
      if (statSync(p).isDirectory()) {
        walk(p);
      } else if (/\.(tsx?|css)$/.test(entry)) {
        const body = readFileSync(p, "utf8");
        for (const m of body.matchAll(/var\((--[a-z0-9-]+)/g)) {
          if (!hits.has(m[1])) hits.set(m[1], new Set());
          hits.get(m[1]).add(p);
        }
      }
    }
  };
  walk("src");
  return hits;
}

console.log("\nVerifying dsb-theme\n");

step("types", () => run("npx", ["tsc", "--noEmit"]));

step("tokens", () => {
  const defined = definedTokens();
  /* Written onto an element by JS, so they appear in no declaration. */
  const runtime = new Set(["--p", "--px", "--py", "--t"]);
  const dead = [];
  for (const [token, files] of usedTokens()) {
    if (defined.has(token) || runtime.has(token)) continue;
    dead.push(`${token}  ←  ${[...files].join(", ")}`);
  }
  if (dead.length) {
    throw new Error(
      `${dead.length} reference(s) to tokens that do not exist:\n` +
        dead.map((d) => `    ${d}`).join("\n")
    );
  }
});

if (!fast) step("build", () => run("npm", ["run", "build"]));

console.log(
  fail.length ? `\n${fail.length} failed: ${fail.join(", ")}\n` : "\nAll clear.\n"
);
process.exit(fail.length ? 1 : 0);
