import { createContext, useContext, useEffect, useState } from 'react';
import { api } from '../lib/api.js';

/*
 * Site-wide settings and per-page text, managed in the admin panel (GET /api/site).
 * The defaults below are the original website's values, used until the API answers or if it fails.
 */
const DEFAULT_SETTINGS = {
  site_name: 'Bardiya Samaj Indore',
  footer_about: 'A community of families in Indore, coming together for festivals, seva and each other.',
  footer_note: 'Demonstration website — contact details are placeholders.',
  address_short: 'Prajapati Dharamshala, Near Marimata Square, Indore',
  address: 'Prajapati Dharamshala, Near Marimata Square, Indore, Madhya Pradesh, India',
  phone: '+91 00000 00000',
  email: 'info@bardiyasamaj.example',
  office_hours: 'Office: 10 AM – 6 PM, Monday to Saturday',
  map_query: 'Marimata Square, Indore, Madhya Pradesh',
  facebook_url: '', instagram_url: '', youtube_url: '', whatsapp_url: '',
  registrations_open: true,
  contact_form_open: true,
};

const DEFAULT_PAGES = {
  home: { meta_title: 'Bardiya Samaj Indore — Community, Festivals & Seva', meta_description: 'Official community website of Bardiya Samaj Indore at Prajapati Dharamshala, Marimata Square. Events, festivals, member and business directory, membership.' },
  about: { meta_title: 'About Us — Bardiya Samaj Indore', meta_description: 'History, mission, vision, objectives and committee members of Bardiya Samaj Indore.', heading: 'About Us', heading_hi: 'हमारे बारे में', intro: 'Who we are, what we stand for, and the people who serve the community.' },
  members: { meta_title: 'Member Directory — Bardiya Samaj Indore', meta_description: 'Search the families of Bardiya Samaj Indore by name, area and profession.', heading: 'Member Directory', heading_hi: 'सदस्य सूची', intro: 'Families of the samaj across Indore. Sample data shown for demonstration.' },
  events: { meta_title: 'Events & Festivals — Bardiya Samaj Indore', meta_description: 'Upcoming and past events, festival celebrations, calendar and photo gallery of Bardiya Samaj Indore.', heading: 'Events & Festivals', heading_hi: 'कार्यक्रम एवं त्योहार', intro: 'Celebrations, sammelans and seva at the Prajapati Dharamshala.' },
  business: { meta_title: 'Business Directory — Bardiya Samaj Indore', meta_description: 'Shops, clinics and services run by members of Bardiya Samaj Indore.', heading: 'Business Directory', heading_hi: 'व्यापार निर्देशिका', intro: 'Shops, clinics and services run by samaj members. Buy local, support each other.' },
  membership: { meta_title: 'Membership — Bardiya Samaj Indore', meta_description: 'Register your family with Bardiya Samaj Indore, log in and manage your member profile.', heading: 'Membership', heading_hi: 'सदस्यता', intro: 'Register your family with the samaj, or manage your profile.' },
  contact: { meta_title: 'Contact Us — Bardiya Samaj Indore', meta_description: 'Contact Bardiya Samaj Indore at Prajapati Dharamshala, Near Marimata Square, Indore.', heading: 'Contact Us', heading_hi: 'संपर्क करें', intro: 'Questions about membership, events or Dharamshala bookings? Write to the committee.' },
};

const SiteContext = createContext({ settings: DEFAULT_SETTINGS, pages: DEFAULT_PAGES });

export function SiteProvider({ children }) {
  const [site, setSite] = useState({ settings: DEFAULT_SETTINGS, pages: DEFAULT_PAGES });

  useEffect(() => {
    api('/site')
      .then((res) => setSite({
        settings: { ...DEFAULT_SETTINGS, ...res.settings },
        pages: Object.fromEntries(Object.entries(DEFAULT_PAGES).map(([slug, page]) => [slug, { ...page, ...res.pages?.[slug] }])),
      }))
      .catch(() => { /* keep the defaults */ });
  }, []);

  return <SiteContext.Provider value={site}>{children}</SiteContext.Provider>;
}

export const useSettings = () => useContext(SiteContext).settings;
export const usePage = (slug) => useContext(SiteContext).pages[slug] ?? {};

/** "tel:" link for a phone number as typed in the settings. */
export const telHref = (phone) => `tel:${String(phone).replace(/[^\d+]/g, '')}`;
