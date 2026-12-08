import { useCallback, useEffect, useRef, useState } from 'react';
import Icon from './Icon.jsx';
import { CommitteeCard } from './cards.jsx';

const AUTOPLAY_MS = 4000;

/** Cards per view: 1 on phones, 2 on small tablets, 3 on tablets, 4 on desktop. */
function perViewFor(width) {
  if (width >= 1100) return 4;
  if (width >= 820) return 3;
  if (width >= 560) return 2;
  return 1;
}

export default function CommitteeCarousel({ members }) {
  const [perView, setPerView] = useState(() => perViewFor(window.innerWidth));
  const [index, setIndex] = useState(0);
  const [hovered, setHovered] = useState(false);
  const [focused, setFocused] = useState(false);
  const [userPaused, setUserPaused] = useState(false);
  const [reducedMotion, setReducedMotion] = useState(false);
  const touch = useRef(null);

  const maxIndex = Math.max(0, members.length - perView);
  const paused = hovered || focused || userPaused;
  const playing = !paused && !reducedMotion && maxIndex > 0;

  useEffect(() => {
    const onResize = () => setPerView(perViewFor(window.innerWidth));
    window.addEventListener('resize', onResize);
    return () => window.removeEventListener('resize', onResize);
  }, []);

  useEffect(() => {
    const query = window.matchMedia('(prefers-reduced-motion: reduce)');
    const update = () => setReducedMotion(query.matches);
    update();
    query.addEventListener('change', update);
    return () => query.removeEventListener('change', update);
  }, []);

  // Keep the position valid when the layout changes or the list shrinks.
  useEffect(() => { setIndex((i) => Math.min(i, maxIndex)); }, [maxIndex]);

  const go = useCallback((to) => setIndex(to > maxIndex ? 0 : to < 0 ? maxIndex : to), [maxIndex]);

  // Autoplay: stops while hovered or focused, and rewinds to the start after the last card.
  useEffect(() => {
    if (!playing) return undefined;
    const timer = setInterval(() => setIndex((i) => (i >= maxIndex ? 0 : i + 1)), AUTOPLAY_MS);
    return () => clearInterval(timer);
  }, [playing, maxIndex]);

  const onTouchStart = (e) => { touch.current = { x: e.touches[0].clientX, y: e.touches[0].clientY }; setHovered(true); };
  const onTouchEnd = (e) => {
    const start = touch.current;
    touch.current = null;
    setHovered(false);
    if (!start) return;
    const dx = e.changedTouches[0].clientX - start.x;
    const dy = e.changedTouches[0].clientY - start.y;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) go(index + (dx < 0 ? 1 : -1));
  };
  const onKeyDown = (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); go(index + 1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(index - 1); }
  };

  const pages = maxIndex + 1;

  return (
    <div className="cc" role="region" aria-roledescription="carousel" aria-label="Committee members"
      onMouseEnter={() => setHovered(true)} onMouseLeave={() => setHovered(false)}
      onFocus={() => setFocused(true)}
      onBlur={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) setFocused(false); }}
      onKeyDown={onKeyDown}>
      <div className="cc-stage">
        {maxIndex > 0 && (
          <button type="button" className="cc-arrow cc-prev" aria-label="Previous members" onClick={() => go(index - 1)}>
            <Icon name="chevron-left" />
          </button>
        )}
        <div className="cc-viewport" onTouchStart={onTouchStart} onTouchEnd={onTouchEnd} onTouchCancel={onTouchEnd}>
          <div className="cc-track" aria-live={playing ? 'off' : 'polite'}
            style={{ transform: `translateX(-${index * (100 / perView)}%)` }}>
            {members.map((m, i) => (
              <div key={m.id} className="cc-slide" style={{ flexBasis: `${100 / perView}%` }}
                role="group" aria-roledescription="slide" aria-label={`${i + 1} of ${members.length}`}
                aria-hidden={i < index || i >= index + perView ? 'true' : undefined}
                inert={i < index || i >= index + perView}>
                <CommitteeCard person={m} reveal={false} />
              </div>
            ))}
          </div>
        </div>
        {maxIndex > 0 && (
          <button type="button" className="cc-arrow cc-next" aria-label="Next members" onClick={() => go(index + 1)}>
            <Icon name="chevron-right" />
          </button>
        )}
      </div>

      {maxIndex > 0 && (
        <div className="cc-controls">
          <div className="cc-dots">
            {Array.from({ length: pages }, (_, i) => (
              <button key={i} type="button" className={`cc-dot${i === index ? ' active' : ''}`}
                aria-label={`Go to position ${i + 1}`} aria-current={i === index ? 'true' : undefined} onClick={() => setIndex(i)} />
            ))}
          </div>
          {!reducedMotion && (
            <button type="button" className="cc-toggle" onClick={() => setUserPaused((p) => !p)}
              aria-label={userPaused ? 'Start automatic slideshow' : 'Pause automatic slideshow'}>
              {userPaused ? 'Play' : 'Pause'}
            </button>
          )}
        </div>
      )}
    </div>
  );
}
