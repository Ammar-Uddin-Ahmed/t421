import { router, useFocusEffect } from 'expo-router';
import { useCallback } from 'react';
import { FlatList, Pressable, RefreshControl, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { useConversations } from '@/api/hooks';
import type { Conversation } from '@/api/types';
import { Icon } from '@/components/Icon';
import { Avatar } from '@/components/primitives';
import { PageHeader } from '@/components/Screen';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { initials, relativeStamp } from '@/lib/format';
import { colors, radius, space } from '@/theme';

export default function ChatList() {
  const { t } = useTranslation();
  const conversations = useConversations(15_000);

  useFocusEffect(
    useCallback(() => {
      void conversations.refetch();
      // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []),
  );

  return (
    <SafeAreaView edges={['top']} style={{ flex: 1, backgroundColor: colors.sand50 }}>
      <FlatList
        data={conversations.data ?? []}
        keyExtractor={(c) => String(c.id)}
        contentContainerStyle={{ padding: space.md, gap: space.sm, paddingBottom: space.xxl }}
        ListHeaderComponent={
          <View style={{ marginBottom: space.sm }}>
            <PageHeader title={t('chat.title')} />
          </View>
        }
        refreshControl={
          <RefreshControl refreshing={conversations.isRefetching && !conversations.isLoading} onRefresh={() => void conversations.refetch()} tintColor={colors.brand700} colors={[colors.brand700]} />
        }
        ListEmptyComponent={
          conversations.isLoading ? (
            <LoadingState />
          ) : conversations.isError ? (
            <ErrorState error={conversations.error} onRetry={() => conversations.refetch()} />
          ) : (
            <EmptyState icon="chatbubbles-outline" title={t('chat.empty')} />
          )
        }
        renderItem={({ item }) => <ConversationRow conversation={item} />}
      />
    </SafeAreaView>
  );
}

function ConversationRow({ conversation: c }: { conversation: Conversation }) {
  const { t } = useTranslation();
  const isGroup = c.type === 'cohort';
  const unread = c.unread_count > 0;
  const preview = c.latest_message ? `${c.latest_message.user_name ? `${c.latest_message.user_name.split(' ')[0]}: ` : ''}${c.latest_message.body}` : t('chat.noMessages');

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`${c.title}${unread ? `, ${c.unread_count}` : ''}`}
      onPress={() => router.push({ pathname: '/conversation/[id]', params: { id: String(c.id), title: c.title } })}
      style={({ pressed }) => ({
        flexDirection: 'row',
        alignItems: 'center',
        gap: space.sm,
        padding: space.sm,
        borderRadius: radius.md,
        backgroundColor: colors.white,
        borderWidth: 1,
        borderColor: unread ? colors.brand100 : colors.sand200,
        opacity: pressed ? 0.85 : 1,
      })}>
      {isGroup ? (
        <View style={{ width: 48, height: 48, borderRadius: radius.md, backgroundColor: colors.brand100, alignItems: 'center', justifyContent: 'center' }}>
          <Icon name="people-outline" size={22} color={colors.brand700} />
        </View>
      ) : (
        <Avatar label={initials(c.title)} size={48} />
      )}
      <View style={{ flex: 1, gap: 2 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.xs }}>
          <Text weight={unread ? 'bold' : 'semibold'} color={colors.brand900} numberOfLines={1} style={{ flex: 1 }}>
            {c.title}
          </Text>
          <Text variant="caption" color={unread ? colors.brand700 : colors.textSubtle}>
            {relativeStamp(c.last_message_at)}
          </Text>
        </View>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: space.xs }}>
          <Text variant="small" color={unread ? colors.text : colors.textMuted} numberOfLines={1} style={{ flex: 1 }}>
            {preview}
          </Text>
          {unread ? (
            <View style={{ minWidth: 22, height: 22, paddingHorizontal: 6, borderRadius: 11, backgroundColor: colors.brand700, alignItems: 'center', justifyContent: 'center' }}>
              <Text variant="caption" weight="bold" color={colors.white}>
                {c.unread_count > 99 ? '99+' : c.unread_count}
              </Text>
            </View>
          ) : null}
        </View>
        <Text variant="caption" muted>
          {isGroup ? t('chat.cohortChat') : t('chat.direct')}
        </Text>
      </View>
    </Pressable>
  );
}
