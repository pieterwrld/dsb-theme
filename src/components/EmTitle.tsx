/**
 * A section title from the store settings, with the house emphasis: the last
 * word in italic. Emphasis is italic, never colour (see DESIGN.md).
 */
export function EmTitle({ text }: { text: string }) {
  const t = text.trim();
  const i = t.lastIndexOf(" ");
  if (i === -1) return <span className="tone-em">{t}</span>;
  return (
    <>
      {t.slice(0, i)} <span className="tone-em">{t.slice(i + 1)}</span>
    </>
  );
}
