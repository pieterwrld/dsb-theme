import { Fragment, type ReactNode } from "react";
import { fill, isExternalHref, resolvePageRef, type ClientConfig } from "@/lib/config";

type Source = Pick<ClientConfig, "commerce" | "contact" | "pages">;

/**
 * Text the owner writes in WordPress: `{cutoff}`-style placeholders and
 * `[label](page:returns)` / `[label](https://…)` links, nothing else. A link
 * whose target cannot be resolved renders as its plain label, so a typo in
 * the admin never ships a dead anchor.
 */
export function RichText({
  text,
  cfg,
  extra,
  linkClassName = "font-semibold underline underline-offset-2",
}: {
  text: string;
  cfg: Source;
  extra?: Record<string, string>;
  linkClassName?: string;
}): ReactNode {
  const filled = fill(text, cfg, extra);
  const parts: ReactNode[] = [];
  const re = /\[([^\]]+)\]\(([^)\s]+)\)/g;
  let last = 0;
  let m: RegExpExecArray | null;
  while ((m = re.exec(filled))) {
    if (m.index > last) parts.push(filled.slice(last, m.index));
    const href = resolvePageRef(m[2], cfg);
    parts.push(
      href ? (
        <a
          key={m.index}
          href={href}
          className={linkClassName}
          {...(isExternalHref(href) ? { target: "_blank", rel: "noopener" } : {})}
        >
          {m[1]}
        </a>
      ) : (
        <Fragment key={m.index}>{m[1]}</Fragment>
      )
    );
    last = m.index + m[0].length;
  }
  if (last < filled.length) parts.push(filled.slice(last));
  return <>{parts}</>;
}
