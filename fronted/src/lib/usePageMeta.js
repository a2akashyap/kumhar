import { useEffect } from 'react';
import { usePage } from '../context/SiteContext.jsx';

const setMeta = (selector, attr, value) => document.head.querySelector(selector)?.setAttribute(attr, value);

/**
 * Per-page <title> and description, as each original HTML page had its own.
 * Pass a page slug (text managed in the admin panel) or an explicit title and description.
 */
export default function usePageMeta(slugOrTitle, description) {
  const page = usePage(slugOrTitle);
  const title = description === undefined ? page.meta_title : slugOrTitle;
  const desc = description === undefined ? page.meta_description : description;

  useEffect(() => {
    if (!title) return;
    document.title = title;
    setMeta('meta[name="description"]', 'content', desc);
    setMeta('meta[property="og:title"]', 'content', title);
    setMeta('meta[property="og:description"]', 'content', desc);
  }, [title, desc]);
}
