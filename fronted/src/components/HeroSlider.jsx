import { useCallback, useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import Icon from './Icon.jsx';
import { useApi } from '../lib/api.js';
import { photoUrl } from '../lib/format.js';

const isUrl = (value) => /^(https?:)?\/\//.test(value) || value.startsWith('/');
const heroSrcSet = (id) => [800, 1200, 1600, 2000].map((w) => `${photoUrl(id, w)} ${w}w`).join(', ');

/** Unsplash ids get a responsive set; photos uploaded in the admin panel are used as they are. */
export const heroImage = (photo) => (isUrl(photo) ? { src: photo } : { src: photoUrl(photo, 1600), srcSet: heroSrcSet(photo), sizes: '100vw' });

/** Internal paths use the router; full web addresses open as normal links. */
export function HeroLink({ to, className, children }) {
  return /^https?:\/\//.test(to)
    ? <a className={className} href={to} target="_blank" rel="noopener noreferrer">{children}</a>
    : <Link className={className} to={to}>{children}</Link>;
}

export default function HeroSlider() {
  const { data } = useApi('/hero-slides');
  const slides = data?.data || [];
  const count = slides.length;

  const [index, setIndex] = useState(0);
  const timer = useRef(null);
  const paused = useRef(false);
  const reduceMotion = useRef(window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  const play = useCallback(() => {
    clearInterval(timer.current);
    if (count > 1 && !reduceMotion.current && !paused.current) timer.current = setInterval(() => setIndex((i) => (i + 1) % count), 6500);
  }, [count]);

  useEffect(() => { play(); return () => clearInterval(timer.current); }, [play]);

  if (count === 0) return null;

  const current = Math.min(index, count - 1);
  const go = (n) => { setIndex((n + count) % count); play(); };
  const pause = () => { paused.current = true; clearInterval(timer.current); };
  const resume = () => { paused.current = false; play(); };

  return (
    <section className="hero" aria-roledescription="carousel" aria-label="Welcome" onMouseEnter={pause} onFocus={pause} onMouseLeave={resume} onBlur={resume}>
      <span className="toran" aria-hidden="true" />
      <div className="container">
        {slides.map(({ id, greeting, title, text, primary, secondary, photo, alt }, i) => {
          const Title = i === 0 ? 'h1' : 'h2';
          return (
            <div key={id} className={`hero-slide split${i === current ? ' active' : ''}`} aria-roledescription="slide" aria-label={`${i + 1} of ${count}`}>
              <div>
                {greeting && <div className="hero-greet" lang="hi">{greeting}</div>}
                <Title className="hero-title">{title}</Title>
                <p>{text}</p>
                {(primary || secondary) && (
                  <div className="row">
                    {primary && <HeroLink className="btn btn-gold btn-lg" to={primary.url}>{primary.label} <Icon name="arrow-right" /></HeroLink>}
                    {secondary && <HeroLink className="btn btn-light btn-lg" to={secondary.url}>{secondary.label}</HeroLink>}
                  </div>
                )}
              </div>
              <div className="hero-bg">
                <img {...heroImage(photo)} alt={alt} fetchPriority={i === 0 ? 'high' : 'low'} decoding="async" />
              </div>
            </div>
          );
        })}

        {count > 1 && (
          <div className="hero-ctrl">
            <button className="icon-btn" type="button" onClick={() => go(current - 1)} aria-label="Previous slide"><Icon name="chevron-left" /></button>
            {slides.map((s, i) => (
              <button key={s.id} className={`dot${i === current ? ' active' : ''}`} type="button" aria-label={`Go to slide ${i + 1}`} aria-current={i === current ? 'true' : undefined} onClick={() => go(i)} />
            ))}
            <button className="icon-btn" type="button" onClick={() => go(current + 1)} aria-label="Next slide"><Icon name="chevron-right" /></button>
          </div>
        )}
      </div>
    </section>
  );
}
