import { Link } from 'react-router'
import { Icon } from '@/components/ui/Icon'
import { sections, type Section } from '@/routes/sections'

export function Overview() {
  return <>
    <h1>Личный кабинет</h1>
    <nav className="tiles" aria-label="Разделы кабинета">
      {(Object.keys(sections) as Section[]).map(id => <Link key={id} className={'tile ' + id} to={id}>
        <span className="tile-icon"><Icon name={id} /></span>
        <Icon name="right" />
        <strong>{sections[id].title}</strong>
        <span>{sections[id].description}</span>
      </Link>)}
    </nav>
  </>
}

export function ModulePage({ section }: { section: Section }) {
  const { title, description } = sections[section]
  return <section className={'module ' + section}>
    <span className="tile-icon"><Icon name={section} /></span>
    <h1>{title}</h1>
    <p>{description}</p>
    <p>Раздел в разработке.</p>
    <Link to=".."><Icon name="left" /> В кабинет</Link>
  </section>
}
