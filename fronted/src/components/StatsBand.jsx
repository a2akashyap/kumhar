import { useEffect, useRef, useState } from 'react';
import Icon from './Icon.jsx';
import { useApi } from '../lib/api.js';

const DURATION = 1400;
const easeOut = (t) => 1 - (1 - t) ** 3;

/** Number that counts up from zero the first time it scrolls into view (instantly with reduced motion). */
function CountUp({ value }) {
  const el = useRef(null);
  const [shown, setShown] = useState(0);

  useEffect(() => {
    const node = el.current;
    if (!node) return undefined;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
      setShown(value);
      return undefined;
    }
    let frame = 0;
    const run = () => {
      const start = performance.now();
      const tick = (now) => {
        const t = Math.min(1, (now - start) / DURATION);
        setShown(Math.round(easeOut(t) * value));
        if (t < 1) frame = requestAnimationFrame(tick);
      };
      frame = requestAnimationFrame(tick);
    };
    const io = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting) { io.disconnect(); run(); }
    }, { threshold: 0.4 });
    io.observe(node);
    return () => { io.disconnect(); cancelAnimationFrame(frame); };
  }, [value]);

  return <span ref={el} aria-hidden="true">{shown.toLocaleString('en-IN')}</span>;
}

/**
 * "Samaj at a glance": live totals from the API. Events and committee come from the Home page's own
 * requests; a figure that fails to load is left out, and the band hides if none are available.
 */
export default function StatsBand({ events, committee }) {
  const members = useApi('/members');
  const businesses = useApi('/businesses');

  const stats = [
    ['users', 'Registered families', members.data?.meta?.total, members.error],
    ['briefcase', 'Member businesses', businesses.data?.meta?.total, businesses.error],
    ['calendar-days', 'Events & festivals', events.data?.data?.length, events.error],
    ['heart-handshake', 'Committee sevaks', committee.data?.data?.length, committee.error],
  ].filter(([, , , error]) => !error);

  if (stats.length === 0) return null;

  return (
    <section className="stats-band" aria-label="Samaj at a glance">
      <div className="container stats-grid">
        {stats.map(([icon, label, value], i) => (
          <div key={label} className="stat reveal" style={{ '--i': i }}>
            <span className="stat-icon"><Icon name={icon} /></span>
            {value == null
              ? <span className="stat-num"><span className="sk-line sk-on-dark" /></span>
              : <span className="stat-num"><CountUp value={value} /><span className="sr-only">{value}</span></span>}
            <span className="stat-label">{label}</span>
          </div>
        ))}
      </div>
    </section>
  );
}
