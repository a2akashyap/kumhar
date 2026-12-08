import { useEffect, useRef, useState } from 'react';
import Icon from './Icon.jsx';
import { api } from '../lib/api.js';

const GREETING = 'Namaste! 🙏 I can help with events, membership, the business directory and contact details. What would you like to know?';
const SUGGESTIONS = ['Upcoming events', 'How do I become a member?', 'Office timings'];

export default function ChatWidget() {
  const [open, setOpen] = useState(false);
  const [messages, setMessages] = useState([]);
  const [input, setInput] = useState('');
  const [busy, setBusy] = useState(false);
  const bodyRef = useRef(null);

  useEffect(() => {
    bodyRef.current?.scrollTo({ top: bodyRef.current.scrollHeight, behavior: 'smooth' });
  }, [messages, busy, open]);

  async function send(text) {
    const content = text.trim();
    if (!content || busy) return;
    const next = [...messages, { role: 'user', content }];
    setMessages(next);
    setInput('');
    setBusy(true);
    try {
      const { reply } = await api('/chat', { method: 'POST', body: { messages: next.slice(-12) } });
      setMessages([...next, { role: 'assistant', content: reply }]);
    } catch (e) {
      setMessages([...next, { role: 'assistant', content: e.message, error: true }]);
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      {open && (
        <section className="chat-panel" role="dialog" aria-label="Chat assistant">
          <header className="chat-head">
            <strong>Samaj Assistant</strong>
            <button type="button" className="chat-close" aria-label="Close chat" onClick={() => setOpen(false)}><Icon name="x" /></button>
          </header>
          <div className="chat-body" ref={bodyRef} aria-live="polite">
            <p className="chat-msg bot">{GREETING}</p>
            {messages.map((m, i) => (
              <p key={i} className={`chat-msg ${m.role === 'user' ? 'me' : 'bot'}${m.error ? ' err' : ''}`}>{m.content}</p>
            ))}
            {busy && <p className="chat-msg bot chat-typing" aria-label="Assistant is typing"><span /><span /><span /></p>}
            {messages.length === 0 && (
              <div className="chat-suggest">
                {SUGGESTIONS.map((s) => <button key={s} type="button" onClick={() => send(s)}>{s}</button>)}
              </div>
            )}
          </div>
          <form className="chat-form" onSubmit={(e) => { e.preventDefault(); send(input); }}>
            <input value={input} onChange={(e) => setInput(e.target.value)} maxLength={1000}
              placeholder="Type your question…" aria-label="Your question" />
            <button type="submit" className="btn btn-primary btn-sm" disabled={busy || !input.trim()} aria-label="Send"><Icon name="send" /></button>
          </form>
        </section>
      )}
      <button type="button" className="chat-fab" aria-label={open ? 'Close chat' : 'Open chat assistant'}
        aria-expanded={open} onClick={() => setOpen((o) => !o)}>
        <Icon name={open ? 'x' : 'message-circle'} />
      </button>
    </>
  );
}
