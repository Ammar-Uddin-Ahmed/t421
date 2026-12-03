import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useConversations } from '@/api/hooks';
import { useTheme } from '@/theme';
import { IconButton, Text } from '@/ui';

/** Number of unread chat messages. Light polling keeps it fresh; the Chat screen polls faster while open. */
export function useUnreadCount(): number {
  const conversations = useConversations(30_000);
  return conversations.data?.reduce((sum, c) => sum + (c.unread_count || 0), 0) ?? 0;
}

/** Message icon for the Home top bar, with the unread badge the old Chat tab showed. Opens Chat. */
export function MessageButton() {
  const { t } = useTranslation();
  const c = useTheme();
  const unread = useUnreadCount();
  return (
    <View>
      <IconButton
        icon="message"
        round
        label={unread > 0 ? `${t('chat.title')}, ${unread}` : t('chat.title')}
        onPress={() => router.push('/chat')}
      />
      {unread > 0 ? (
        <View
          pointerEvents="none"
          style={{
            position: 'absolute',
            top: -4,
            end: -4,
            minWidth: 18,
            height: 18,
            borderRadius: 9,
            paddingHorizontal: 4,
            backgroundColor: c.bad,
            alignItems: 'center',
            justifyContent: 'center',
          }}>
          <Text weight="semibold" tone="onFill" style={{ fontSize: 11, lineHeight: 14 }}>
            {unread > 99 ? '99+' : unread}
          </Text>
        </View>
      ) : null}
    </View>
  );
}
