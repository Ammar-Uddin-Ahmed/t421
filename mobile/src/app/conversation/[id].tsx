import { useQueryClient } from '@tanstack/react-query';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { ActivityIndicator, FlatList, KeyboardAvoidingView, Platform, Pressable, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { Api } from '@/api/endpoints';
import { qk, useConversations } from '@/api/hooks';
import { useKeyboardInset } from '@/hooks/useKeyboardInset';
import { useAuth } from '@/auth/AuthProvider';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { useDirection } from '@/i18n';
import { CHAT_POLL_MS, REALTIME } from '@/lib/config';
import { subscribeToConversation } from '@/lib/realtime';
import { space, useTheme } from '@/theme';
import { Bubble, type UiMessage } from '@/components/ChatParts';
import { MessageActions } from '@/components/MessageActions';
import { Button, Chip, Icon } from '@/ui';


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
  const keyboard = useKeyboardInset();
  const { isRTL } = useDirection();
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
  const [acting, setActing] = useState<UiMessage | null>(null);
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
    <SafeAreaView edges={['bottom']} style={{ flex: 1, backgroundColor: colors.paper }}>
      <Stack.Screen
        options={{
          title,
          headerRight: live
            ? () => <Chip label={t('chat.realtime')} tone="ok" icon="check" />
            : undefined,
        }}
      />
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined} keyboardVerticalOffset={Platform.OS === 'ios' ? 96 : 0}>
        <View onLayout={keyboard.onLayout} style={{ flex: 1, paddingBottom: keyboard.inset }}>
        {loading ? (
          <LoadingState style={{ flex: 1 }} />
        ) : error ? (
          <ErrorState error={error} onRetry={retryInitial} />
        ) : inverted.length === 0 ? (
          // Rendered outside the inverted list: a flipped list mirrors its empty component on Android.
          <View style={{ flex: 1, justifyContent: 'center' }}>
            <EmptyState icon="chat-round" title={t('chat.noMessages')} />
          </View>
        ) : (
          <FlatList
            data={inverted}
            inverted
            keyExtractor={(m) => String(m.id)}
            contentContainerStyle={{ padding: space.md, gap: space.xs, flexGrow: 1 }}
            onEndReached={loadOlder}
            onEndReachedThreshold={0.2}
            ListFooterComponent={loadingOlder ? <ActivityIndicator color={colors.teal} style={{ marginVertical: space.sm }} /> : hasMore ? <View style={{ alignItems: 'center', marginVertical: space.sm }}><Button label={t('chat.loadOlder')} variant="quiet" size="sm" onPress={loadOlder} /></View> : undefined}
            renderItem={({ item, index }) => {
              const older = inverted[index + 1];
              const showName = isGroup && !item.is_mine && (!older || older.user.id !== item.user.id);
              const bubble = <Bubble message={item} showName={showName || (!item.is_mine && item.user.role === 'tutor' && (!older || older.user.id !== item.user.id))} onRetry={() => send(item.body, item.id)} />;
              if (item.is_mine || item.id < 0) return bubble;
              // F-101: long-press (or the screen-reader action) opens report / block for someone else's message.
              return (
                <Pressable
                  onLongPress={() => setActing(item)}
                  accessibilityActions={[{ name: 'report', label: t('chat.reportAction') }]}
                  onAccessibilityAction={(e) => e.nativeEvent.actionName === 'report' && setActing(item)}>
                  {bubble}
                </Pressable>
              );
            }}
          />
        )}

        {/* Composer (v2 board M06): 56px field at radius 18 and a gold send button with dark ink and a 3px base */}
        <View style={{ flexDirection: 'row', alignItems: 'flex-end', gap: space.xs, paddingHorizontal: 14, paddingVertical: 10, backgroundColor: colors.paper, borderTopWidth: 1, borderTopColor: colors.line }}>
          <TextInput
            value={draft}
            onChangeText={setDraft}
            placeholder={t('chat.placeholder')}
            placeholderTextColor={colors.ink2}
            multiline
            maxLength={4000}
            accessibilityLabel={t('chat.placeholder')}
            style={{
              flex: 1,
              maxHeight: 120,
              minHeight: 56,
              paddingHorizontal: 16,
              paddingVertical: 16,
              fontSize: 15,
              borderRadius: 18,
              backgroundColor: colors.card,
              borderWidth: 1.5,
              borderColor: colors.line2,
              color: colors.ink,
              textAlign: isRTL ? 'right' : 'left',
            }}
          />
          <Pressable
            role="button"
            accessibilityLabel={t('chat.send')}
            disabled={!draft.trim()}
            onPress={() => send(draft)}
            style={({ pressed }) => ({
              width: 56,
              height: 56,
              borderRadius: 18,
              backgroundColor: draft.trim() ? colors.gold : colors.line2,
              boxShadow: draft.trim() ? `0px 3px 0px ${colors.goldD}` : undefined,
              alignItems: 'center',
              justifyContent: 'center',
              opacity: pressed ? 0.85 : 1,
            })}>
            <Icon name="send" size={22} color={draft.trim() ? colors.inkSurface : colors.ink2} />
          </Pressable>
        </View>
        </View>
      </KeyboardAvoidingView>
      <MessageActions message={acting} onClose={() => setActing(null)} onBlocked={(id) => setMessages((all) => all.filter((m) => m.user.id !== id))} />
    </SafeAreaView>
  );
}
