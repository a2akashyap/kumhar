import { Link } from 'react-router-dom';
import Icon from './Icon.jsx';
import { usePage } from '../context/SiteContext.jsx';

/** Page banner with breadcrumb used at the top of every inner page (text from the admin panel's Pages). */
export function PageHead({ slug, crumb, deva, title, children }) {
  const page = usePage(slug);
  title = title ?? page.heading;
  crumb = crumb ?? title;
  deva = deva ?? page.heading_hi;
  children = children ?? page.intro;
  return (
    <section className="page-head">
      <span className="toran" aria-hidden="true" />
      <span className="ph-glow ph-glow-a" aria-hidden="true" />
      <span className="ph-glow ph-glow-b" aria-hidden="true" />
      <span className="ph-mandala" aria-hidden="true"><span className="chakra" /></span>
      <div className="container">
        <nav className="crumb" aria-label="Breadcrumb">
          <Link to="/">Home</Link><Icon name="chevron-right" /><span>{crumb}</span>
        </nav>
        {deva && <span className="deva" lang="hi">{deva}</span>}
        <h1>{title}</h1>
        <p>{children}</p>
      </div>
    </section>
  );
}

export function SectionHead({ eyebrow, title, className = '', children }) {
  return (
    <header className={`sec-head ${className}`.trim()}>
      <span className="eyebrow">{eyebrow}</span>
      <h2>{title}</h2>
      <span className="orn" aria-hidden="true" />
      {children}
    </header>
  );
}

/** Filter chips: "All" plus the given values, optionally with counts. */
export function Chips({ id, label, values, active, onChange, counts, total }) {
  return (
    <div className="chips" id={id} role="group" aria-label={label}>
      {['All', ...values].map((value) => (
        <button key={value} className={`chip${active === value ? ' active' : ''}`} type="button" aria-pressed={active === value} onClick={() => onChange(value)}>
          {value}{counts && <> <small>{value === 'All' ? total : counts[value]}</small></>}
        </button>
      ))}
    </div>
  );
}

/** Shown in place of a grid when its API call fails. */
export function LoadError({ error, onRetry }) {
  return (
    <div className="empty">
      {error?.message || 'Could not load this content.'}{' '}
      <button className="btn btn-ghost btn-sm" type="button" onClick={onRetry}>Try again</button>
    </div>
  );
}

/** One form row: label, optional icon wrapper, control, and the error line. */
export function Field({ id, label, required, full, control, icon, error, children }) {
  return (
    <div className={`field${full ? ' full' : ''}`}>
      {label && <label htmlFor={id}>{label}{required && <span className="req" aria-hidden="true">*</span>}</label>}
      {control ? <div className="control">{icon && <Icon name={icon} />}{children}</div> : children}
      <span className="field-error" id={`${id}-error`}>{error || ''}</span>
    </div>
  );
}

/** Class + aria props for an input, given its current error. */
export const inputProps = (error) => ({ className: `input${error ? ' is-invalid' : ''}`, 'aria-invalid': error ? 'true' : undefined });

/** Focus the first field with an error (ids are `${prefix}${field}`). */
export function focusFirstError(errors, prefix) {
  const first = Object.keys(errors)[0];
  const el = first && document.getElementById(prefix + first);
  if (el) { el.focus({ preventScroll: true }); el.scrollIntoView({ block: 'center' }); }
}
