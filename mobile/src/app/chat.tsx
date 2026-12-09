import { router, useFocusEffect } from 'expo-router';
import { useCallback } from 'react';
import { Pressable, RefreshControl, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useConversations } from '@/api/hooks';
import type { Conversation } from '@/api/types';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { initials, relativeStamp } from '@/lib/format';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { useTheme } from '@/theme';
import { Avatar, Card, CurvedHeader, Icon, IconTile, Text, AmbientBackground } from '@/ui';

/** Messages (V3): curved header, then one rounded card of conversation rows; unread rows are tinted with a teal count badge. */
export default function ChatList() {
  const colors = useTheme();
  const { t } = useTranslation();
  const conversations = useConversations(15_000);

  useFocusEffect(
    useCallback(() => {
      void conversations.refetch();
      // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []),
  );

  const rows = conversations.data ?? [];

  return (
    <View style={{ flex: 1, backgroundColor: colors.paper }}>
      <AmbientBackground />
      <ScrimScrollView
        contentContainerStyle={{ paddingBottom: 32 }}
        refreshControl={
          <RefreshControl refreshing={conversations.isRefetching && !conversations.isLoading} onRefresh={() => void conversations.refetch()} tintColor={colors.teal} colors={[colors.teal]} />
        }>
        <CurvedHeader back title={t('chat.title')} subtitle={t('chat.subtitle')} />
        <View style={{ padding: 16 }}>
          {conversations.isLoading ? (
            <LoadingState />
          ) : conversations.isError && !conversations.data ? (
            <ErrorState error={conversations.error} onRetry={() => conversations.refetch()} />
          ) : rows.length === 0 ? (
            <EmptyState icon="chat-round" title={t('chat.empty')} />
          ) : (
            <Card padding={0} style={{ borderRadius: 24, overflow: 'hidden' }}>
              {rows.map((c, i) => (
                <ConversationRow key={c.id} conversation={c} last={i === rows.length - 1} />
              ))}
            </Card>
          )}
        </View>
      </ScrimScrollView>
    </View>
  );
}

function ConversationRow({ conversation: c, last }: { conversation: Conversation; last: boolean }) {
  const colors = useTheme();
  const { t } = useTranslation();
  const isGroup = c.type === 'cohort';
  const unread = c.unread_count > 0;
  const preview = c.latest_message ? `${c.latest_message.user_name ? `${c.latest_message.user_name.split(' ')[0]}: ` : ''}${c.latest_message.body}` : t('chat.noMessages');
  const kind = isGroup ? t('chat.cohortChat') : t('chat.direct');

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`${c.title}, ${kind}${unread ? `, ${t('chat.unread', { count: c.unread_count })}` : ''}`}
      onPress={() => router.push({ pathname: '/conversation/[id]', params: { id: String(c.id), title: c.title } })}
      style={({ pressed }) => ({
        flexDirection: 'row',
        alignItems: 'center',
        gap: 12,
        paddingHorizontal: 16,
        paddingVertical: 14,
        minHeight: 72,
        backgroundColor: unread ? colors.tealT : colors.card,
        borderBottomWidth: last ? 0 : 1,
        borderBottomColor: colors.line,
        borderStyle: 'dashed',
        opacity: pressed ? 0.9 : 1,
      })}>
      {isGroup ? <IconTile icon="group" size={48} /> : <Avatar initials={initials(c.title)} size="l" label={c.title} />}
      <View style={{ flex: 1, gap: 2 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
          <Text weight={unread ? 'semibold' : 'medium'} numberOfLines={1} style={{ flex: 1 }}>
            {c.title}
          </Text>
          <Text variant="sm" tone={unread ? 'teal' : 'muted'} style={{ fontSize: 12, lineHeight: 16 }}>
            {relativeStamp(c.last_message_at)}
          </Text>
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
          <Text variant="sm" tone={unread ? 'ink' : 'muted'} numberOfLines={1} style={{ flex: 1 }}>
            {preview}
          </Text>
          {unread ? (
            <View style={{ minWidth: 24, height: 24, paddingHorizontal: 7, borderRadius: 12, backgroundColor: colors.bad, alignItems: 'center', justifyContent: 'center' }}>
              <Text weight="semibold" color={colors.onBrand} style={{ fontSize: 12, lineHeight: 16 }}>
                {c.unread_count > 99 ? '99+' : c.unread_count}
              </Text>
            </View>
          ) : null}
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
          <Icon name={isGroup ? 'group' : 'user'} size={14} color={colors.ink2} />
          <Text variant="sm" tone="muted" style={{ fontSize: 12, lineHeight: 16 }}>
            {kind}
          </Text>
        </View>
      </View>
    </Pressable>
  );
}
