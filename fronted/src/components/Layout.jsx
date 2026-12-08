import { useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom';
import Icon from './Icon.jsx';
import Footer from './Footer.jsx';
import ChatWidget from './ChatWidget.jsx';
import ScrollProgress from './ScrollProgress.jsx';
import { telHref, useSettings } from '../context/SiteContext.jsx';

const NAV = [
  ['/', 'Home'], ['/about', 'About Us'], ['/members', 'Members'], ['/events', 'Events & Festivals'],
  ['/business', 'Business'], ['/membership', 'Membership'], ['/contact', 'Contact'],
];

const AUTO_REVEAL = '.sec-head, .split > .ph, .split > .arch, .site-footer .footer-grid > *, .band .container > *';

export default function Layout() {
  const { pathname } = useLocation();
  const settings = useSettings();
  const [navOpen, setNavOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [showTop, setShowTop] = useState(false);

  // New page: back to the top, close the mobile menu.
  useEffect(() => { window.scrollTo({ top: 0, behavior: 'instant' }); setNavOpen(false); }, [pathname]);

  useEffect(() => {
    const onScroll = () => { setScrolled(window.scrollY > 10); setShowTop(window.scrollY > 600); };
    const onResize = () => { if (window.innerWidth > 1100) setNavOpen(false); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onResize);
    return () => { window.removeEventListener('scroll', onScroll); window.removeEventListener('resize', onResize); };
  }, []);

  // Escape closes the mobile menu.
  useEffect(() => {
    if (!navOpen) return undefined;
    const onKey = (e) => { if (e.key === 'Escape') setNavOpen(false); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [navOpen]);

  // Scroll reveal: fade in every .reveal element as it enters the viewport, including ones rendered later.
  useEffect(() => {
    const observer = 'IntersectionObserver' in window
      ? new IntersectionObserver((entries) => entries.forEach((en) => {
        if (en.isIntersecting) { en.target.classList.add('in'); observer.unobserve(en.target); }
      }), { threshold: 0.12 })
      : null;
    const scan = () => {
      // Headings, hero images and footer/band blocks reveal too, without each page marking them up.
      document.querySelectorAll(AUTO_REVEAL).forEach((el) => {
        if (el.dataset.motion) return;
        el.dataset.motion = '1';
        el.classList.add('reveal');
        if (el.matches('.split > .ph, .split > .arch, .arch')) el.classList.add('reveal-zoom');
      });
      document.querySelectorAll('.reveal:not(.in)').forEach((el) => {
        // Stagger siblings (first six) unless the page already set its own delay.
        if (!el.style.getPropertyValue('--i') && el.parentElement) {
          const siblings = [...el.parentElement.children].filter((c) => c.classList.contains('reveal'));
          el.style.setProperty('--i', String(Math.min(siblings.indexOf(el), 5)));
        }
        if (observer) observer.observe(el); else el.classList.add('in');
      });
    };
    scan();
    const mutations = new MutationObserver(scan);
    mutations.observe(document.getElementById('root'), { childList: true, subtree: true });
    return () => { observer?.disconnect(); mutations.disconnect(); };
  }, []);

  return (
    <>
      <a className="skip-link" href="#main">Skip to main content</a>
      <ScrollProgress />

      <div className="topbar">
        <div className="container">
          <span><Icon name="map-pin" />{settings.address_short}</span>
          <span>
            <Icon name="phone" /><a href={telHref(settings.phone)}>{settings.phone}</a>
            <span className="deva" lang="hi">॥ जय समाज ॥</span>
          </span>
        </div>
      </div>

      <header className={`site-header${scrolled ? ' scrolled' : ''}`}>
        <div className="container header-inner">
          <Link className="brand" to="/" aria-label="Bardiya Samaj Indore — Home">
            <span className="brand-name">Bardiya Samaj</span>
            <span className="brand-city">INDORE</span>
          </Link>
          <nav className={`nav${navOpen ? ' open' : ''}`} id="site-nav" aria-label="Main navigation">
            <ul>
              {NAV.map(([to, label]) => (
                <li key={to}><NavLink to={to} end={to === '/'}>{label}</NavLink></li>
              ))}
            </ul>
            <Link className="btn btn-primary btn-sm" to="/membership">Join Samaj</Link>
          </nav>
          <button className="nav-toggle" type="button" aria-controls="site-nav" aria-expanded={navOpen}
            aria-label={navOpen ? 'Close menu' : 'Open menu'} onClick={() => setNavOpen((o) => !o)}>
            <Icon name={navOpen ? 'x' : 'menu'} />
          </button>
        </div>
      </header>
      <div className={`nav-backdrop${navOpen ? ' show' : ''}`} aria-hidden="true" onClick={() => setNavOpen(false)} />

      <main id="main" key={pathname}><Outlet /></main>

      <Footer />

      <ChatWidget />

      <button className={`icon-btn to-top${showTop ? ' show' : ''}`} type="button" aria-label="Back to top"
        onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}>
        <Icon name="arrow-up" />
      </button>
    </>
  );
}
