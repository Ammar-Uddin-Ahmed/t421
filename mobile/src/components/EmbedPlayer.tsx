import { WebView } from 'react-native-webview';

import { API_ORIGIN } from '@/lib/config';

/**
 * A YouTube or Vimeo player inside the app (Android and iOS). The server only ever sends youtube-nocookie.com or
 * player.vimeo.com links. The page has a base URL so YouTube receives a referrer (it refuses to play without one),
 * and any link the player tries to open is kept out of the app.
 */
export function EmbedPlayer({ url, title }: { url: string; title: string }) {
  const src = `${url}${url.includes('?') ? '&' : '?'}autoplay=1&playsinline=1`;
  const escape = (value: string) => value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
  const html = `<!DOCTYPE html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>html,body{margin:0;height:100%;background:#000}iframe{border:0;width:100%;height:100%}</style></head><body><iframe src="${escape(src)}" title="${escape(title)}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></body></html>`;

  return (
    <WebView
      source={{ html, baseUrl: API_ORIGIN }}
      style={{ flex: 1, backgroundColor: '#000' }}
      allowsFullscreenVideo
      allowsInlineMediaPlayback
      mediaPlaybackRequiresUserAction={false}
      originWhitelist={['*']}
      setSupportMultipleWindows={false}
      onShouldStartLoadWithRequest={(req) => req.url === 'about:blank' || req.url.startsWith(API_ORIGIN) || /^https:\/\/(www\.youtube-nocookie\.com|player\.vimeo\.com)\//.test(req.url)}
    />
  );
}
