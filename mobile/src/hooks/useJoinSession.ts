import * as WebBrowser from 'expo-web-browser';
import { useState } from 'react';
import { Alert, Linking, Platform } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';

/** POST /live-sessions/{id}/join then open the meeting (Jitsi/Zoom) in the browser or its app. */
export function useJoinSession() {
  const { t } = useTranslation();
  const [joiningId, setJoiningId] = useState<number | null>(null);

  async function join(sessionId: number) {
    setJoiningId(sessionId);
    try {
      const { join_url } = await Api.joinSession(sessionId);
      if (Platform.OS === 'web') {
        window.open(join_url, '_blank');
      } else {
        try {
          await WebBrowser.openBrowserAsync(join_url);
        } catch {
          await Linking.openURL(join_url);
        }
      }
    } catch (e) {
      const msg = e instanceof ApiError && e.status === 409 ? e.message : e instanceof ApiError && e.isNetwork ? t('common.networkError') : t('live.joinError');
      if (Platform.OS === 'web') window.alert(msg);
      else Alert.alert(t('live.notOpen'), msg);
    } finally {
      setJoiningId(null);
    }
  }

  return { join, joiningId };
}
