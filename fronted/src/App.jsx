import { Link, Route, Routes } from 'react-router-dom';
import Layout from './components/Layout.jsx';
import { PageHead } from './components/common.jsx';
import About from './pages/About.jsx';
import Business from './pages/Business.jsx';
import Contact from './pages/Contact.jsx';
import Events from './pages/Events.jsx';
import Home from './pages/Home.jsx';
import NewHome from './pages/NewHome.jsx';
import Members from './pages/Members.jsx';
import Membership from './pages/Membership.jsx';
import usePageMeta from './lib/usePageMeta.js';


function NotFound() {
  usePageMeta('Page not found — Bardiya Samaj Indore', 'The page you are looking for does not exist.');
  return (
    <>
      <PageHead crumb="Not found" deva="पृष्ठ नहीं मिला" title="Page not found">The page you are looking for does not exist.</PageHead>
      <section className="section section-tight">
        <div className="container"><Link className="btn btn-primary" to="/">Back to home</Link></div>
      </section>
    </>
  );
}

export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route index element={<NewHome />} />
        <Route path="old-home-page" element={<Home />} />
        <Route path="about" element={<About />} />
        <Route path="members" element={<Members />} />
        <Route path="events" element={<Events />} />
        <Route path="business" element={<Business />} />
        <Route path="membership" element={<Membership />} />
        <Route path="contact" element={<Contact />} />
        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  );
}
