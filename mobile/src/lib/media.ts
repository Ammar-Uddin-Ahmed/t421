import { API_ORIGIN } from '@/lib/config';

const LOCAL_HOSTS = ['localhost', '127.0.0.1', '10.0.2.2'];

/**
 * A link to the API's own server (a self-hosted lesson video, a phrase recording) is built from the server's APP_URL,
 * which a phone or emulator may not reach under that name: point it at the origin this app talks to instead.
 * Signed recording links stay valid: the server checks a relative signature, so the host can change.
 */
export function resolveMediaUrl(url: string): string {
  const match = /^https?:\/\/([^/:]+)(?::\d+)?(\/.*)?$/i.exec(url);
  if (!match || !LOCAL_HOSTS.includes(match[1].toLowerCase())) return url;
  return `${API_ORIGIN}${match[2] ?? ''}`;
}
