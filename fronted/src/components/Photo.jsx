import { useCallback, useState } from 'react';

/**
 * Labelled photo placeholder (.ph). The image fades in once it has loaded (a shimmer shows meanwhile);
 * if it fails to load it is dropped so the label shows instead, as on the original site.
 */
export default function Photo({ as: Tag = 'div', ratio, label, className = '', src, srcSet, sizes, alt = '', eager = false, children }) {
  const [failedSrc, setFailedSrc] = useState(null);
  const [loadedSrc, setLoadedSrc] = useState(null);
  const showImg = src && failedSrc !== src;

  // An image already in the browser cache can be complete before React attaches onLoad.
  const imgRef = useCallback((img) => { if (img?.complete && img.naturalWidth) setLoadedSrc(img.currentSrc || src); }, [src]);

  return (
    <Tag className={`ph ${ratio || ''} ${className}`.trim()} data-label={label}>
      {showImg && (
        <img ref={imgRef} src={src} srcSet={srcSet} sizes={sizes} alt={alt} decoding="async" loading={eager ? undefined : 'lazy'}
          className={loadedSrc ? 'is-loaded' : undefined}
          onLoad={(e) => setLoadedSrc(e.currentTarget.currentSrc || src)}
          onError={() => setFailedSrc(src)} />
      )}
      {children}
    </Tag>
  );
}
