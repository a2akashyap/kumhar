import { useState } from 'react';
import { Link } from 'react-router-dom';
import Icon from './Icon.jsx';
import Photo from './Photo.jsx';
import { api } from '../lib/api.js';
import { useAuth } from '../context/AuthContext.jsx';
import { useUi } from '../context/UiContext.jsx';
import { MONTHS, initials, isPast, longDate, parseDate, responsivePhoto, tone } from '../lib/format.js';

const onEnter = (fn) => (e) => { if (e.key === 'Enter') fn(); };

export function EventCard({ event: e, onOpen }) {
  const d = parseDate(e.date);
  return (
    <article className="card card-hover reveal" tabIndex={0} onClick={() => onOpen(e)} onKeyDown={onEnter(() => onOpen(e))}>
      <Photo ratio="r-1610" label={e.title} alt={e.title} {...(e.photo ? responsivePhoto(e.photo, '(max-width: 600px) 100vw, 360px') : {})}>
        <span className="datechip"><span className="m">{MONTHS[d.getMonth()].slice(0, 3)}</span><span className="d">{d.getDate()}</span></span>
      </Photo>
      <div className="card-body">
        <div className="badges">
          <span className={`badge ${tone(e.category)}`}>{e.category}</span>
          {isPast(e) && <span className="badge badge-neutral">Past</span>}
        </div>
        <h3 className="card-title">{e.title}</h3>
        <ul className="meta">
          <li><Icon name="clock" />{e.time}</li>
          <li><Icon name="map-pin" />{e.venue}</li>
        </ul>
        <p className="card-text clamp-2">{e.description}</p>
        <span className="link-more">Details <Icon name="arrow-right" /></span>
      </div>
    </article>
  );
}

export function MemberCard({ member: m, onOpen }) {
  return (
    <article className="card card-hover card-member reveal" tabIndex={0} onClick={() => onOpen(m)} onKeyDown={onEnter(() => onOpen(m))}>
      <div className="card-body">
        <div className="person">
          <div className="avatar" aria-hidden="true">{initials(m.name)}</div>
          <div><h3>{m.name}</h3><div className="role">{m.profession}</div></div>
        </div>
        <ul className="meta">
          <li><Icon name="map-pin" />{m.area}, Indore</li>
          <li><Icon name="users" />{m.familySize} family members</li>
          <li><Icon name="calendar" />Member since {m.since}</li>
        </ul>
        <span className="link-more">View family <Icon name="arrow-right" /></span>
      </div>
    </article>
  );
}

export function MemberDetail({ member: m }) {
  return (
    <>
      <ul className="meta meta-lg">
        <li><Icon name="briefcase" />{m.profession}</li>
        <li><Icon name="map-pin" />{m.area}, Indore</li>
        <li><Icon name="calendar" />Member since {m.since}</li>
      </ul>
      <div>
        <span className="eyebrow">Family</span>
        <ul className="list list-compact mt-6">
          {m.family.map((f) => <li key={f}><Icon name="user-round" />{f}</li>)}
        </ul>
      </div>
    </>
  );
}

export function MemberFoot() {
  const { closeModal } = useUi();
  return (
    <>
      <button className="btn btn-ghost" type="button" onClick={closeModal}>Close</button>
      <Link className="btn btn-primary" to="/contact" onClick={closeModal}><Icon name="phone" />Contact via samaj office</Link>
    </>
  );
}

export function CommitteeCard({ person: c, reveal = true }) {
  return (
    <article className={`card${reveal ? ' reveal' : ''}`}>
      <div className="card-body card-body-center">
        <div className="avatar avatar-lg" aria-hidden={c.photo ? undefined : 'true'}>
          {c.photo ? <img {...responsivePhoto(c.photo, '88px')} alt={c.name} loading="lazy" /> : initials(c.name)}
        </div>
        <div className="person"><h3>{c.name}</h3></div>
        <span className="badge badge-gold">{c.role}</span>
        {c.profession && <p className="person-meta">{c.profession}</p>}
        {c.bio && <p className="person-meta">{c.bio}</p>}
        {c.address && <p className="person-meta">{c.address}</p>}
        {(c.mobile || c.email) && (
          <div className="person-links">
            {c.mobile && <a href={`tel:+91${c.mobile}`}>+91 {c.mobile.slice(0, 5)} {c.mobile.slice(5)}</a>}
            {c.email && <a href={`mailto:${c.email}`}>{c.email}</a>}
          </div>
        )}
      </div>
    </article>
  );
}

export function BizCard({ biz: b }) {
  return (
    <article className="card reveal">
      <div className="card-body">
        <div className="badges">
          <span className="badge badge-green">{b.category}</span>
          {b.verified && <span className="badge badge-gold badge-dot">Samaj member</span>}
        </div>
        <div><h3 className="card-title">{b.name}</h3><div className="hint">Prop. {b.owner}</div></div>
        <p className="card-text clamp-3">{b.description}</p>
        <ul className="meta meta-bottom">
          <li><Icon name="map-pin" />{b.address}</li>
          <li><Icon name="phone" />{b.phone}</li>
          <li><Icon name="clock" />{b.hours}</li>
        </ul>
      </div>
      <div className="card-foot">
        <a className="btn btn-outline btn-sm" href={`tel:${b.phone.replace(/\s/g, '')}`}><Icon name="phone" />Call</a>
        <a className="btn btn-ghost btn-sm" target="_blank" rel="noopener noreferrer" href={`https://maps.google.com/?q=${encodeURIComponent(`${b.name}, ${b.address}`)}`}><Icon name="navigation" />Directions</a>
      </div>
    </article>
  );
}

/** Body of the event-detail modal. */
export function EventDetail({ event: e }) {
  return (
    <>
      <Photo ratio="r-169" className="rounded" label={e.title} alt={e.title} {...(e.photo ? responsivePhoto(e.photo, '(max-width: 600px) 100vw, 560px') : {})} />
      <span className={`badge ${tone(e.category)}`}>{e.category}</span>
      <ul className="meta meta-lg">
        <li><Icon name="calendar" />{longDate(e.date)}</li>
        <li><Icon name="clock" />{e.time}</li>
        <li><Icon name="map-pin" />{e.venue}</li>
      </ul>
      <p>{e.description}</p>
    </>
  );
}

/** Footer of the event-detail modal: registers the signed-in member for the event. */
export function EventFoot({ event: e }) {
  const { user } = useAuth();
  const { toast, closeModal } = useUi();
  const [busy, setBusy] = useState(false);

  if (isPast(e)) return null;

  async function register() {
    if (!user) {
      toast('Please log in first', 'Log in or register on the Membership page to sign up for events.', 'error');
      return;
    }
    setBusy(true);
    try {
      const res = await api(`/events/${e.id}/register`, { method: 'POST' });
      closeModal();
      toast(res.alreadyRegistered ? `Already registered for ${e.title}` : `Registered for ${e.title}`, 'We look forward to seeing you.', 'success');
    } catch (err) {
      toast('Could not register', err.message, 'error');
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <button className="btn btn-ghost" type="button" onClick={closeModal}>Close</button>
      <button className="btn btn-primary" type="button" onClick={register} disabled={busy}><Icon name="calendar-plus" />Register to attend</button>
    </>
  );
}

/** Returns a function that opens the event-detail modal. */
export function useEventModal() {
  const { openModal } = useUi();
  return (e) => openModal(e.title, <EventDetail event={e} />, isPast(e) ? null : <EventFoot event={e} />);
}
