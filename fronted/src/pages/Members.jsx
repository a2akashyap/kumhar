import { useEffect, useState } from 'react';
import Icon from '../components/Icon.jsx';
import Skeleton from '../components/Skeleton.jsx';
import { Chips, LoadError, PageHead } from '../components/common.jsx';
import { MemberCard, MemberDetail, MemberFoot } from '../components/cards.jsx';
import { useUi } from '../context/UiContext.jsx';
import { useApi } from '../lib/api.js';
import usePageMeta from '../lib/usePageMeta.js';

const useDebounced = (value, ms) => {
  const [v, setV] = useState(value);
  useEffect(() => { const t = setTimeout(() => setV(value), ms); return () => clearTimeout(t); }, [value, ms]);
  return v;
};

export default function Members() {
  usePageMeta('members');
  const { openModal } = useUi();
  const [q, setQ] = useState('');
  const [area, setArea] = useState('');
  const [group, setGroup] = useState('All');
  const search = useDebounced(q, 250);

  const areas = useApi('/areas');
  const query = new URLSearchParams({ q: search, area, group }).toString();
  const members = useApi(`/members?${query}`);

  const list = members.data?.data || [];
  const meta = members.data?.meta;

  const clear = () => { setQ(''); setArea(''); setGroup('All'); };
  const open = (m) => openModal(m.name, <MemberDetail member={m} />, <MemberFoot />);

  return (
    <>
      <PageHead slug="members" />

      <section className="section section-tight">
        <div className="container">
          <form className="toolbar" role="search" onSubmit={(e) => e.preventDefault()}>
            <div className="field grow">
              <label className="sr-only" htmlFor="member-search">Search members</label>
              <div className="control">
                <Icon name="search" />
                <input className="input" id="member-search" type="search" placeholder="Search by name or profession…" value={q} onChange={(e) => setQ(e.target.value)} />
              </div>
            </div>
            <div className="field fix">
              <label className="sr-only" htmlFor="member-area">Area</label>
              <select className="input" id="member-area" value={area} onChange={(e) => setArea(e.target.value)}>
                <option value="">All areas</option>
                {areas.data?.data.map((a) => <option key={a}>{a}</option>)}
              </select>
            </div>
          </form>
          {meta && <Chips id="member-chips" label="Filter by profession" values={Object.keys(meta.groups)} counts={meta.groups} total={meta.total} active={group} onChange={setGroup} />}
          <p className="count-line" id="member-count" aria-live="polite">
            {members.data && `${list.length} ${list.length === 1 ? 'family' : 'families'}`}
          </p>
          <div className="grid grid-3" id="member-grid">
            {members.error && <LoadError error={members.error} onRetry={members.reload} />}
            {!members.data && !members.error && <Skeleton count={6} shape="member" />}
            {members.data && !members.error && (list.length
              ? list.map((m) => <MemberCard key={m.id} member={m} onOpen={open} />)
              : <div className="empty">No families match your search. <button className="btn btn-ghost btn-sm" type="button" onClick={clear}>Clear filters</button></div>)}
          </div>
        </div>
      </section>
    </>
  );
}
