/**
 * Shimmering placeholder cards shown while a grid's first API response is on its way, so the layout
 * keeps its shape instead of jumping when the real cards arrive. Purely decorative for screen readers,
 * apart from one "Loading…" status message.
 */
const Line = ({ w = '100%', h }) => <span className="sk-line" style={{ width: w, height: h }} />;

const SHAPES = {
  event: () => (
    <>
      <span className="sk-block r-1610" />
      <div className="card-body">
        <Line w="34%" h={22} />
        <Line w="80%" h={22} />
        <Line w="55%" />
        <Line w="65%" />
        <Line />
      </div>
    </>
  ),
  member: () => (
    <div className="card-body">
      <div className="person">
        <span className="sk-circle" />
        <div className="sk-col"><Line w="70%" h={18} /><Line w="45%" /></div>
      </div>
      <Line w="60%" /><Line w="50%" /><Line w="55%" />
    </div>
  ),
  biz: () => (
    <div className="card-body">
      <Line w="38%" h={22} />
      <Line w="75%" h={22} />
      <Line /><Line w="90%" />
      <Line w="60%" /><Line w="45%" />
    </div>
  ),
  person: () => (
    <div className="card-body card-body-center">
      <span className="sk-circle sk-circle-lg" />
      <Line w="60%" h={18} />
      <Line w="40%" h={22} />
      <Line w="70%" />
    </div>
  ),
  news: () => (
    <div className="sk-news">
      <span className="sk-block r-11" />
      <div className="sk-col"><Line w="30%" /><Line w="80%" h={18} /><Line /></div>
    </div>
  ),
  photo: () => <span className="sk-block r-11" />,
};

export default function Skeleton({ count = 3, shape = 'event' }) {
  const Shape = SHAPES[shape];
  return (
    <>
      <span className="sr-only" role="status">Loading…</span>
      {Array.from({ length: count }, (_, i) => (
        <div key={i} className={`card sk sk-${shape}`} aria-hidden="true" style={{ '--i': i }}><Shape /></div>
      ))}
    </>
  );
}
