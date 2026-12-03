import { Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import type { Message } from '@/api/types';
import { timeOnly } from '@/lib/format';
import { space, useTheme } from '@/theme';
import { ChatBubble, Chip, Icon, Text } from '@/ui';

export type UiMessage = Message & { pending?: boolean; failed?: boolean };

/** One human chat message (never an AI avatar), with sender name, time, and a retry row when sending failed. */
export function Bubble({ message: m, showName, onRetry }: { message: UiMessage; showName: boolean; onRetry: () => void }) {
  const colors = useTheme();
  const { t } = useTranslation();
  const mine = m.is_mine;
  const isTutor = m.user.role === 'tutor';
  const metaColor = mine ? colors.tealT : colors.ink2;
  // Human conversations: never an AI avatar.
  const bubble = (
    <ChatBubble
      side={mine ? 'out' : 'in'}
      text={m.body}
      meta={
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4, alignSelf: 'flex-end', marginTop: 2 }}>
          <Text variant="sm" color={metaColor} style={{ fontSize: 12, lineHeight: 16 }}>
            {timeOnly(m.created_at)}
          </Text>
          {mine && !m.pending && !m.failed ? <Icon name="check" size={12} color={metaColor} /> : null}
        </View>
      }
    />
  );
  return (
    <View style={{ alignItems: mine ? 'flex-end' : 'flex-start', marginTop: showName ? space.xs : 0, opacity: m.pending ? 0.7 : 1 }}>
      {showName ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 2, paddingHorizontal: 4 }}>
          <Text variant="sm" weight="semibold" tone="muted">
            {m.user.name}
          </Text>
          {isTutor ? <Chip label={t('common.tutor')} tone="teal" /> : null}
        </View>
      ) : null}
      {bubble}
      {m.failed ? (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={`${t('chat.sendFailed')}`}
          onPress={onRetry}
          style={{ minHeight: 44, flexDirection: 'row', alignItems: 'center', gap: 6, justifyContent: 'flex-end' }}>
          <Icon name="info" size={16} color={colors.bad} />
          <Text variant="sm" tone="bad">
            {t('chat.sendFailed')}
          </Text>
        </Pressable>
      ) : null}
    </View>
  );
}
