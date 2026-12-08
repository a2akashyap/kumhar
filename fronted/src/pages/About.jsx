import Icon from '../components/Icon.jsx';
import Photo from '../components/Photo.jsx';
import Skeleton from '../components/Skeleton.jsx';
import { LoadError, PageHead, SectionHead } from '../components/common.jsx';
import { CommitteeCard } from '../components/cards.jsx';
import { useApi } from '../lib/api.js';
import { photoUrl } from '../lib/format.js';
import usePageMeta from '../lib/usePageMeta.js';

const OBJECTIVES = ['Celebrate festivals together', 'Support education and health', 'Encourage member businesses', 'Maintain the Dharamshala'];
const CEREMONY = '1747691363094-57243a964953';

export default function About() {
  usePageMeta('about');
  const committee = useApi('/committee');

  return (
    <>
      <PageHead slug="about" />

      <section className="section">
        <div className="container split">
          <div className="stack">
            <SectionHead eyebrow="Our history" title="Generations of families, one shared home" />
            <p>Bardiya Samaj Indore brings together families of the community living across the city. For years the Prajapati Dharamshala near Marimata Square has been our meeting place — for weddings, festivals, condolence meetings and the annual sabha.</p>
            <p><em>Placeholder:</em> add the founding year, founders and key milestones of the samaj once confirmed by the committee.</p>
          </div>
          <Photo ratio="r-43" className="arch arch-framed reveal" label="Ceremony at the Dharamshala" alt="Traditional ceremony set up at the Dharamshala"
            src={photoUrl(CEREMONY, 800)} srcSet={[480, 800, 1200].map((w) => `${photoUrl(CEREMONY, w)} ${w}w`).join(', ')} sizes="(max-width: 860px) 100vw, 560px" />
        </div>
      </section>

      <section className="section section-alt">
        <div className="container">
          <SectionHead className="center mb-40" eyebrow="What guides us" title="Mission, vision & objectives" />
          <div className="grid">
            <article className="card card-ornament reveal">
              <div className="card-body card-pad">
                <span className="diamond"><Icon name="target" /></span>
                <h3 className="card-title">Mission</h3>
                <p className="card-text">To keep every Bardiya family in Indore connected, supported and proud of its traditions.</p>
              </div>
            </article>
            <article className="card reveal">
              <div className="card-body card-pad">
                <span className="diamond"><Icon name="eye" /></span>
                <h3 className="card-title">Vision</h3>
                <p className="card-text">A samaj where no family faces a hardship alone, and every child has the chance to succeed.</p>
              </div>
            </article>
            <article className="card reveal">
              <div className="card-body card-pad">
                <span className="diamond"><Icon name="heart-handshake" /></span>
                <h3 className="card-title">Objectives</h3>
                <ul className="ticks ticks-sm">
                  {OBJECTIVES.map((o) => <li key={o}><Icon name="check" />{o}</li>)}
                </ul>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container">
          <SectionHead className="mb-40" eyebrow="Karyakarini" title="Committee members">
            <p>Elected at the Varshik Sadharan Sabha for a two-year term. Names are placeholders.</p>
          </SectionHead>
          <div className="grid grid-4" id="committee">
            {committee.error
              ? <LoadError error={committee.error} onRetry={committee.reload} />
              : committee.data
                ? committee.data.data.map((c) => <CommitteeCard key={c.id} person={c} />)
                : <Skeleton count={4} shape="person" />}
          </div>
        </div>
      </section>
    </>
  );
}
