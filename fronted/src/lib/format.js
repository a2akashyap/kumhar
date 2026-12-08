export const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

export function parseDate(iso) {
  const [y, m, d] = iso.split('-').map(Number);
  return new Date(y, m - 1, d);
}

export function today() {
  const d = new Date();
  d.setHours(0, 0, 0, 0);
  return d;
}

export const isPast = (event) => parseDate(event.date) < today();

export function initials(name) {
  return name.replace(/^(Dr\.|Shri|Smt\.)\s+/, '').split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();
}

export function tone(category) {
  return { Festival: '', Seva: 'badge-green', Felicitation: 'badge-gold', Sammelan: 'badge-maroon' }[category] ?? 'badge-neutral';
}

export const shortDate = (iso) => { const d = parseDate(iso); return `${String(d.getDate()).padStart(2, '0')} ${MONTHS[d.getMonth()].slice(0, 3)} ${d.getFullYear()}`; };
export const monthYear = (iso) => { const d = parseDate(iso); return `${MONTHS[d.getMonth()].slice(0, 3)} ${d.getFullYear()}`; };
export const longDate = (iso) => parseDate(iso).toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

/* ---------- Photos (Unsplash, resized by their CDN) ---------- */
// A photo is an Unsplash photo id (original content) or a full URL (uploaded in the admin panel).
const isUrl = (value) => /^(https?:)?\/\//.test(value) || value.startsWith('/');

export const photoUrl = (id, w) => (isUrl(id) ? id : `https://images.unsplash.com/photo-${id}?auto=format&fit=crop&w=${w}&q=70`);

export function responsivePhoto(id, sizes = '(max-width: 600px) 100vw, 400px') {
  if (isUrl(id)) return { src: id };
  return {
    src: photoUrl(id, 800),
    srcSet: `${photoUrl(id, 480)} 480w, ${photoUrl(id, 800)} 800w, ${photoUrl(id, 1200)} 1200w`,
    sizes,
  };
}

/* ---------- Validation (mirrors the server rules for instant feedback) ---------- */
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const phoneOk = (v) => /^[6-9]\d{9}$/.test(v.replace(/\D/g, '').slice(-10));

/** rules: { field: { required, email, phone, min, check } } -> { field: message } */
export function validate(rules, values) {
  const errors = {};
  for (const [field, rule] of Object.entries(rules)) {
    const v = values[field];
    if (rule.check) {
      if (!v) errors[field] = 'Please confirm to continue.';
      continue;
    }
    const s = String(v ?? '').trim();
    if (rule.required && !s) errors[field] = 'This field is required.';
    else if (s && rule.email && !EMAIL.test(s)) errors[field] = 'Enter a valid email address.';
    else if (s && rule.phone && !phoneOk(s)) errors[field] = 'Enter a valid 10-digit mobile number.';
    else if (s && rule.min && s.length < rule.min) errors[field] = `Use at least ${rule.min} characters.`;
  }
  return errors;
}
