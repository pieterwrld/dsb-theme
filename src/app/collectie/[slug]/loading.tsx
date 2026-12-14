/**
 * What you see the instant you tap a collection.
 *
 * Without this the browser sat on the old page until the server had the new
 * one assembled — nothing moved, so the tap read as ignored. The route is
 * cached and rebuilt in the background, so most visits never show this; it is
 * for the first visit to a collection, and for the moment after the cache
 * turns over.
 *
 * It mirrors the real page's shape — masthead, brand rail, filter bar, grid —
 * so nothing jumps when the content lands.
 */
export default function Loading() {
  return (
    <>
      <section className="coll-head relative isolate overflow-hidden">
        <div className="noise absolute inset-0" aria-hidden="true" />
        <div className="shell relative z-10 pb-16 pt-12 md:pb-24 md:pt-16">
          <div className="sk h-3 w-20 bg-white/15" />
          <div className="sk mt-4 h-11 w-[min(22rem,70%)] bg-white/15 md:h-16" />
          <div className="sk mt-5 h-3 w-[min(26rem,85%)] bg-white/10" />
        </div>
      </section>

      <div className="border-b border-[var(--color-border-custom)]">
        <div className="shell flex gap-2 py-3.5">
          {Array.from({ length: 6 }).map((_, i) => (
            <div key={i} className="sk h-8 w-24 flex-shrink-0 rounded-full" />
          ))}
        </div>
      </div>

      <div className="border-b border-[var(--color-border-custom)]">
        <div className="shell flex items-center justify-between gap-3 py-3">
          <div className="sk h-8 w-28 rounded-[4px]" />
          <div className="sk h-8 w-36 rounded-[4px]" />
        </div>
      </div>

      <div className="shell grid grid-cols-2 gap-x-3 gap-y-8 py-8 md:grid-cols-3 lg:grid-cols-4">
        {Array.from({ length: 8 }).map((_, i) => (
          <div key={i}>
            <div className="sk aspect-square rounded-[14px]" />
            <div className="sk mt-3 h-2.5 w-16" />
            <div className="sk mt-2 h-3 w-[80%]" />
            <div className="sk mt-2.5 h-3.5 w-20" />
          </div>
        ))}
      </div>
    </>
  );
}
