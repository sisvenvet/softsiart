export type Filter = { name: string; label: string; all: string; options: string[][] };

/** One drop-down per filter. An empty choice means "all". */
export function FilterSelects({
  filters,
  params,
  onChange,
}: {
  filters: Filter[];
  params: URLSearchParams;
  onChange: (name: string, value: string) => void;
}) {
  return filters.map(({ name, label, all, options }) => (
    <div key={name}>
      <label htmlFor={`filter-${name}`} className="mb-1 block text-sm font-medium">
        {label}
      </label>
      <select
        id={`filter-${name}`}
        className="input"
        value={params.get(name) ?? ""}
        onChange={(event) => onChange(name, event.target.value)}
      >
        <option value="">{all}</option>
        {options.map(([value, text]) => (
          <option key={value} value={value}>
            {text}
          </option>
        ))}
      </select>
    </div>
  ));
}
