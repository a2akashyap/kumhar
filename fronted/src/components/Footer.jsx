import { Link } from 'react-router-dom';
import Icon from './Icon.jsx';
import { telHref, useSettings } from '../context/SiteContext.jsx';

export default function Footer() {
  const s = useSettings();
  return (
    <footer className="site-footer">
      <div className="container footer-grid">
        <div className="stack">
          <Link className="brand" to="/">
            <span className="brand-name">Bardiya Samaj</span>
            <span className="brand-city">INDORE</span>
          </Link>
          <p>{s.footer_about}</p>
          <SocialLinks />
        </div>
        <div>
          <h2>Explore</h2>
          <ul>
            <li><Link to="/">Home</Link></li>
            <li><Link to="/about">About Us</Link></li>
            <li><Link to="/members">Members</Link></li>
            <li><Link to="/events">Events &amp; Festivals</Link></li>
          </ul>
        </div>
        <div>
          <h2>Samaj</h2>
          <ul>
            <li><Link to="/business">Business</Link></li>
            <li><Link to="/membership">Membership</Link></li>
            <li><Link to="/contact">Contact</Link></li>
          </ul>
        </div>
        <div>
          <h2>Visit us</h2>
          <ul className="meta">
            <li><Icon name="map-pin" /><address>{s.address}</address></li>
            <li><Icon name="phone" /><a href={telHref(s.phone)}>{s.phone}</a></li>
            <li><Icon name="mail" /><a href={`mailto:${s.email}`}>{s.email}</a></li>
          </ul>
        </div>
      </div>
      <div className="legal">
        <div className="container">
          <span>© {new Date().getFullYear()} {s.site_name}</span>
          <span>{s.footer_note} Photos: <a href="https://unsplash.com" target="_blank" rel="noopener noreferrer">Unsplash</a>.</span>
        </div>
      </div>
    </footer>
  );
}

const SOCIAL = [
  ['facebook_url', 'Facebook', 'facebook'],
  ['instagram_url', 'Instagram', 'instagram'],
  ['youtube_url', 'YouTube', 'youtube'],
  ['whatsapp_url', 'WhatsApp group', 'message-circle'],
];

/** Social icons; a link without a URL in the settings stays a placeholder, as on the original site. */
export function SocialLinks() {
  const s = useSettings();
  return (
    <div className="row">
      {SOCIAL.map(([key, label, icon]) => (s[key]
        ? <a key={key} className="icon-btn" href={s[key]} target="_blank" rel="noopener noreferrer" aria-label={label}><Icon name={icon} /></a>
        : <a key={key} className="icon-btn" href="#" aria-label={`${label} (placeholder)`}><Icon name={icon} /></a>))}
    </div>
  );
}
