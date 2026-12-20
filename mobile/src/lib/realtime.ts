import type Pusher from 'pusher-js';

import { authHeaders } from '@/api/client';
import { API_ORIGIN, REALTIME } from '@/lib/config';

/**
 * Optional Laravel Reverb connection (Pusher protocol). Off unless EXPO_PUBLIC_REALTIME_ENABLED=true
 * and a key is set. Chat polling keeps running regardless, so any failure here is harmless.
 */
let client: Pusher | null = null;
let connecting: Promise<Pusher | null> | null = null;

async function getClient(): Promise<Pusher | null> {
  if (!REALTIME.enabled) return null;
  if (client) return client;
  if (connecting) return connecting;

  connecting = (async () => {
    try {
      // pusher-js uses netinfo for connectivity on Android and iOS. Its default reachability check calls a Google URL;
      // point it at our own server first (F-090: no third-party calls).
      const { default: NetInfo } = await import('@react-native-community/netinfo');
      NetInfo.configure({ reachabilityUrl: `${API_ORIGIN}/up`, reachabilityTest: async (response) => response.status === 200 });
      const { default: PusherCtor } = await import('pusher-js');
      const tls = REALTIME.scheme === 'https';
      client = new PusherCtor(REALTIME.key, {
        cluster: 'mt1', // required by the type, ignored when wsHost is set
        wsHost: REALTIME.host,
        wsPort: REALTIME.port,
        wssPort: REALTIME.port,
        forceTLS: tls,
        enabledTransports: ['ws', 'wss'],
        disableStats: true,
        channelAuthorization: {
          // POST {API_ORIGIN}/api/broadcasting/auth with the Sanctum bearer token.
          customHandler: async ({ socketId, channelName }, callback) => {
            try {
              const res = await fetch(REALTIME.authEndpoint, {
                method: 'POST',
                headers: { ...authHeaders(), 'Content-Type': 'application/json' },
                body: JSON.stringify({ socket_id: socketId, channel_name: channelName }),
              });
              if (!res.ok) throw new Error(`auth ${res.status}`);
              callback(null, await res.json());
            } catch (e) {
              callback(e as Error, null);
            }
          },
        },
      } as ConstructorParameters<typeof PusherCtor>[1]);
      return client;
    } catch {
      client = null;
      return null;
    } finally {
      connecting = null;
    }
  })();
  return connecting;
}

export type RealtimeMessage = {
  id: number;
  conversation_id: number;
  body: string;
  created_at: string | null;
  user: { id: number; name: string; role: string };
};

/** Subscribe to `private-conversations.{id}` for `message.sent`. Returns an unsubscribe function. */
export function subscribeToConversation(
  conversationId: number,
  onMessage: (m: RealtimeMessage) => void,
  onStatus?: (connected: boolean) => void,
): () => void {
  let active = true;
  let cleanup = () => {};

  void getClient().then((pusher) => {
    if (!pusher || !active) return;
    const name = `private-conversations.${conversationId}`;
    const channel = pusher.subscribe(name);
    const handler = (data: RealtimeMessage) => onMessage(data);
    // Laravel's broadcastAs('message.sent'): Echo listens with a leading dot; raw Pusher gets the bare name.
    channel.bind('message.sent', handler);
    channel.bind('.message.sent', handler);
    const ok = () => onStatus?.(true);
    const fail = () => onStatus?.(false);
    channel.bind('pusher:subscription_succeeded', ok);
    channel.bind('pusher:subscription_error', fail);
    cleanup = () => {
      channel.unbind('message.sent', handler);
      channel.unbind('.message.sent', handler);
      channel.unbind('pusher:subscription_succeeded', ok);
      channel.unbind('pusher:subscription_error', fail);
      pusher.unsubscribe(name);
    };
  });

  return () => {
    active = false;
    cleanup();
  };
}

export function disconnectRealtime() {
  client?.disconnect();
  client = null;
}
