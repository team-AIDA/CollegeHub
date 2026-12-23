type Props = { label: string; ok?: boolean; detail: string }

export function StatusRow({ label, ok, detail }: Props) {
  return <div className="status">
    <dt>{label}</dt>
    <dd data-state={ok === undefined ? 'pending' : ok ? 'ok' : 'error'}>{detail}</dd>
  </div>
}
