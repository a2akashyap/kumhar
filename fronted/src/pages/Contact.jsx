import { useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import Icon from '../components/Icon.jsx';
import { SocialLinks } from '../components/Footer.jsx';
import { Field, PageHead, SectionHead, focusFirstError, inputProps } from '../components/common.jsx';
import { telHref, useSettings } from '../context/SiteContext.jsx';
import { useUi } from '../context/UiContext.jsx';
import { api } from '../lib/api.js';
import { validate } from '../lib/format.js';
import usePageMeta from '../lib/usePageMeta.js';

const TOPICS = ['Membership', 'Events', 'Dharamshala booking', 'Business listing', 'Other'];
const RULES = { name: { required: true }, mobile: { phone: true }, email: { email: true }, message: { required: true } };
// The original site's "+91 00000 00000" is marked as a placeholder until a real number is set.
const isPlaceholderPhone = (phone) => /^0+$/.test(phone.replace(/^\+91/, '').replace(/\D/g, ''));
const EMPTY ={ name: '', mobile: '', email: '', topic: 'Membership', message: '' };

export default function Contact() {
  usePageMeta('contact');
  const { toast } = useUi();
  const settings = useSettings();
  const [venue, ...addressRest] = settings.address.split(', ');
  const [params] = useSearchParams();
  const topic = params.get('topic');
  const [values, setValues] = useState({ ...EMPTY, topic: TOPICS.includes(topic) ? topic : EMPTY.topic });
  const [errors, setErrors] = useState({});
  const [sent, setSent] = useState(false);
  const [busy, setBusy] = useState(false);

  const change = (e) => {
    const { name, value } = e.target;
    setValues((v) => ({ ...v, [name]: value }));
    if (errors[name]) setErrors(({ [name]: _, ...rest }) => rest);
  };

  async function submit(e) {
    e.preventDefault();
    const found = validate(RULES, values);
    setErrors(found);
    if (Object.keys(found).length) { focusFirstError(found, 'c-'); return; }

    setBusy(true);
    try {
      const res = await api('/contact', { method: 'POST', body: values });
      setValues({ ...EMPTY, topic: values.topic });
      setSent(true);
      toast('Thank you!', res.message, 'success');
    } catch (err) {
      if (err.errors && Object.keys(err.errors).length) { setErrors(err.errors); focusFirstError(err.errors, 'c-'); }
      else toast('Message not sent', err.message, 'error');
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <PageHead slug="contact" />

      <section className="section section-tight">
        <div className="container split split-top">
          <div className="card">
            <div className="card-body card-pad">
              <SectionHead eyebrow="Send a message" title="We'd love to hear from you" />
              {settings.contact_form_open ? (
              <form className="form" id="contact-form" noValidate onSubmit={submit}>
                <Field id="c-name" label="Your name" required control error={errors.name}>
                  <input {...inputProps(errors.name)} id="c-name" name="name" type="text" placeholder="Full name" autoComplete="name" value={values.name} onChange={change} />
                </Field>
                <Field id="c-mobile" label="Mobile" control error={errors.mobile}>
                  <input {...inputProps(errors.mobile)} id="c-mobile" name="mobile" type="tel" placeholder="10-digit mobile" inputMode="numeric" autoComplete="tel" value={values.mobile} onChange={change} />
                </Field>
                <Field id="c-email" label="Email" full control error={errors.email}>
                  <input {...inputProps(errors.email)} id="c-email" name="email" type="email" placeholder="you@example.com" autoComplete="email" value={values.email} onChange={change} />
                </Field>
                <div className="field full">
                  <label htmlFor="c-topic">Topic</label>
                  <select className="input" id="c-topic" name="topic" value={values.topic} onChange={change}>
                    {TOPICS.map((t) => <option key={t}>{t}</option>)}
                  </select>
                </div>
                <Field id="c-message" label="Message" required full error={errors.message}>
                  <textarea {...inputProps(errors.message)} id="c-message" name="message" rows="5" placeholder="How can we help?" value={values.message} onChange={change} />
                </Field>
                <div className="full">
                  <button className="btn btn-primary btn-lg" type="submit" disabled={busy}>Send message <Icon name="send" /></button>
                </div>
              </form>
              ) : (
                <p className="notice">
                  <Icon name="info" />
                  <span>The contact form is closed at the moment. Please call or email the samaj office using the details on this page.</span>
                </p>
              )}
              {sent && (
                <p className="notice" id="contact-notice">
                  <Icon name="info" />
                  <span>Your message has been received. The committee will get back to you soon.</span>
                </p>
              )}
            </div>
          </div>

          <div className="stack stack-md">
            <div className="card card-ornament">
              <div className="card-body">
                <h2 className="card-title">{venue}</h2>
                <ul className="meta meta-lg">
                  <li><Icon name="map-pin" /><address>{addressRest.join(', ') || venue}</address></li>
                  <li><Icon name="phone" /><a href={telHref(settings.phone)}>{settings.phone}</a>{isPlaceholderPhone(settings.phone) && <>&nbsp;<span className="hint">(placeholder)</span></>}</li>
                  <li><Icon name="mail" /><a href={`mailto:${settings.email}`}>{settings.email}</a></li>
                  {settings.office_hours && <li><Icon name="clock" />{settings.office_hours}</li>}
                </ul>
                <SocialLinks />
              </div>
            </div>
            <iframe className="map" title={`Map of ${settings.map_query}`} loading="lazy" referrerPolicy="no-referrer-when-downgrade"
              src={`https://www.google.com/maps?q=${encodeURIComponent(settings.map_query)}&output=embed`} />
          </div>
        </div>
      </section>
    </>
  );
}
