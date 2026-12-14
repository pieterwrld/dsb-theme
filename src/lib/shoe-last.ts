/**
 * The shoe, as numbers.
 *
 * No GLB, no download: the model is lofted here from a handful of control
 * points, the way a last is drawn — a width, a top line and a sole line
 * sampled along the length of the foot, each cross-section a superellipse
 * that is flat underneath and round on top. That keeps it honest (it is a
 * drawing of a sneaker, not a claim to be any brand's model), tiny (a few
 * hundred bytes of control points instead of megabytes of mesh) and exact:
 * the silhouette can be tuned by moving a number rather than by re-exporting.
 *
 * The proportions are a real low-top's: the whole shoe is 0.40 as tall as it
 * is long, the midsole is thickest under the heel, the ground line is flat
 * until the toe springs off it, and the toe box stays broad almost to the
 * tip. An earlier set of numbers missed every one of those and lofted a
 * moccasin — the silhouette is the part that has to be right, because at
 * this size it is most of what anyone sees.
 *
 * The ankle opening is a trough pressed into the top of the upper rather
 * than a hole cut through it: a closed surface needs no boolean, lights
 * itself correctly because it is genuinely concave, and carries the tongue
 * as a ridge rising back out of it.
 *
 * Nothing here imports three. It returns plain typed arrays so the geometry
 * can be built, measured and unit-tested without a WebGL context, and so the
 * three import stays in one lazily-loaded place.
 *
 * Axes: x runs heel (-0.95) to toe (+1.0), y is up, z is across the foot.
 */

type Knot = readonly [u: number, value: number];

/** Smoothstep between knots: C1 at every knot, monotone between them. */
function sample(knots: readonly Knot[], u: number): number {
  if (u <= knots[0][0]) return knots[0][1];
  const last = knots[knots.length - 1];
  if (u >= last[0]) return last[1];
  let i = 0;
  while (i < knots.length - 2 && knots[i + 1][0] < u) i++;
  const [u0, v0] = knots[i];
  const [u1, v1] = knots[i + 1];
  const t = (u - u0) / (u1 - u0);
  return v0 + (v1 - v0) * t * t * (3 - 2 * t);
}

const smooth = (t: number) => {
  const k = Math.min(1, Math.max(0, t));
  return k * k * (3 - 2 * k);
};

/** 1 at the centre of [a,b], 0 at its edges, smooth throughout. */
const window01 = (x: number, a: number, b: number) => {
  if (x <= a || x >= b) return 0;
  const t = (x - a) / (b - a);
  return smooth(t < 0.5 ? t * 2 : (1 - t) * 2);
};

export interface LastProfile {
  width: readonly Knot[];
  top: readonly Knot[];
  bottom: readonly Knot[];
  nUp: number;
  nLow: number;
  uFrom: number;
  uTo: number;
  /** Ankle trough and tongue, pressed into the top surface. */
  carve?: boolean;
}

/* The upper. Collar peaks just ahead of the heel, the throat dips at the
   instep, and the toe box holds its width to u≈0.92 before rounding off. */
export const UPPER: LastProfile = {
  width: [
    [-0.022, 0.0413],
    [0, 0.2183],
    [0.1, 0.2891],
    [0.32, 0.2620],
    [0.6, 0.3540],
    [0.8, 0.3328],
    [0.92, 0.2785],
    [0.985, 0.1982],
    [1.02, 0.0496],
  ],
  top: [
    [-0.022, 0.6],
    [0, 0.7],
    [0.09, 0.738],
    [0.2, 0.702],
    [0.32, 0.616],
    [0.42, 0.502],
    [0.52, 0.438],
    [0.66, 0.382],
    [0.8, 0.318],
    [0.91, 0.262],
    [0.98, 0.228],
    [1.012, 0.208],
  ],
  bottom: [
    [-0.022, 0.21],
    [0, 0.19],
    [0.15, 0.15],
    [0.45, 0.132],
    [0.7, 0.14],
    [0.88, 0.162],
    [1.0, 0.184],
    [1.012, 0.194],
  ],
  nUp: 3.5,
  nLow: 5,
  uFrom: -0.022,
  uTo: 0.992,
  carve: true,
};

/* The midsole: a slab, so both halves of its section are flat. Thickest
   under the heel (0.20), waisted at the arch (0.14), flat on the ground to
   u≈0.70 and then sprung off it. */
export const SOLE: LastProfile = {
  width: [
    [-0.025, 0.0472],
    [0, 0.2419],
    [0.1, 0.3103],
    [0.32, 0.2856],
    [0.6, 0.3752],
    [0.8, 0.3540],
    [0.92, 0.2974],
    [0.985, 0.2195],
    [1.015, 0.0614],
  ],
  top: [
    [-0.025, 0.256],
    [0, 0.24],
    [0.15, 0.188],
    [0.45, 0.164],
    [0.7, 0.172],
    [0.88, 0.202],
    [1.0, 0.256],
    [1.025, 0.278],
  ],
  bottom: [
    [-0.025, 0.056],
    [0, 0.018],
    [0.08, 0.004],
    [0.7, 0.004],
    [0.84, 0.024],
    [0.94, 0.072],
    [1.0, 0.136],
    [1.025, 0.176],
  ],
  nUp: 7,
  nLow: 9,
  uFrom: -0.032,
  uTo: 1.022,
};

export const COLLAR = { from: 0.04, to: 0.46, depth: 0.305, halfAngle: 0.86 };
export const TONGUE = { from: 0.235, to: 0.49, height: 0.245, halfAngle: 0.36 };

export function xAt(u: number): number {
  return -0.95 + u * 1.95;
}

/**
 * How far down the top surface is pressed at (u, phi): the ankle trough,
 * less the tongue rising back out of its front half.
 */
export function carveAt(u: number, phi: number): number {
  const up = Math.sin(phi);
  if (up <= 0) return 0;
  /* Only the top of the section is carved, fading to nothing at the sides. */
  const across = Math.max(0, 1 - Math.abs(phi - Math.PI / 2) / COLLAR.halfAngle);
  if (across <= 0) return 0;
  const along = window01(u, COLLAR.from, COLLAR.to);
  const dip = COLLAR.depth * along * Math.pow(across, 0.45);

  const tAcross = Math.max(0, 1 - Math.abs(phi - Math.PI / 2) / TONGUE.halfAngle);
  const tongue =
    TONGUE.height * window01(u, TONGUE.from, TONGUE.to) * smooth(tAcross);

  return Math.max(0, dip - tongue);
}

export interface LoftedMesh {
  positions: Float32Array;
  normals: Float32Array | null;
  /** 0 = untouched surface, 1 = deepest point of the trough. */
  carved: Float32Array;
  indices: Uint16Array;
  rings: Float32Array[];
}

function sectionPoint(
  profile: LastProfile,
  u: number,
  phi: number,
  lift = 0
): { y: number; z: number; carve: number } {
  const w = sample(profile.width, u) + lift;
  const yTop = sample(profile.top, u);
  const yBot = sample(profile.bottom, u);
  const cy = (yTop + yBot) / 2;
  const ry = (yTop - yBot) / 2 + lift;
  const c = Math.cos(phi);
  const s = Math.sin(phi);
  /* Blend the exponent across the equator instead of switching it, or the
     surface creases in a ring right where the light catches it. */
  const k = smooth(Math.min(1, Math.max(0, -s)));
  const e = 2 / (profile.nUp + (profile.nLow - profile.nUp) * k);
  const carve = profile.carve ? carveAt(u, phi) : 0;
  return {
    y: cy + ry * Math.sign(s) * Math.pow(Math.abs(s), e) - carve,
    z: w * Math.sign(c) * Math.pow(Math.abs(c), e),
    carve,
  };
}

/**
 * Loft a profile into a closed surface: `rings` cross-sections of `segments`
 * points each, stitched into a quad grid and fanned shut at both ends.
 */
export function loft(
  profile: LastProfile,
  rings = 52,
  segments = 44
): LoftedMesh {
  const { uFrom, uTo } = profile;
  const ringList: Float32Array[] = [];
  const pos: number[] = [];
  const carved: number[] = [];
  const maxCarve = COLLAR.depth;

  for (let i = 0; i < rings; i++) {
    const u = uFrom + ((uTo - uFrom) * i) / (rings - 1);
    const x = xAt(u);
    const ring = new Float32Array(segments * 3);
    for (let j = 0; j < segments; j++) {
      const phi = (j / segments) * Math.PI * 2;
      const { y, z, carve } = sectionPoint(profile, u, phi);
      ring[j * 3] = x;
      ring[j * 3 + 1] = y;
      ring[j * 3 + 2] = z;
      pos.push(x, y, z);
      carved.push(carve / maxCarve);
    }
    ringList.push(ring);
  }

  const idx: number[] = [];
  for (let i = 0; i < rings - 1; i++) {
    for (let j = 0; j < segments; j++) {
      const a = i * segments + j;
      const b = i * segments + ((j + 1) % segments);
      const c = (i + 1) * segments + j;
      const d = (i + 1) * segments + ((j + 1) % segments);
      idx.push(a, c, b, b, c, d);
    }
  }

  /* Caps. Both end rings are small, so a fan to their centre closes the
     form without a visible pinch. Wind the heel fan to face -x and the toe
     fan to face +x: get either backwards and back-face culling opens a hole
     straight through the shoe. */
  const centre = (ringIndex: number) => {
    let x = 0;
    let y = 0;
    let z = 0;
    for (let j = 0; j < segments; j++) {
      x += pos[(ringIndex * segments + j) * 3];
      y += pos[(ringIndex * segments + j) * 3 + 1];
      z += pos[(ringIndex * segments + j) * 3 + 2];
    }
    return [x / segments, y / segments, z / segments] as const;
  };

  const heelCentre = pos.length / 3;
  pos.push(...centre(0));
  carved.push(0);
  for (let j = 0; j < segments; j++) {
    idx.push(heelCentre, j, (j + 1) % segments);
  }

  const toeRing = (rings - 1) * segments;
  const toeCentre = pos.length / 3;
  pos.push(...centre(rings - 1));
  carved.push(0);
  for (let j = 0; j < segments; j++) {
    idx.push(toeCentre, toeRing + ((j + 1) % segments), toeRing + j);
  }

  return {
    positions: new Float32Array(pos),
    normals: null,
    carved: new Float32Array(carved),
    indices: new Uint16Array(idx),
    rings: ringList,
  };
}

/** A point on the upper's surface, for lines that sit on the shoe. */
export function upperPoint(
  u: number,
  phi: number,
  lift = 0.005
): [number, number, number] {
  const { y, z } = sectionPoint(UPPER, u, phi, lift);
  return [xAt(u), y, z];
}

function polyline(
  from: number,
  to: number,
  steps: number,
  at: (t: number) => [number, number, number]
): number[] {
  const pts: number[] = [];
  for (let i = 0; i <= steps; i++) {
    const t = i / steps;
    pts.push(...at(from + (to - from) * t));
  }
  return pts;
}

/** The rim of the ankle opening, all the way round. */
export function collarRim(): number[] {
  const pts: number[] = [];
  const edge = (u: number, side: 1 | -1) =>
    upperPoint(u, Math.PI / 2 + side * COLLAR.halfAngle * 0.88, 0.006);
  pts.push(...polyline(COLLAR.from + 0.005, COLLAR.to - 0.01, 30, (u) => edge(u, -1)));
  pts.push(...polyline(COLLAR.to - 0.01, COLLAR.from + 0.005, 30, (u) => edge(u, 1)));
  return pts;
}

/** Laces: a chord from rim to rim, sagging a little over the tongue. */
export function laceLines(): number[][] {
  const out: number[][] = [];
  for (let n = 0; n < 4; n++) {
    const u = 0.272 + n * 0.048;
    const edge = COLLAR.halfAngle * 0.99;
    const left = upperPoint(u, Math.PI / 2 - edge, 0.008);
    const right = upperPoint(u, Math.PI / 2 + edge, 0.008);
    const rise = Math.max(left[1], right[1]) + 0.026;
    out.push(
      polyline(0, 1, 12, (t) => [
        left[0] + (right[0] - left[0]) * t,
        left[1] + (right[1] - left[1]) * t + (rise - left[1]) * 4 * t * (1 - t),
        left[2] + (right[2] - left[2]) * t,
      ])
    );
  }
  return out;
}

/** The quarter panel: the long sweep from the collar down to the midsole. */
export function quarterPanel(side: 1 | -1): number[] {
  return polyline(0, 1, 34, (t) => {
    const u = 0.1 + t * 0.56;
    const phi = side * (Math.PI / 2 - (0.72 + 0.78 * smooth(t)));
    return upperPoint(u, phi < 0 ? phi + Math.PI * 2 : phi, 0.006);
  });
}

/** The toe cap: a seam arcing over the toe box. */
export function toeCap(): number[] {
  return polyline(-1, 1, 26, (s) => {
    const phi = Math.PI / 2 + s * 1.5;
    return upperPoint(0.82 - 0.085 * Math.abs(s), phi, 0.006);
  });
}

/** The heel counter: a seam up the back quarter. */
export function heelSeam(): number[] {
  return polyline(0.012, 0.085, 16, (u) => upperPoint(u, Math.PI / 2, 0.006));
}
