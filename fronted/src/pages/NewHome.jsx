import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import CommitteeCarousel from '../components/CommitteeCarousel.jsx';
import Gallery from '../components/Gallery.jsx';
import { HeroLink, heroImage } from '../components/HeroSlider.jsx';
import Icon from '../components/Icon.jsx';
import Photo from '../components/Photo.jsx';
import Skeleton from '../components/Skeleton.jsx';
import StatsBand from '../components/StatsBand.jsx';
import { LoadError, SectionHead } from '../components/common.jsx';
import { EventCard, useEventModal } from '../components/cards.jsx';
import { useApi } from '../lib/api.js';
import { isPast, monthYear, parseDate, photoUrl, responsivePhoto, shortDate } from '../lib/format.js';
import usePageMeta from '../lib/usePageMeta.js';
import { ABOUT_PHOTO, ABOUT_POINTS, HIGHLIGHTS } from './Home.jsx';
import '../styles/new-home.css';

const SLIDE_MS = 6500;

/**
 * Full-width hero: slides cross-fade with a slow zoom. Each progress segment fills over the slide time and
 * its animation end moves to the next slide, so hovering (which pauses the animation) also pauses the slideshow.
 */
function Hero() {
  const { data, error } = useApi('/hero-slides');
  const slides = data?.data || [];
  const count = slides.length;
  const [index, setIndex] = useState(0);
  const [paused, setPaused] = useState(false);
  const reduceMotion = useRef(window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  // While the slides load, hold the hero's space so the page doesn't jump down when they arrive.
  if (!data && !error) {
    return (
      <section className="nh-hero nh-hero-loading" aria-busy="true" aria-label="Welcome">
        <div className="container nh-slide-inner nh-slide">
          <div className="nh-hero-card nh-hero-sk" aria-hidden="true">
            <span className="sk-line sk-on-dark" style={{ width: '30%' }} />
            <span className="sk-line sk-on-dark" style={{ width: '85%', height: 40 }} />
            <span className="sk-line sk-on-dark" style={{ width: '60%', height: 40 }} />
            <span className="sk-line sk-on-dark" style={{ width: '75%' }} />
          </div>
        </div>
        <svg className="nh-wave" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true">
          <path d="M0 60V30C240 0 480 0 720 24s480 30 720 6v30z" />
        </svg>
      </section>
    );
  }
  if (count === 0) return null;

  const current = Math.min(index, count - 1);
  const go = (n) => setIndex((n + count) % count);
  const autoplay = count > 1 && !reduceMotion.current;

  return (
    <section className={`nh-hero${paused ? ' is-paused' : ''}`} aria-roledescription="carousel" aria-label="Welcome"
      onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)}
      onFocus={() => setPaused(true)} onBlur={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) setPaused(false); }}>
      {slides.map(({ id, greeting, title, text, primary, secondary, photo, alt }, i) => {
        const Title = i === 0 ? 'h1' : 'h2';
        const active = i === current;
        return (
          <div key={id} className={`nh-slide${active ? ' active' : ''}`} aria-roledescription="slide" aria-label={`${i + 1} of ${count}`} aria-hidden={active ? undefined : 'true'}>
            <img className="nh-slide-img" {...heroImage(photo)} alt={alt} fetchPriority={i === 0 ? 'high' : 'low'} decoding="async" />
            <div className="container nh-slide-inner">
              <div className="nh-hero-card">
                {greeting && <span className="nh-greet" lang="hi">{greeting}</span>}
                <Title className="nh-title">{title}</Title>
                <p>{text}</p>
                {(primary || secondary) && (
                  <div className="row">
                    {primary && <HeroLink className="btn btn-gold btn-lg" to={primary.url}>{primary.label} <Icon name="arrow-right" /></HeroLink>}
                    {secondary && <HeroLink className="btn btn-light btn-lg" to={secondary.url}>{secondary.label}</HeroLink>}
                  </div>
                )}
              </div>
            </div>
          </div>
        );
      })}

      {count > 1 && (
        <div className="container nh-ctrl">
          <div className="nh-segs">
            {slides.map((s, i) => (
              <button key={s.id} type="button" className={`nh-seg${i < current ? ' done' : ''}${i === current ? ' on' : ''}`}
                aria-label={`Go to slide ${i + 1}`} aria-current={i === current ? 'true' : undefined} onClick={() => go(i)}>
                {i === current && (
                  <span className="nh-fill" style={{ animationDuration: `${SLIDE_MS}ms` }}
                    onAnimationEnd={autoplay ? () => go(current + 1) : undefined} />
                )}
              </button>
            ))}
          </div>
          <div className="nh-arrows">
            <button className="nh-round" type="button" onClick={() => go(current - 1)} aria-label="Previous slide"><Icon name="chevron-left" /></button>
            <button className="nh-round" type="button" onClick={() => go(current + 1)} aria-label="Next slide"><Icon name="chevron-right" /></button>
          </div>
        </div>
      )}
      {/* Drifting gold sparks, like embers rising from a diya (decorative; hidden with reduced motion) */}
      <div className="nh-sparks" aria-hidden="true">{Array.from({ length: 10 }, (_, i) => <i key={i} />)}</div>
      <svg className="nh-wave" viewBox="0 0 1440 60" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 60V30C240 0 480 0 720 24s480 30 720 6v30z" />
      </svg>
    </section>
  );
}

/** Highlight card that leans towards the pointer (mouse only) and lights up where it is hovered. */
function Highlight({ to, icon, title, text, i }) {
  const move = (e) => {
    if (e.pointerType !== 'mouse') return;
    const r = e.currentTarget.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width;
    const y = (e.clientY - r.top) / r.height;
    e.currentTarget.style.setProperty('--rx', `${(0.5 - y) * 8}deg`);
    e.currentTarget.style.setProperty('--ry', `${(x - 0.5) * 8}deg`);
    e.currentTarget.style.setProperty('--mx', `${x * 100}%`);
    e.currentTarget.style.setProperty('--my', `${y * 100}%`);
  };
  const reset = (e) => { e.currentTarget.style.setProperty('--rx', '0deg'); e.currentTarget.style.setProperty('--ry', '0deg'); };

  return (
    <Link className="nh-hl reveal" to={to} style={{ '--i': i }} onPointerMove={move} onPointerLeave={reset}>
      <span className="nh-hl-icon"><Icon name={icon} /></span>
      <h2>{title}</h2>
      <p>{text}</p>
      <span className="nh-hl-more">Open <Icon name="arrow-right" /></span>
    </Link>
  );
}

export default function NewHome() {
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
    <div className="nh">
      <Hero />

      <section className="nh-highlights" aria-label="Community highlights">
        <div className="container nh-hl-grid">
          {HIGHLIGHTS.map(([to, icon, title, text], i) => <Highlight key={to} to={to} icon={icon} title={title} text={text} i={i} />)}
        </div>
      </section>

      <section className="section nh-about" aria-labelledby="nh-about-title">
        <div className="container split">
          <div className="nh-about-photo reveal">
            <Photo ratio="r-43" className="arch" label="Ceremony at the Dharamshala" alt="Traditional ceremony set up at the Prajapati Dharamshala"
              {...responsivePhoto(ABOUT_PHOTO, '(max-width: 860px) 100vw, 500px')} />
          </div>
          <div className="stack">
            <SectionHead eyebrow="About us" title={<span id="nh-about-title">A samaj that celebrates and cares together</span>} />
            <p>Bardiya Samaj Indore brings together families of the community living across the city. For years the Prajapati Dharamshala near Marimata Square has been our meeting place — for weddings, festivals, condolence meetings and the annual sabha.</p>
            <ul className="nh-ticks">
              {ABOUT_POINTS.map((point, i) => <li key={point} className="reveal" style={{ '--i': i }}><Icon name="circle-check" />{point}</li>)}
            </ul>
            <div className="row">
              <Link className="btn btn-primary" to="/about">More about us <Icon name="arrow-right" /></Link>
              <Link className="btn btn-outline" to="/membership">Become a member</Link>
            </div>
          </div>
        </div>
      </section>

      <StatsBand events={events} committee={committee} />

      <section className="section nh-events">
        <div className="container">
          <div className="sec-row">
            <SectionHead eyebrow="Upcoming events" title="Celebrate together this season">
              <p>Festivals, sammelans and seva camps at the Prajapati Dharamshala.</p>
            </SectionHead>
            <Link className="btn btn-outline" to="/events">All events <Icon name="arrow-right" /></Link>
          </div>
          <div className="grid">
            {events.error
              ? <LoadError error={events.error} onRetry={events.reload} />
              : events.data
                ? upcoming.map((e) => <EventCard key={e.id} event={e} onOpen={showEvent} />)
                : <Skeleton count={3} shape="event" />}
          </div>
        </div>
      </section>

      {(gallery.error || gallery.data?.data.length > 0) && (
        <section className="section section-alt nh-gallery">
          <div className="container">
            <div className="sec-row">
              <SectionHead eyebrow="Photo gallery" title="Moments from our celebrations">
                <p>Festivals, seva and gatherings of the samaj family.</p>
              </SectionHead>
              <Link className="btn btn-outline" to="/events#photo-gallery">View full gallery <Icon name="arrow-right" /></Link>
            </div>
            {gallery.error
              ? <LoadError error={gallery.error} onRetry={gallery.reload} />
              : <Gallery photos={gallery.data.data.slice(0, 5)} featured />}
          </div>
        </section>
      )}

      <section className="section nh-news">
        <div className="container split split-top">
          <div>
            <SectionHead eyebrow="Announcements" title="Notices from the committee" />
            <ul className="nh-notices">
              {announcements.error && <li><LoadError error={announcements.error} onRetry={announcements.reload} /></li>}
              {announcements.data?.data.map((a, i) => (
                <li key={a.id} className="reveal" style={{ '--i': i }}>
                  <span className={`badge ${a.tone || ''}`.trim()}>{a.label}</span>
                  <h3>{a.title}</h3>
                  <small>{shortDate(a.date)}</small>
                </li>
              ))}
            </ul>
          </div>
          <div>
            <SectionHead eyebrow="Latest news" title="From the samaj" />
            <div className="nh-newslist">
              {news.error && <LoadError error={news.error} onRetry={news.reload} />}
              {!news.data && !news.error && <Skeleton count={3} shape="news" />}
              {news.data?.data.map((n, i) => (
                <article key={n.id} className="nh-newscard reveal" style={{ '--i': i }}>
                  <Photo ratio="r-11" label={n.photoLabel} alt={n.photoAlt || n.title}
                    {...(n.photo ? { src: photoUrl(n.photo, 200), srcSet: `${photoUrl(n.photo, 200)} 1x, ${photoUrl(n.photo, 400)} 2x` } : {})} />
                  <div>
                    <small>{monthYear(n.date)}</small>
                    <h3>{n.title}</h3>
                    <p>{n.summary}</p>
                  </div>
                </article>
              ))}
            </div>
          </div>
        </div>
      </section>

      {(committee.error || committee.data?.data.length > 0) && (
        <section className="section section-alt nh-committee" aria-labelledby="nh-committee-title">
          <div className="container">
            <div className="sec-row">
              <SectionHead eyebrow="Karyakarini" title={<span id="nh-committee-title">Meet our committee</span>}>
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

      <section className="nh-cta">
        <div className="container">
          <div>
            <h2>Is your family registered?</h2>
            <p>Join the samaj to appear in the directory and receive event updates.</p>
          </div>
          <Link className="btn btn-gold btn-lg" to="/membership">Register your family <Icon name="arrow-right" /></Link>
        </div>
      </section>
    </div>
  );
}
