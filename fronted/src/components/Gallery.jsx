import Photo from './Photo.jsx';
import { useUi } from '../context/UiContext.jsx';
import { responsivePhoto } from '../lib/format.js';

/**
 * Photo grid with a lightbox. "featured" (Home page) shows the first photo large with captions;
 * the default grid is the Events page gallery.
 */
export default function Gallery({ id, photos, featured = false }) {
  const { openModal } = useUi();

  const open = (g) => openModal(g.title, (
    <Photo ratio="r-32" className="rounded" label={g.title} alt={g.title} {...responsivePhoto(g.photo, '(max-width: 760px) 100vw, 560px')} />
  ));

  return (
    <div className={`gallery${featured ? ' gallery-feature' : ''}`} id={id}>
      {photos.map((g, i) => (
        <button key={g.id} type="button" className="reveal" aria-label={`Open photo: ${g.title}`} onClick={() => open(g)}>
          <Photo as="span" ratio="r-11" label={g.title} alt={g.title}
            {...responsivePhoto(g.photo, featured && i === 0 ? '(max-width: 860px) 100vw, 600px' : '(max-width: 600px) 50vw, 300px')} />
          {featured && <span className="gallery-cap">{g.title}</span>}
        </button>
      ))}
    </div>
  );
}
