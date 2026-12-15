/**
 * A product photograph.
 *
 * WordPress already generates every size of every upload — 300w, 600w, 768w,
 * 1024w and up — and the Store API hands us the whole set in `srcset`. We were
 * throwing that away and serving the original to every slot: a product card
 * 190px wide on a phone was downloading a 600 KB, 1320px JPEG. A collection of
 * eighteen Diors cost 11 MB, and the mobile nav's two dozen thumbnails cost
 * 13 MB on every page of the site.
 *
 * So this is a plain `img` with the API's own srcset and an honest `sizes`,
 * and the browser picks. No optimiser, no extra service, nothing to configure:
 * the same markup is what the WordPress theme will emit, since the theme will
 * be standing right next to the files it names.
 *
 * `sizes` is required on purpose. Left out, the browser assumes the image
 * spans the viewport and fetches the largest variant — which is the bug this
 * component exists to fix, so it should not be possible to reintroduce it by
 * forgetting an argument.
 */
export function Photo({
  src,
  srcset,
  alt,
  sizes,
  className = "",
  priority = false,
  style,
}: {
  src: string;
  srcset?: string | null;
  alt: string;
  sizes: string;
  className?: string;
  priority?: boolean;
  style?: React.CSSProperties;
}) {
  return (
    /* eslint-disable-next-line @next/next/no-img-element */
    <img
      src={src}
      srcSet={srcset || undefined}
      sizes={srcset ? sizes : undefined}
      alt={alt}
      loading={priority ? "eager" : "lazy"}
      decoding={priority ? "sync" : "async"}
      fetchPriority={priority ? "high" : "auto"}
      className={`absolute inset-0 h-full w-full ${className}`}
      style={style}
    />
  );
}
