"use client";

import Link from "next/link";
import { useEffect, useRef } from "react";
import {
  SOLE,
  UPPER,
  collarRim,
  heelSeam,
  laceLines,
  loft,
  quarterPanel,
  toeCap,
  type LoftedMesh,
} from "@/lib/shoe-last";

interface ShoeStageProps {
  /** Real catalogue size, straight from the API. Omitted when unknown. */
  modelCount?: number | null;
}

/**
 * The turntable.
 *
 * three.js is ~115 KB gzipped — more than the whole JS budget for the page —
 * so it is never in the first load. The section ships as markup plus this
 * ~3 KB controller; the library and the mesh are imported only once the
 * stage is about to come into view, and the loop stops again when it leaves.
 * Below the fold, that costs a scroller who never reaches it nothing.
 *
 * Three ways out, all silent: no WebGL, a failed import, or reduced motion.
 * The first two leave the plate and its shadow, which is a composition on its
 * own; the third builds the shoe and holds it still, drag included.
 */
export function ShoeStage({ modelCount }: ShoeStageProps) {
  const hostRef = useRef<HTMLDivElement>(null);
  const canvasRef = useRef<HTMLCanvasElement>(null);

  useEffect(() => {
    const host = hostRef.current;
    const canvas = canvasRef.current;
    if (!host || !canvas) return;

    let disposed = false;
    let teardown: (() => void) | undefined;

    const armed = new IntersectionObserver(
      (entries) => {
        if (!entries.some((e) => e.isIntersecting)) return;
        armed.disconnect();
        void start();
      },
      { rootMargin: "300px 0px" }
    );
    armed.observe(host);

    async function start() {
      let THREE: typeof import("three");
      try {
        THREE = await import("three");
      } catch {
        return;
      }
      if (disposed || !canvas || !host) return;

      let renderer: import("three").WebGLRenderer;
      try {
        renderer = new THREE.WebGLRenderer({
          canvas,
          antialias: true,
          alpha: true,
          powerPreference: "high-performance",
        });
      } catch {
        return; /* no WebGL — the plate stays as it is */
      }
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

      const scene = new THREE.Scene();
      const camera = new THREE.PerspectiveCamera(26, 1, 0.1, 50);
      camera.position.set(0.05, 1.62, 3.72);
      camera.lookAt(0, 0.34, 0);

      const group = new THREE.Group();
      group.rotation.set(0.055, 0, -0.022);
      scene.add(group);

      const built: import("three").BufferGeometry[] = [];
      const meshFrom = (
        m: LoftedMesh,
        material: import("three").Material,
        shade = false
      ) => {
        const g = new THREE.BufferGeometry();
        g.setAttribute("position", new THREE.BufferAttribute(m.positions, 3));
        g.setIndex(new THREE.BufferAttribute(m.indices, 1));
        if (shade) {
          /* The trough is genuinely concave so it already lights darker;
             this takes it the rest of the way, to the near-black you see
             when you look into a shoe. */
          const n = m.carved.length;
          const colours = new Float32Array(n * 3);
          for (let i = 0; i < n; i++) {
            const t = Math.min(1, m.carved[i] * 1.5);
            const v = 1 - 0.9 * Math.pow(t, 1.4);
            colours[i * 3] = v;
            colours[i * 3 + 1] = v;
            colours[i * 3 + 2] = v;
          }
          g.setAttribute("color", new THREE.BufferAttribute(colours, 3));
        }
        g.computeVertexNormals();
        built.push(g);
        return new THREE.Mesh(g, material);
      };

      const lineFrom = (
        points: number[] | Float32Array,
        material: import("three").Material,
        loop = false
      ) => {
        const g = new THREE.BufferGeometry();
        g.setAttribute(
          "position",
          new THREE.BufferAttribute(
            points instanceof Float32Array ? points : new Float32Array(points),
            3
          )
        );
        built.push(g);
        return loop ? new THREE.LineLoop(g, material) : new THREE.Line(g, material);
      };

      const upper = loft(UPPER, 52, 44);
      const sole = loft(SOLE, 46, 40);

      const upperMat = new THREE.MeshStandardMaterial({
        color: 0xf5f4f1,
        roughness: 0.56,
        metalness: 0.02,
        vertexColors: true,
      });
      const soleMat = new THREE.MeshStandardMaterial({
        color: 0x16110f,
        roughness: 0.44,
        metalness: 0.05,
      });
      const contourMat = new THREE.LineBasicMaterial({
        color: 0x0a0a0a,
        transparent: true,
        opacity: 0.4,
      });
      const detailMat = new THREE.LineBasicMaterial({
        color: 0x0a0a0a,
        transparent: true,
        opacity: 0.42,
      });

      group.add(meshFrom(upper, upperMat, true));
      group.add(meshFrom(sole, soleMat));

      /* The panel seams are what make it read as a drawn sneaker rather than
         as a white blob: the quarter sweep down to the midsole, the toe cap,
         the heel counter, the collar rim and the laces. Evenly-spaced loft
         rings were tried first and made it look like a caterpillar. */
      group.add(lineFrom(quarterPanel(1), contourMat));
      group.add(lineFrom(quarterPanel(-1), contourMat));
      group.add(lineFrom(toeCap(), contourMat));
      group.add(lineFrom(collarRim(), detailMat, true));
      group.add(lineFrom(heelSeam(), detailMat));
      for (const lace of laceLines()) group.add(lineFrom(lace, detailMat));

      scene.add(new THREE.HemisphereLight(0xffffff, 0xdcd7d0, 0.9));
      const key = new THREE.DirectionalLight(0xffffff, 1.3);
      key.position.set(2.6, 3.5, 2.4);
      const rim = new THREE.DirectionalLight(0xffffff, 0.5);
      rim.position.set(-2.9, 1.2, -2.3);
      const fill = new THREE.DirectionalLight(0xffffff, 0.28);
      fill.position.set(0.4, -1.6, 1.4);
      scene.add(key, rim, fill);

      const reduce = window.matchMedia("(prefers-reduced-motion: reduce)")
        .matches;
      const AUTO = reduce ? 0 : 0.3;

      let spin = -0.62;
      let velocity = 0;
      let dragging = false;
      let lastX = 0;
      let dirty = true;
      let raf = 0;
      let last = performance.now();
      let running = false;

      const resize = () => {
        const w = host!.clientWidth;
        const h = host!.clientHeight;
        if (!w || !h) return;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        dirty = true;
      };
      resize();

      const frame = (now: number) => {
        const dt = Math.min(0.05, (now - last) / 1000);
        last = now;
        if (!dragging) {
          if (AUTO > 0 || Math.abs(velocity) > 0.0008) {
            spin += (AUTO + velocity) * dt;
            velocity *= Math.pow(0.0002, dt);
            dirty = true;
          } else {
            velocity = 0;
          }
        }
        if (dirty) {
          group.rotation.y = spin;
          renderer.render(scene, camera);
          dirty = false;
          canvas!.dataset.ready = "1";
        }
        raf = requestAnimationFrame(frame);
      };

      const play = () => {
        if (running) return;
        running = true;
        last = performance.now();
        raf = requestAnimationFrame(frame);
      };
      const pause = () => {
        running = false;
        cancelAnimationFrame(raf);
      };

      const onDown = (e: PointerEvent) => {
        dragging = true;
        lastX = e.clientX;
        velocity = 0;
        canvas!.setPointerCapture(e.pointerId);
      };
      const onMove = (e: PointerEvent) => {
        if (!dragging) return;
        const dx = e.clientX - lastX;
        lastX = e.clientX;
        spin += dx * 0.009;
        velocity = dx * 0.45;
        dirty = true;
      };
      const onUp = (e: PointerEvent) => {
        if (!dragging) return;
        dragging = false;
        try {
          canvas!.releasePointerCapture(e.pointerId);
        } catch {
          /* already released */
        }
      };

      canvas.addEventListener("pointerdown", onDown);
      canvas.addEventListener("pointermove", onMove);
      canvas.addEventListener("pointerup", onUp);
      canvas.addEventListener("pointercancel", onUp);

      const ro = new ResizeObserver(resize);
      ro.observe(host);

      const visible = new IntersectionObserver(
        (entries) => {
          if (entries.some((e) => e.isIntersecting)) play();
          else pause();
        },
        { rootMargin: "100px 0px" }
      );
      visible.observe(host);

      teardown = () => {
        pause();
        visible.disconnect();
        ro.disconnect();
        canvas!.removeEventListener("pointerdown", onDown);
        canvas!.removeEventListener("pointermove", onMove);
        canvas!.removeEventListener("pointerup", onUp);
        canvas!.removeEventListener("pointercancel", onUp);
        for (const g of built) g.dispose();
        upperMat.dispose();
        soleMat.dispose();
        contourMat.dispose();
        detailMat.dispose();
        renderer.dispose();
      };
    }

    return () => {
      disposed = true;
      armed.disconnect();
      teardown?.();
    };
  }, []);

  return (
    <section className="relative overflow-hidden bg-[var(--color-bg-off)] py-20 md:py-28">
      {/* A single soft pool of light behind the object, so the white shoe has
          something to sit against on an off-white field. */}
      <div
        aria-hidden
        className="pointer-events-none absolute left-1/2 top-1/2 h-[560px] w-[560px] -translate-x-1/2 -translate-y-1/2 rounded-full opacity-[0.55] md:left-[68%] md:h-[720px] md:w-[720px]"
        style={{
          background:
            "radial-gradient(circle, rgba(255,255,255,0.95) 0%, rgba(255,255,255,0) 68%)",
        }}
      />

      <div className="shell relative">
        <div className="grid items-center gap-10 lg:grid-cols-[0.78fr_1.22fr] lg:gap-14">
          <div className="reveal-quiet order-2 lg:order-1">
            <h2 className="display display-lg text-[#0a0a0a]">
              Van <span className="tone-em">elke kant</span> bekeken.
            </h2>
            <p className="mt-5 max-w-sm text-[14.5px] leading-relaxed text-[var(--color-muted)]">
              Sleep om te draaien. Zo bekijk je een model voordat je het in huis
              haalt — en zo kijken wij er zelf ook naar voordat het de collectie
              in gaat.
            </p>

            {typeof modelCount === "number" && modelCount > 0 && (
              <p className="mt-7 flex items-baseline gap-2.5">
                <span className="num text-[30px] font-bold leading-none tracking-tight text-[#0a0a0a]">
                  {modelCount}
                </span>
                <span className="text-[12.5px] text-[var(--color-muted)]">
                  modellen in de collectie
                </span>
              </p>
            )}

            <Link
              href="/collectie/alle-producten"
              className="btn btn--lg btn-dark mt-8"
            >
              Shop de collectie
              <span className="btn__badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" aria-hidden>
                  <path d="M5 12h14M13 6l6 6-6 6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </span>
            </Link>
          </div>

          <div className="reveal-quiet order-1 lg:order-2" style={{ "--reveal-delay": "120ms" } as React.CSSProperties}>
            <div
              ref={hostRef}
              className="relative mx-auto aspect-[4/3] w-full max-w-[640px]"
            >
              <canvas
                ref={canvasRef}
                aria-label="Draaiend 3D-model van een sneaker"
                role="img"
                className="shoe-canvas absolute inset-0 h-full w-full"
                style={{ touchAction: "pan-y" }}
              />
              {/* The contact shadow lives in CSS: a shadow map for one object
                  would cost a depth pass every frame for the same ellipse. */}
              <div
                aria-hidden
                className="pointer-events-none absolute bottom-[14%] left-1/2 h-[26px] w-[58%] -translate-x-1/2 rounded-[50%] blur-[11px]"
                style={{ background: "rgba(10,10,10,0.2)" }}
              />
            </div>

            <p className="mt-2 text-center text-[11.5px] text-[var(--color-muted)] lg:text-right">
              Sleep om te draaien
            </p>
          </div>
        </div>
      </div>
    </section>
  );
}
