import { useEffect, useState } from 'react';
import Icon from '../components/Icon.jsx';
import { Field, PageHead, SectionHead, focusFirstError, inputProps } from '../components/common.jsx';
import { useAuth } from '../context/AuthContext.jsx';
import { useSettings } from '../context/SiteContext.jsx';
import { useUi } from '../context/UiContext.jsx';
import { useApi } from '../lib/api.js';
import { initials, validate } from '../lib/format.js';
import usePageMeta from '../lib/usePageMeta.js';

const TABS = [['login', 'Login'], ['register', 'Register'], ['profile', 'My profile']];

/** Shared form plumbing: values, field errors (client and server) and a busy flag. */
function useForm(initial, prefix) {
  const [values, setValues] = useState(initial);
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);

  const change = (e) => {
    const { name, type, checked, value } = e.target;
    setValues((v) => ({ ...v, [name]: type === 'checkbox' ? checked : value }));
    if (errors[name]) setErrors(({ [name]: _, ...rest }) => rest);
  };
  const fail = (found) => { setErrors(found); focusFirstError(found, prefix); };
  const reset = () => { setValues(initial); setErrors({}); };

  return { values, setValues, errors, busy, setBusy, change, fail, reset };
}

export default function Membership() {
  usePageMeta('membership');
  const { user, ready } = useAuth();
  const registrationsOpen = useSettings().registrations_open;
  const [tab, setTab] = useState(null);

  // Open on "My profile" for a signed-in member, otherwise on "Register" (decided once the stored session is checked).
  useEffect(() => { if (ready && tab === null) setTab(user ? 'profile' : 'register'); }, [ready, user, tab]);

  return (
    <>
      <PageHead slug="membership" />

      <section className="section section-tight">
        <div className="container split split-top split-form">
          <div className="card">
            <div className="card-body card-pad">
              <div className="pill-tabs" role="tablist" aria-label="Membership">
                {TABS.map(([value, label]) => (
                  <button key={value} className={`tab${tab === value ? ' active' : ''}`} type="button" role="tab" aria-selected={tab === value} onClick={() => setTab(value)}>{label}</button>
                ))}
              </div>
              <p className="notice">
                <Icon name="info" />
                <span>New registrations are reviewed by the committee. Your family appears in the member directory once verified.</span>
              </p>

              <div data-panel="login" className={tab === 'login' ? 'active' : ''}><LoginForm onDone={() => setTab('profile')} /></div>
              <div data-panel="register" className={tab === 'register' ? 'active' : ''}>
                {registrationsOpen
                  ? <RegisterForm onDone={() => setTab('profile')} />
                  : <div className="empty">New registrations are closed at the moment. Please contact the samaj office.</div>}
              </div>
              <div data-panel="profile" id="profile-panel" className={tab === 'profile' ? 'active' : ''}>
                <ProfilePanel goRegister={() => setTab('register')} onLogout={() => setTab('register')} />
              </div>
            </div>
          </div>

          <aside className="stack stack-lg">
            <SectionHead eyebrow="Why join" title="Membership benefits" />
            <ul className="ticks">
              <li><Icon name="circle-check" />Listing in the member and business directory</li>
              <li><Icon name="circle-check" />Event invitations and Dharamshala booking priority</li>
              <li><Icon name="circle-check" />Eligibility for Pratibha Samman and samaj scholarships</li>
              <li><Icon name="circle-check" />Voting rights at the Varshik Sadharan Sabha</li>
            </ul>
            <div className="card card-tint">
              <div className="card-body">
                <h3 className="card-title card-title-sm">How it works</h3>
                <ol className="steps">
                  <li>Fill in the registration form</li>
                  <li>The committee verifies your family details</li>
                  <li>Your family appears in the member directory</li>
                </ol>
              </div>
            </div>
            <div className="card card-ornament">
              <div className="card-body">
                <h3 className="card-title card-title-sm">Annual fee</h3>
                <p className="card-text">Placeholder — the committee will confirm family and individual membership fees.</p>
              </div>
            </div>
          </aside>
        </div>
      </section>
    </>
  );
}

function LoginForm({ onDone }) {
  const { login } = useAuth();
  const { toast } = useUi();
  const { values, errors, busy, setBusy, change, fail, reset } = useForm({ mobile: '', password: '', remember: false }, 'login-');

  async function submit(e) {
    e.preventDefault();
    const found = validate({ mobile: { required: true, phone: true }, password: { required: true } }, values);
    if (Object.keys(found).length) return fail(found);

    setBusy(true);
    try {
      const u = await login(values);
      reset();
      toast(`Welcome back, ${u.name}`, 'You are logged in.', 'success');
      onDone();
    } catch (err) {
      if (Object.keys(err.errors).length) fail(err.errors); else toast('Login failed', err.message, 'error');
    } finally {
      setBusy(false);
    }
  }

  return (
    <form className="form" id="login-form" noValidate onSubmit={submit}>
      <Field id="login-mobile" label="Mobile number" required full control icon="phone" error={errors.mobile}>
        <input {...inputProps(errors.mobile)} id="login-mobile" name="mobile" type="tel" placeholder="10-digit mobile" inputMode="numeric" autoComplete="tel" value={values.mobile} onChange={change} />
      </Field>
      <Field id="login-password" label="Password" required full control icon="lock" error={errors.password}>
        <input {...inputProps(errors.password)} id="login-password" name="password" type="password" placeholder="••••••••" autoComplete="current-password" value={values.password} onChange={change} />
      </Field>
      <div className="full row row-between">
        <label className="check"><input type="checkbox" name="remember" checked={values.remember} onChange={change} />Remember me</label>
        <button className="btn btn-primary" type="submit" disabled={busy}>Login <Icon name="log-in" /></button>
      </div>
    </form>
  );
}

const REGISTER_RULES = {
  name: { required: true }, mobile: { required: true, phone: true }, email: { email: true },
  password: { required: true, min: 8 }, agree: { check: true },
};

function RegisterForm({ onDone }) {
  const { register } = useAuth();
  const { toast } = useUi();
  const areas = useApi('/areas');
  const { values, errors, busy, setBusy, change, fail, reset } = useForm({
    name: '', mobile: '', email: '', area: '', profession: '', plan: 'Family', password: '', family: '', agree: false,
  }, 'reg-');

  async function submit(e) {
    e.preventDefault();
    const found = validate(REGISTER_RULES, values);
    if (Object.keys(found).length) return fail(found);

    setBusy(true);
    try {
      await register({ ...values, area: values.area || null });
      reset();
      toast('Registration received', 'The committee will verify your family details.', 'success');
      onDone();
    } catch (err) {
      if (Object.keys(err.errors).length) fail(err.errors); else toast('Registration failed', err.message, 'error');
    } finally {
      setBusy(false);
    }
  }

  return (
    <form className="form" id="register-form" noValidate onSubmit={submit}>
      <Field id="reg-name" label="Head of family" required control error={errors.name}>
        <input {...inputProps(errors.name)} id="reg-name" name="name" type="text" placeholder="e.g. Ramesh Bardiya" autoComplete="name" value={values.name} onChange={change} />
      </Field>
      <Field id="reg-mobile" label="Mobile number" required control error={errors.mobile}>
        <input {...inputProps(errors.mobile)} id="reg-mobile" name="mobile" type="tel" placeholder="10-digit mobile" inputMode="numeric" autoComplete="tel" value={values.mobile} onChange={change} />
      </Field>
      <Field id="reg-email" label="Email" control error={errors.email}>
        <input {...inputProps(errors.email)} id="reg-email" name="email" type="email" placeholder="you@example.com" autoComplete="email" value={values.email} onChange={change} />
      </Field>
      <Field id="reg-area" label="Area" error={errors.area}>
        <select {...inputProps(errors.area)} id="reg-area" name="area" value={values.area} onChange={change}>
          <option value="">Select your area</option>
          {areas.data?.data.map((a) => <option key={a}>{a}</option>)}
        </select>
      </Field>
      <Field id="reg-profession" label="Profession" control error={errors.profession}>
        <input {...inputProps(errors.profession)} id="reg-profession" name="profession" type="text" placeholder="e.g. Teacher" value={values.profession} onChange={change} />
      </Field>
      <Field id="reg-plan" label="Membership type" error={errors.plan}>
        <select {...inputProps(errors.plan)} id="reg-plan" name="plan" value={values.plan} onChange={change}>
          <option value="Family">Family membership</option>
          <option value="Individual">Individual membership</option>
        </select>
      </Field>
      <Field id="reg-password" label="Password" required full control icon="lock" error={errors.password}>
        <input {...inputProps(errors.password)} id="reg-password" name="password" type="password" placeholder="At least 8 characters" autoComplete="new-password" value={values.password} onChange={change} />
      </Field>
      <Field id="reg-family" label="Family members" full error={errors.family}>
        <textarea {...inputProps(errors.family)} id="reg-family" name="family" rows="3" placeholder="One per line — name, relation, profession" value={values.family} onChange={change} />
      </Field>
      <div className="field full">
        <label className="check"><input type="checkbox" id="reg-agree" name="agree" checked={values.agree} onChange={change} aria-invalid={errors.agree ? 'true' : undefined} />I confirm these details are correct</label>
        <span className="field-error" id="reg-agree-error">{errors.agree || ''}</span>
      </div>
      <div className="full">
        <button className="btn btn-primary btn-lg" type="submit" disabled={busy}>Submit registration <Icon name="arrow-right" /></button>
      </div>
    </form>
  );
}

function ProfilePanel({ goRegister, onLogout }) {
  const { user, ready, updateProfile, logout } = useAuth();
  const { toast } = useUi();
  const { values, setValues, errors, busy, setBusy, change, fail } = useForm({ name: '', mobile: '', family: '', visible: true }, 'p-');

  // Load the form from the signed-in profile (again after each save or login).
  useEffect(() => {
    if (user) setValues({ name: user.name, mobile: user.mobile, family: user.family, visible: user.visible });
  }, [user, setValues]);

  if (!ready) return null;
  if (!user) {
    return <div className="empty">No profile yet. <button className="btn btn-ghost btn-sm" type="button" onClick={goRegister}>Register your family</button></div>;
  }

  async function submit(e) {
    e.preventDefault();
    const found = validate({ name: { required: true }, mobile: { required: true, phone: true } }, values);
    if (Object.keys(found).length) return fail(found);

    setBusy(true);
    try {
      await updateProfile(values);
      toast('Profile updated', 'Your changes have been saved.', 'success');
    } catch (err) {
      if (Object.keys(err.errors).length) fail(err.errors); else toast('Could not save', err.message, 'error');
    } finally {
      setBusy(false);
    }
  }

  async function signOut() {
    await logout();
    toast('Logged out', 'See you again soon.');
    onLogout();
  }

  return (
    <form className="form" id="profile-form" noValidate onSubmit={submit}>
      <div className="full person">
        <div className="avatar avatar-lg" aria-hidden="true">{initials(user.name)}</div>
        <div>
          <h3>{user.name}</h3>
          <div className="role">{user.area || 'Area not set'} · {user.plan} member</div>
          <span className={`badge ${user.verified ? 'badge-green' : 'badge-gold'} badge-dot mt-6`}>{user.verified ? 'Verified member' : 'Pending verification'}</span>
        </div>
      </div>
      <Field id="p-name" label="Head of family" error={errors.name}>
        <input {...inputProps(errors.name)} id="p-name" name="name" value={values.name} onChange={change} />
      </Field>
      <Field id="p-mobile" label="Mobile number" error={errors.mobile}>
        <input {...inputProps(errors.mobile)} id="p-mobile" name="mobile" type="tel" value={values.mobile} onChange={change} />
      </Field>
      <Field id="p-family" label="Family members" full error={errors.family}>
        <textarea {...inputProps(errors.family)} id="p-family" name="family" rows="3" value={values.family} onChange={change} />
      </Field>
      <div className="full">
        <label className="switch"><input type="checkbox" id="p-visible" name="visible" checked={values.visible} onChange={change} /><span className="track" />Show my family in the member directory</label>
      </div>
      <div className="full row">
        <button className="btn btn-primary" type="submit" disabled={busy}>Save changes</button>
        <button className="btn btn-ghost" type="button" onClick={signOut}>Log out</button>
      </div>
    </form>
  );
}
