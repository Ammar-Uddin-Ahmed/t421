import { useQueryClient } from '@tanstack/react-query';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { ActivityIndicator, FlatList, KeyboardAvoidingView, Platform, Pressable, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import { qk, useConversations } from '@/api/hooks';
import { useKeyboardInset } from '@/hooks/useKeyboardInset';
import type { Message } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { Icon } from '@/components/Icon';
import { Pill } from '@/components/primitives';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { useDirection } from '@/i18n';
import { CHAT_POLL_MS, REALTIME } from '@/lib/config';
import { timeOnly } from '@/lib/format';
import { subscribeToConversation } from '@/lib/realtime';
import { space, textStyle, useTheme } from '@/theme';

type UiMessage = Message & { pending?: boolean; failed?: boolean };

const PAGE = 50;

function mergeMessages(current: UiMessage[], incoming: UiMessage[]): UiMessage[] {
  const map = new Map<number, UiMessage>();
  current.forEach((m) => map.set(m.id, m));
  incoming.forEach((m) => map.set(m.id, m));
  // Temp (negative id) messages stay at the end, in send order.
  return Array.from(map.values()).sort((a, b) => {
    if (a.id < 0 && b.id < 0) return b.id - a.id;
    if (a.id < 0) return 1;
    if (b.id < 0) return -1;
    return a.id - b.id;
  });
}

export default function ConversationScreen() {
  const colors = useTheme();
  const { t } = useTranslation();
  const keyboardInset = useKeyboardInset();
  const { isArabic, isRTL } = useDirection();
  const { user } = useAuth();
  const qc = useQueryClient();
  const params = useLocalSearchParams<{ id: string; title?: string }>();
  const conversationId = Number(params.id);

  const conversations = useConversations();
  const cached = conversations.data?.find((c) => c.id === conversationId);
  const title = params.title || cached?.title || t('chat.title');
  const isGroup = cached?.type === 'cohort';

  const [messages, setMessages] = useState<UiMessage[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<unknown>(null);
  const [hasMore, setHasMore] = useState(false);
  const [loadingOlder, setLoadingOlder] = useState(false);
  const [draft, setDraft] = useState('');
  const [live, setLive] = useState(false);
  const tempId = useRef(-1);
  const messagesRef = useRef<UiMessage[]>([]);
  useEffect(() => {
    messagesRef.current = messages;
  }, [messages]);

  const lastServerId = () => messagesRef.current.filter((m) => m.id > 0).reduce((max, m) => Math.max(max, m.id), 0);

  const markRead = useCallback(() => {
    Api.markRead(conversationId)
      .then(() => qc.invalidateQueries({ queryKey: qk.conversations() }))
      .catch(() => {});
  }, [conversationId, qc]);

  const [reloadKey, setReloadKey] = useState(0);
  useEffect(() => {
    let cancelled = false;
    Api.messages(conversationId)
      .then((list) => {
        if (cancelled) return;
        setMessages(list);
        setHasMore(list.length >= PAGE);
        setError(null);
        markRead();
      })
      .catch((e) => {
        if (!cancelled) setError(e);
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => {
      cancelled = true;
    };
  }, [conversationId, markRead, reloadKey]);

  const retryInitial = () => {
    setLoading(true);
    setError(null);
    setReloadKey((k) => k + 1);
  };

  // Polling fallback: always on, even when real-time is connected.
  useEffect(() => {
    if (loading || error) return;
    const id = setInterval(async () => {
      try {
        const after = lastServerId();
        const fresh = await Api.messages(conversationId, after ? { after_id: after } : {});
        if (fresh.length) {
          setMessages((cur) => mergeMessages(cur, fresh));
          if (fresh.some((m) => !m.is_mine)) markRead();
        }
      } catch {
        // ignore; next tick retries
      }
    }, CHAT_POLL_MS);
    return () => clearInterval(id);
  }, [conversationId, loading, error, markRead]);

  // Optional real-time (Reverb). Polling covers us if this never connects.
  useEffect(() => {
    if (!REALTIME.enabled) return;
    return subscribeToConversation(
      conversationId,
      (m) => {
        const msg: UiMessage = { ...m, is_mine: m.user.id === user?.id };
        setMessages((cur) => mergeMessages(cur, [msg]));
        if (!msg.is_mine) markRead();
      },
      setLive,
    );
  }, [conversationId, user?.id, markRead]);

  const loadOlder = async () => {
    if (!hasMore || loadingOlder) return;
    const oldest = messagesRef.current.find((m) => m.id > 0)?.id;
    if (!oldest) return;
    setLoadingOlder(true);
    try {
      const older = await Api.messages(conversationId, { before_id: oldest });
      setMessages((cur) => mergeMessages(cur, older));
      setHasMore(older.length >= PAGE);
    } catch {
      // keep hasMore; user can scroll again
    } finally {
      setLoadingOlder(false);
    }
  };

  const send = async (body: string, retryOf?: number) => {
    const text = body.trim();
    if (!text) return;
    const temp: UiMessage = {
      id: retryOf ?? tempId.current--,
      conversation_id: conversationId,
      body: text,
      created_at: new Date().toISOString(),
      is_mine: true,
      user: { id: user?.id ?? 0, name: user?.name ?? '', role: user?.role ?? 'student' },
      pending: true,
    };
    setMessages((cur) => mergeMessages(cur, [temp]));
    if (!retryOf) setDraft('');
    try {
      const saved = await Api.sendMessage(conversationId, text);
      setMessages((cur) => mergeMessages(cur.filter((m) => m.id !== temp.id), [saved]));
      void qc.invalidateQueries({ queryKey: qk.conversations() });
    } catch {
      setMessages((cur) => cur.map((m) => (m.id === temp.id ? { ...m, pending: false, failed: true } : m)));
    }
  };

  const inverted = useMemo(() => [...messages].reverse(), [messages]);

  return (
    <SafeAreaView edges={['bottom']} style={{ flex: 1, backgroundColor: colors.bg }}>
      <Stack.Screen
        options={{
          title,
          headerRight: live
            ? () => <Pill label={t('chat.realtime')} icon="radio-button-on" color={colors.success} background={colors.successTint} />
            : undefined,
        }}
      />
      <KeyboardAvoidingView style={{ flex: 1, paddingBottom: keyboardInset }} behavior={Platform.OS === 'ios' ? 'padding' : undefined} keyboardVerticalOffset={Platform.OS === 'ios' ? 96 : 0}>
        {loading ? (
          <LoadingState style={{ flex: 1 }} />
        ) : error ? (
          <ErrorState error={error} onRetry={retryInitial} />
        ) : inverted.length === 0 ? (
          // Rendered outside the inverted list: a flipped list mirrors its empty component on Android.
          <View style={{ flex: 1, justifyContent: 'center' }}>
            <EmptyState icon="chatbubbles-outline" title={t('chat.noMessages')} />
          </View>
        ) : (
          <FlatList
            data={inverted}
            inverted
            keyExtractor={(m) => String(m.id)}
            contentContainerStyle={{ padding: space.md, gap: space.xs, flexGrow: 1 }}
            onEndReached={loadOlder}
            onEndReachedThreshold={0.2}
            ListFooterComponent={loadingOlder ? <ActivityIndicator color={colors.brand} style={{ marginVertical: space.sm }} /> : undefined}
            renderItem={({ item, index }) => {
              const older = inverted[index + 1];
              const showName = isGroup && !item.is_mine && (!older || older.user.id !== item.user.id);
              return <Bubble message={item} showName={showName || (!item.is_mine && item.user.role === 'tutor' && (!older || older.user.id !== item.user.id))} onRetry={() => send(item.body, item.id)} />;
            }}
          />
        )}

        {/* Composer */}
        <View style={{ flexDirection: 'row', alignItems: 'flex-end', gap: space.xs, paddingHorizontal: 14, paddingVertical: 10, backgroundColor: colors.bg, borderTopWidth: 1, borderTopColor: colors.line }}>
          <TextInput
            value={draft}
            onChangeText={setDraft}
            placeholder={t('chat.placeholder')}
            placeholderTextColor={colors.subtle}
            multiline
            maxLength={4000}
            accessibilityLabel={t('chat.placeholder')}
            style={[
              textStyle('body', 'regular', isArabic),
              {
                flex: 1,
                maxHeight: 120,
                minHeight: 46,
                paddingHorizontal: space.md,
                paddingTop: 10,
                paddingBottom: 10,
                borderRadius: 23,
                backgroundColor: colors.surface,
                borderWidth: 1,
                borderColor: colors.line,
                color: colors.text,
                textAlign: isRTL ? 'right' : 'left',
              },
            ]}
          />
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={t('chat.send')}
            disabled={!draft.trim()}
            onPress={() => send(draft)}
            style={({ pressed }) => ({
              width: 46,
              height: 46,
              borderRadius: 23,
              backgroundColor: draft.trim() ? colors.btn : colors.line,
              alignItems: 'center',
              justifyContent: 'center',
              opacity: pressed ? 0.85 : 1,
            })}>
            <Icon name="send" size={18} color={colors.onBrand} directional />
          </Pressable>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

function Bubble({ message: m, showName, onRetry }: { message: UiMessage; showName: boolean; onRetry: () => void }) {
  const colors = useTheme();
  const { t } = useTranslation();
  const mine = m.is_mine;
  const isTutor = m.user.role === 'tutor';
  return (
    <View style={{ alignItems: mine ? 'flex-end' : 'flex-start', marginTop: showName ? space.xs : 0 }}>
      {showName ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6, marginBottom: 2, paddingHorizontal: 4 }}>
          <Text variant="caption" weight="semibold" color={colors.muted}>
            {m.user.name}
          </Text>
          {isTutor ? <Pill label={t('common.tutor')} color={colors.onBrand} background={colors.btn} /> : null}
        </View>
      ) : null}
      <Pressable
        disabled={!m.failed}
        onPress={onRetry}
        style={{
          maxWidth: '82%',
          paddingHorizontal: 14,
          paddingVertical: 10,
          borderRadius: 20,
          borderBottomEndRadius: mine ? 6 : 20,
          borderBottomStartRadius: mine ? 20 : 6,
          backgroundColor: mine ? colors.btn : isTutor ? colors.brandSoft : colors.surface,
          borderWidth: mine ? 0 : 1,
          borderColor: isTutor ? colors.brandSoft : colors.line,
          opacity: m.pending ? 0.7 : 1,
        }}>
        <Text color={mine ? colors.onBrand : colors.text}>{m.body}</Text>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4, alignSelf: 'flex-end', marginTop: 2 }}>
          <Text variant="caption" color={mine ? 'rgba(255,255,255,0.75)' : colors.subtle}>
            {timeOnly(m.created_at)}
          </Text>
          {mine ? <Icon name={m.pending ? 'time-outline' : m.failed ? 'alert-circle-outline' : 'checkmark'} size={12} color="rgba(255,255,255,0.85)" /> : null}
        </View>
      </Pressable>
      {m.failed ? (
        <Text variant="caption" color={colors.danger} style={{ marginTop: 2 }}>
          {t('chat.sendFailed')}
        </Text>
      ) : null}
    </View>
  );
}
