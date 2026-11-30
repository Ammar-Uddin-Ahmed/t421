import { Platform } from 'react-native';

/**
 * API origin (no trailing slash, no /api/v1).
 *  - Set EXPO_PUBLIC_API_URL in `.env` (e.g. http://192.168.1.20:8421 for a physical device on your LAN).
 *  - Default: Android emulator reaches the host machine on 10.0.2.2; web and iOS simulator use localhost.
 */
function defaultOrigin(): string {
  if (Platform.OS === 'android') return 'http://10.0.2.2:8421';
  return 'http://localhost:8421';
}

const rawOrigin = process.env.EXPO_PUBLIC_API_URL?.trim() || defaultOrigin();

export const API_ORIGIN = rawOrigin.replace(/\/+$/, '').replace(/\/api(\/v1)?$/, '');
export const API_BASE = `${API_ORIGIN}/api/v1`;

/**
 * Optional real-time chat over Laravel Reverb (Pusher protocol). Polling always runs as the fallback,
 * so leaving this off is safe.
 */
export const REALTIME = {
  enabled: process.env.EXPO_PUBLIC_REALTIME_ENABLED === 'true' && !!process.env.EXPO_PUBLIC_REVERB_KEY,
  key: process.env.EXPO_PUBLIC_REVERB_KEY ?? '',
  host: process.env.EXPO_PUBLIC_REVERB_HOST || hostOf(API_ORIGIN),
  port: Number(process.env.EXPO_PUBLIC_REVERB_PORT || 8080),
  scheme: (process.env.EXPO_PUBLIC_REVERB_SCHEME || 'http') as 'http' | 'https',
  authEndpoint: `${API_ORIGIN}/api/broadcasting/auth`,
};

function hostOf(url: string): string {
  const match = url.match(/^[a-z]+:\/\/([^/:]+)/i);
  return match ? match[1] : 'localhost';
}

/** Chat polling interval (ms). Always on, even with real-time enabled. */
export const CHAT_POLL_MS = 4000;
