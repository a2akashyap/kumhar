import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import Icon from '../components/Icon.jsx';

const UiContext = createContext(null);
let toastId = 0;

/** Toasts and the shared modal dialog. */
export function UiProvider({ children }) {
  const [toasts, setToasts] = useState([]);
  const [modal, setModal] = useState(null); // { title, body, foot }
  const lastFocus = useRef(null);

  const toast = useCallback((title, message, type) => {
    const id = ++toastId;
    setToasts((list) => [...list, { id, title, message, type, leaving: false }]);
    setTimeout(() => setToasts((list) => list.map((t) => (t.id === id ? { ...t, leaving: true } : t))), 4500);
    setTimeout(() => setToasts((list) => list.filter((t) => t.id !== id)), 4800);
  }, []);

  const openModal = useCallback((title, body, foot) => {
    lastFocus.current = document.activeElement;
    setModal({ title, body, foot });
  }, []);

  const closeModal = useCallback(() => {
    setModal(null);
    lastFocus.current?.focus?.();
  }, []);

  const value = useMemo(() => ({ toast, openModal, closeModal }), [toast, openModal, closeModal]);

  return (
    <UiContext.Provider value={value}>
      {children}
      <Modal modal={modal} onClose={closeModal} />
      <div className="toasts" aria-live="polite" aria-atomic="false">
        {toasts.map((t) => (
          <div key={t.id} className={`toast ${t.type || ''}`} role="status" style={t.leaving ? { opacity: 0, transition: 'opacity .3s' } : undefined}>
            <Icon name={t.type === 'success' ? 'circle-check' : t.type === 'error' ? 'circle-x' : 'bell'} />
            <div><strong>{t.title}</strong>{t.message && <span>{t.message}</span>}</div>
          </div>
        ))}
      </div>
    </UiContext.Provider>
  );
}

function Modal({ modal, onClose }) {
  const closeBtn = useRef(null);
  const open = !!modal;

  useEffect(() => {
    if (!open) return undefined;
    document.body.style.overflow = 'hidden';
    closeBtn.current?.focus();
    const onKey = (e) => { if (e.key === 'Escape') onClose(); };
    document.addEventListener('keydown', onKey);
    return () => { document.body.style.overflow = ''; document.removeEventListener('keydown', onKey); };
  }, [open, onClose]);

  return (
    <div className={`modal${open ? ' open' : ''}`} id="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-hidden={!open}
      onClick={(e) => { if (e.target === e.currentTarget) onClose(); }}>
      <div className="modal-box">
        <div className="modal-head">
          <h2 id="modal-title">{modal?.title ?? 'Details'}</h2>
          <button ref={closeBtn} className="icon-btn" type="button" onClick={onClose} aria-label="Close"><Icon name="x" /></button>
        </div>
        <div className="modal-body">{modal?.body}</div>
        <div className="modal-foot">{modal?.foot}</div>
      </div>
    </div>
  );
}

export const useUi = () => useContext(UiContext);
