import { useEffect, useState } from 'react';
import { useLocation } from 'react-router-dom';
import Calendar from '../components/Calendar.jsx';
import Gallery from '../components/Gallery.jsx';
import Photo from '../components/Photo.jsx';
import Skeleton from '../components/Skeleton.jsx';
import { Chips, LoadError, PageHead, SectionHead } from '../components/common.jsx';
import { EventCard, useEventModal } from '../components/cards.jsx';
import { useApi } from '../lib/api.js';
import { isPast, parseDate, responsivePhoto } from '../lib/format.js';
import usePageMeta from '../lib/usePageMeta.js';

const TAB_KEY = 'bs-events-tab';

const FESTIVALS = [
  { month: 'January', badge: '', title: 'Makar Sankranti', text: 'Kite flying on the Dharamshala terrace with til-gud for all.', photo: '1641792112150-2f21f790b58a', alt: 'Colourful kites for Makar Sankranti' },
  { month: 'March', badge: 'badge-maroon', title: 'Holi Milan', text: 'Herbal colours, thandai and folk songs for families.', photo: '1496024840928-4c417adf211d', alt: 'Pouches of Holi colours' },
  { month: 'October', badge: 'badge-green', title: 'Navratri Garba', text: 'Nine nights of garba and dandiya for all ages.', photo: '1617184003107-0df15fea4903', alt: 'Garba dancers in traditional dress' },
  { month: 'November', badge: 'badge-gold', title: 'Diwali Milan', text: 'Diyas, rangoli competition and sneh bhoj.', photo: '1761097332824-a80511520bca', alt: 'Tray of decorative lit diyas' },
];

const readTab = () => { try { return localStorage.getItem(TAB_KEY) === 'past' ? 'past' : 'upcoming'; } catch { return 'upcoming'; } };

export default function Events() {
  usePageMeta('events');
  const events = useApi('/events');
  const gallery = useApi('/gallery');
  const { hash } = useLocation();
  const showEvent = useEventModal();
  const [when, setWhen] = useState(readTab);
  const [cat, setCat] = useState('All');

  const all = events.data?.data || [];
  const upcoming = all.filter((e) => !isPast(e));
  const past = all.filter(isPast);
  const categories = [...new Set(all.map((e) => e.category))];

  const list = (when === 'past' ? past : upcoming)
    .filter((e) => cat === 'All' || e.category === cat)
    .sort((a, b) => (when === 'past' ? parseDate(b.date) - parseDate(a.date) : parseDate(a.date) - parseDate(b.date)));

  const chooseTab = (value) => {
    setWhen(value);
    try { localStorage.setItem(TAB_KEY, value); } catch { /* storage blocked */ }
  };

  // Arriving from "View full gallery" on the Home page: scroll once the content above has loaded.
  useEffect(() => {
    if (hash === '#photo-gallery' && events.data && gallery.data) document.getElementById('photo-gallery')?.scrollIntoView();
  }, [hash, events.data, gallery.data]);

  return (
    <>
      <PageHead slug="events" />

      <section className="section section-tight">
        <div className="container">
          <div className="tabs" role="tablist" aria-label="Events">
            {[['upcoming', 'Upcoming', upcoming.length], ['past', 'Past events', past.length]].map(([value, label, count]) => (
              <button key={value} className={`tab${when === value ? ' active' : ''}`} type="button" role="tab" aria-selected={when === value} onClick={() => chooseTab(value)}>
                {label} <span className="count">{count}</span>
              </button>
            ))}
          </div>
          <Chips id="event-chips" label="Filter by category" values={categories} active={cat} onChange={setCat} />
          <div className="split split-top split-wide">
            <div className="grid grid-events" id="event-grid">
              {events.error && <LoadError error={events.error} onRetry={events.reload} />}
              {!events.data && !events.error && <Skeleton count={4} shape="event" />}
              {events.data && !events.error && (list.length
                ? list.map((e) => <EventCard key={e.id} event={e} onOpen={showEvent} />)
                : <div className="empty">No events in this category.</div>)}
            </div>
            <aside className="card">
              <div className="card-body" id="calendar" aria-label="Event calendar">
                {events.data && <Calendar events={all} start={upcoming[0]?.date} onOpen={showEvent} />}
              </div>
            </aside>
          </div>
        </div>
      </section>

      <section className="section section-alt">
        <div className="container">
          <SectionHead className="center mb-40" eyebrow="Festival celebrations" title="Our year of utsav">
            <p>The festivals the samaj celebrates together every year.</p>
          </SectionHead>
          <div className="grid grid-4">
            {FESTIVALS.map((f) => (
              <article key={f.title} className="card reveal">
                <Photo ratio="r-43" label={f.title} alt={f.alt} {...responsivePhoto(f.photo, '(max-width: 600px) 100vw, (max-width: 1100px) 50vw, 280px')} />
                <div className="card-body">
                  <span className={`badge ${f.badge}`.trim()}>{f.month}</span>
                  <h3 className="card-title">{f.title}</h3>
                  <p className="card-text">{f.text}</p>
                </div>
              </article>
            ))}
          </div>
        </div>
      </section>

      <section className="section" id="photo-gallery">
        <div className="container">
          <SectionHead className="mb-40" eyebrow="Photo gallery" title="Moments from our celebrations" />
          {gallery.error
            ? <LoadError error={gallery.error} onRetry={gallery.reload} />
            : gallery.data
              ? <Gallery id="gallery" photos={gallery.data.data} />
              : <div className="gallery"><Skeleton count={8} shape="photo" /></div>}
        </div>
      </section>
    </>
  );
}
