import { useState } from 'react';
import Icon from './Icon.jsx';
import { MONTHS, parseDate, today } from '../lib/format.js';

/** Month grid (Monday first) marking the days that have an event. Starts on `start`'s month. */
export default function Calendar({ events, start, onOpen }) {
  const [cur, setCur] = useState(() => { const d = start ? parseDate(start) : today(); d.setDate(1); return d; });
  const y = cur.getFullYear();
  const mo = cur.getMonth();
  const lead = (new Date(y, mo, 1).getDay() + 6) % 7;
  const days = new Date(y, mo + 1, 0).getDate();
  const t = today();

  const byDay = {};
  events.forEach((e) => { const d = parseDate(e.date); if (d.getFullYear() === y && d.getMonth() === mo) byDay[d.getDate()] = e; });

  const shift = (n) => setCur((c) => new Date(c.getFullYear(), c.getMonth() + n, 1));

  return (
    <>
      <div className="cal-head">
        <button className="icon-btn" type="button" onClick={() => shift(-1)} aria-label="Previous month"><Icon name="chevron-left" /></button>
        <h3>{MONTHS[mo]} {y}</h3>
        <button className="icon-btn" type="button" onClick={() => shift(1)} aria-label="Next month"><Icon name="chevron-right" /></button>
      </div>
      <div className="cal">
        {['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].map((d) => <div className="h" key={d}>{d}</div>)}
        {Array.from({ length: lead }, (_, i) => <span key={`b${i}`} />)}
        {Array.from({ length: days }, (_, i) => {
          const n = i + 1;
          const e = byDay[n];
          const isToday = t.getFullYear() === y && t.getMonth() === mo && t.getDate() === n;
          return e ? (
            <button key={n} className={`d ev${isToday ? ' today' : ''}`} type="button" onClick={() => onOpen(e)} title={e.title} aria-label={`${n} ${MONTHS[mo]}: ${e.title}`}>{n}</button>
          ) : (
            <span key={n} className={`d${isToday ? ' today' : ''}`}>{n}</span>
          );
        })}
      </div>
      <div className="legend"><span><i className="sw-event" />Event</span><span><i className="sw-today" />Today</span></div>
    </>
  );
}
