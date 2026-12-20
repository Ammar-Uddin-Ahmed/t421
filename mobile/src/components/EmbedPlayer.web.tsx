/** A YouTube or Vimeo player in the web build of the app: a plain iframe (react-native-webview has no web version). */
export function EmbedPlayer({ url, title }: { url: string; title: string }) {
  const src = `${url}${url.includes('?') ? '&' : '?'}autoplay=1`;
  return (
    <iframe
      src={src}
      title={title}
      allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
      referrerPolicy="strict-origin-when-cross-origin"
      allowFullScreen
      style={{ border: 0, width: '100%', height: '100%' }}
    />
  );
}
