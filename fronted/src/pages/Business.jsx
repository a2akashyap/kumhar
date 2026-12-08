import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import Icon from '../components/Icon.jsx';
import Skeleton from '../components/Skeleton.jsx';
import { Chips, LoadError, PageHead } from '../components/common.jsx';
import { BizCard } from '../components/cards.jsx';
import { useApi } from '../lib/api.js';
import usePageMeta from '../lib/usePageMeta.js';

export default function Business() {
  usePageMeta('business');
  const [q, setQ] = useState('');
  const [search, setSearch] = useState('');
  const [category, setCategory] = useState('All');

  useEffect(() => { const t = setTimeout(() => setSearch(q), 250); return () => clearTimeout(t); }, [q]);

  const result = useApi(`/businesses?${new URLSearchParams({ q: search, category })}`);
  const list = result.data?.data || [];
  const meta = result.data?.meta;

  return (
    <>
      <PageHead slug="business" />

      <section className="section section-tight">
        <div className="container">
          <form className="toolbar" role="search" onSubmit={(e) => e.preventDefault()}>
            <div className="field grow">
              <label className="sr-only" htmlFor="biz-search">Search businesses</label>
              <div className="control">
                <Icon name="search" />
                <input className="input" id="biz-search" type="search" placeholder="Search businesses, owners or areas…" value={q} onChange={(e) => setQ(e.target.value)} />
              </div>
            </div>
            <Link className="btn btn-secondary" to="/contact?topic=Business%20listing"><Icon name="plus" />List your business</Link>
          </form>
          {meta && <Chips id="biz-chips" label="Filter by category" values={Object.keys(meta.categories)} counts={meta.categories} total={meta.total} active={category} onChange={setCategory} />}
          <p className="count-line" id="biz-count" aria-live="polite">
            {result.data && `${list.length} ${list.length === 1 ? 'listing' : 'listings'}`}
          </p>
          <div className="grid" id="biz-grid">
            {result.error && <LoadError error={result.error} onRetry={result.reload} />}
            {!result.data && !result.error && <Skeleton count={6} shape="biz" />}
            {result.data && !result.error && (list.length
              ? list.map((b) => <BizCard key={b.id} biz={b} />)
              : <div className="empty">No businesses found.</div>)}
          </div>
        </div>
      </section>
    </>
  );
}
