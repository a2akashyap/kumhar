import { Link } from 'react-router-dom';
import HeroSlider from '../components/HeroSlider.jsx';
import Icon from '../components/Icon.jsx';
import CommitteeCarousel from '../components/CommitteeCarousel.jsx';
import Gallery from '../components/Gallery.jsx';
import Photo from '../components/Photo.jsx';
import { LoadError, SectionHead } from '../components/common.jsx';
import { EventCard, useEventModal } from '../components/cards.jsx';
import { useApi } from '../lib/api.js';
import { isPast, monthYear, parseDate, photoUrl, responsivePhoto, shortDate } from '../lib/format.js';
import usePageMeta from '../lib/usePageMeta.js';

export const HIGHLIGHTS = [
  ['/members', 'users', 'Member directory', 'Find families by name, area or profession and stay connected.'],
  ['/business', 'briefcase', 'Business directory', 'Support shops, clinics and services run by samaj members across Indore.'],
  ['/events', 'calendar-days', 'Events & festivals', 'Diwali Milan, Holi, Pratibha Samman, seva camps and more.'],
];

export const ABOUT_PHOTO = '1747691363094-57243a964953';
export const ABOUT_POINTS = [
  'Festivals celebrated together, from Makar Sankranti to Diwali Milan',
  'Support for education and health, including Pratibha Samman',
  'A directory that connects families and member businesses',
  'Care of the Prajapati Dharamshala, our shared home',
];

export default function Home() {
  usePageMeta('home');
  const events = useApi('/events');
  const announcements = useApi('/announcements');
  const news = useApi('/news');
  const gallery = useApi('/gallery');
  const committee = useApi('/committee');
  const showEvent = useEventModal();

  const upcoming = (events.data?.data || [])
    .filter((e) => !isPast(e))
    .sort((a, b) => parseDate(a.date) - parseDate(b.date))
    .slice(0, 3);

  return (
    <>
      <HeroSlider />

      <section className="section about-intro" aria-labelledby="home-about-title">
        <div className="container split">
          <Photo ratio="r-43" className="arch arch-framed reveal" label="Ceremony at the Dharamshala" alt="Traditional ceremony set up at the Prajapati Dharamshala"
            {...responsivePhoto(ABOUT_PHOTO, '(max-width: 860px) 100vw, 500px')} />
          <div className="stack">
            <SectionHead eyebrow="About us" title={<span id="home-about-title">A samaj that celebrates and cares together</span>} />
            <p>Bardiya Samaj Indore brings together families of the community living across the city. For years the Prajapati Dharamshala near Marimata Square has been our meeting place — for weddings, festivals, condolence meetings and the annual sabha.</p>
            <ul className="ticks">
              {ABOUT_POINTS.map((point) => <li key={point}><Icon name="circle-check" />{point}</li>)}
            </ul>
            <div className="row">
              <Link className="btn btn-primary" to="/about">More about us <Icon name="arrow-right" /></Link>
              <Link className="btn btn-outline" to="/membership">Become a member</Link>
            </div>
          </div>
        </div>
      </section>

      <section className="section section-alt" aria-label="Community highlights">
        <div className="container grid">
          {HIGHLIGHTS.map(([to, icon, title, text]) => (
            <Link key={to} className="card card-hover card-link reveal" to={to}>
              <div className="card-body">
                <span className="diamond"><Icon name={icon} /></span>
                <h2 className="card-title">{title}</h2>
                <p className="card-text">{text}</p>
                <span className="link-more">Open <Icon name="arrow-right" /></span>
              </div>
            </Link>
          ))}
        </div>
      </section>

      <section className="section">
        <div className="container">
          <div className="sec-row">
            <SectionHead eyebrow="Upcoming events" title="Celebrate together this season">
              <p>Festivals, sammelans and seva camps at the Prajapati Dharamshala.</p>
            </SectionHead>
            <Link className="btn btn-outline" to="/events">All events <Icon name="arrow-right" /></Link>
          </div>
          <div className="grid" id="home-events">
            {events.error
              ? <LoadError error={events.error} onRetry={events.reload} />
              : upcoming.map((e) => <EventCard key={e.id} event={e} onOpen={showEvent} />)}
          </div>
        </div>
      </section>

      {(gallery.error || gallery.data?.data.length > 0) && (
        <section className="section section-alt">
          <div className="container">
            <div className="sec-row">
              <SectionHead eyebrow="Photo gallery" title="Moments from our celebrations">
                <p>Festivals, seva and gatherings of the samaj family.</p>
              </SectionHead>
              <Link className="btn btn-outline" to="/events#photo-gallery">View full gallery <Icon name="arrow-right" /></Link>
            </div>
            {gallery.error
              ? <LoadError error={gallery.error} onRetry={gallery.reload} />
              : <Gallery id="home-gallery" photos={gallery.data.data.slice(0, 5)} featured />}
          </div>
        </section>
      )}

      <section className="section">
        <div className="container split split-top">
          <div>
            <SectionHead eyebrow="Announcements" title="Notices from the committee" />
            <ul className="list mt-24">
              {announcements.error && <li><LoadError error={announcements.error} onRetry={announcements.reload} /></li>}
              {announcements.data?.data.map((a) => (
                <li key={a.id} className="reveal">
                  <div>
                    <span className={`badge ${a.tone || ''}`.trim()}>{a.label}</span>
                    <h3>{a.title}</h3>
                    <small>{shortDate(a.date)}</small>
                  </div>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <SectionHead eyebrow="Latest news" title="From the samaj" />
            <div className="stack mt-24">
              {news.error && <LoadError error={news.error} onRetry={news.reload} />}
              {news.data?.data.map((n) => (
                <article key={n.id} className="card reveal">
                  <div className="card-body news">
                    <Photo ratio="r-11" label={n.photoLabel} alt={n.photoAlt || n.title}
                      {...(n.photo ? { src: photoUrl(n.photo, 200), srcSet: `${photoUrl(n.photo, 200)} 1x, ${photoUrl(n.photo, 400)} 2x` } : {})} />
                    <div>
                      <small className="hint">{monthYear(n.date)}</small>
                      <h3>{n.title}</h3>
                      <p className="card-text">{n.summary}</p>
                    </div>
                  </div>
                </article>
              ))}
            </div>
          </div>
        </div>
      </section>

      {(committee.error || committee.data?.data.length > 0) && (
        <section className="section section-alt" aria-labelledby="home-committee-title">
          <div className="container">
            <div className="sec-row">
              <SectionHead eyebrow="Karyakarini" title={<span id="home-committee-title">Meet our committee</span>}>
                <p>The people who serve the samaj and keep our community together.</p>
              </SectionHead>
              <Link className="btn btn-outline" to="/about#committee">About the committee <Icon name="arrow-right" /></Link>
            </div>
            {committee.error
              ? <LoadError error={committee.error} onRetry={committee.reload} />
              : <CommitteeCarousel members={committee.data.data} />}
          </div>
        </section>
      )}

      <section className="band">
        <div className="container">
          <div>
            <h2>Is your family registered?</h2>
            <p>Join the samaj to appear in the directory and receive event updates.</p>
          </div>
          <Link className="btn btn-gold btn-lg" to="/membership">Register your family <Icon name="arrow-right" /></Link>
        </div>
      </section>
    </>
  );
}
