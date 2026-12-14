/**
 * The product page's holding shape. Same reason as the collection's: a tap
 * has to do something within the same breath, or it reads as a dead link.
 */
export default function Loading() {
  return (
    <div className="shell py-6 lg:py-10">
      <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.84fr)] lg:gap-14">
        <div>
          <div className="sk aspect-[4/5] rounded-[4px] lg:aspect-auto lg:h-[clamp(440px,66vh,680px)]" />
          <div className="mt-2.5 flex gap-2">
            {Array.from({ length: 5 }).map((_, i) => (
              <div key={i} className="sk aspect-square w-[58px] flex-shrink-0 rounded-[3px] sm:w-[66px]" />
            ))}
          </div>
        </div>

        <div className="flex flex-col gap-5">
          <div>
            <div className="sk h-2.5 w-24" />
            <div className="sk mt-3 h-7 w-[85%]" />
            <div className="sk mt-2 h-7 w-[55%]" />
          </div>
          <div className="sk h-9 w-40" />
          <div className="sk h-28 rounded-[6px]" />
          <div>
            <div className="sk h-3 w-28" />
            <div className="mt-2.5 grid grid-cols-4 gap-1.5 sm:grid-cols-6">
              {Array.from({ length: 12 }).map((_, i) => (
                <div key={i} className="sk h-11 rounded-[4px]" />
              ))}
            </div>
          </div>
          <div className="sk h-[58px] rounded-[4px]" />
          <div className="sk h-24 rounded-[6px]" />
        </div>
      </div>
    </div>
  );
}
