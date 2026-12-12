/**
 * AI tutor (design v2, mobile-06; F-060 Islamic teacher in both apps, F-037 Arabic roleplay in Lisan Pro).
 * Behind the `ai_tutor` flag (off by default); with the flag off this route goes Home. Talks to /api/v1/ai, which
 * refuses child accounts and runs every message through the F-093 moderation pipeline (docs/research/43).
 * Every AI message carries the AI avatar and the banner; refusal texts come from the server, never the model.
 */
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Redirect, router, Stack } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Alert, Platform, Pressable, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import type { AiChatMessage, AiConversationDetail, AiMode } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { AiBanner, AiTutorView, type AiMessage } from '@/components/AiTutorParts';
import { FeatureGate } from '@/components/FeatureGate';
import { V2Screen } from '@/components/V2Screen';
import { useTheme } from '@/theme';
import { Button, Card, Chip, IconButton, Text } from '@/ui';

/** F-093: never for a child account, and only while the ai_tutor server flag is on for this app. */
export default function GuardedAiTutor() {
  const { user } = useAuth();
  if (user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="ai_tutor" fallback="/">
      <AiTutorScreen />
    </FeatureGate>
  );
}

function confirmDelete(title: string, message: string, label: string, cancel: string): Promise<boolean> {
  if (Platform.OS === 'web') return Promise.resolve(window.confirm(message));
  return new Promise((resolve) =>
    Alert.alert(title, message, [
      { text: cancel, style: 'cancel', onPress: () => resolve(false) },
      { text: label, style: 'destructive', onPress: () => resolve(true) },
    ]),
  );
}

function AiTutorScreen() {
  const [openId, setOpenId] = useState<number | null>(null);
  return openId ? <Conversation id={openId} onBack={() => setOpenId(null)} /> : <AiHome onOpen={setOpenId} />;
}

/** Start a conversation (mode and scenario) or open and delete earlier ones. */
function AiHome({ onOpen }: { onOpen: (id: number) => void }) {
  const { t } = useTranslation();
  const qc = useQueryClient();
  const options = useQuery({ queryKey: ['ai-options'], queryFn: Api.aiOptions });
  const conversations = useQuery({ queryKey: ['ai-conversations'], queryFn: Api.aiConversations });
  const [error, setError] = useState<string | null>(null);

  const start = useMutation({
    mutationFn: ({ mode, scenario }: { mode: AiMode; scenario?: string }) => Api.aiStart(mode, scenario),
    onSuccess: async (conversation) => {
      await qc.invalidateQueries({ queryKey: ['ai-conversations'] });
      onOpen(conversation.id);
    },
    onError: (e) => setError(e instanceof ApiError && !e.isNetwork ? e.message : t('common.errorBody')),
  });

  const remove = async (id: number) => {
    if (!(await confirmDelete(t('ai.delete'), t('ai.deleteConfirm'), t('ai.delete'), t('common.cancel')))) return;
    await Api.aiDelete(id);
    await qc.invalidateQueries({ queryKey: ['ai-conversations'] });
  };

  const modes = options.data?.modes ?? [];
  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('ai.title') }} />
      <Text role="heading" variant="h2">{t('ai.title')}</Text>
      <Text tone="muted">{t('ai.intro')}</Text>
      <AiBanner />
      {error ? <Text role="alert" weight="semibold">{error}</Text> : null}

      {modes.includes('islamic') ? (
        <Card style={{ gap: 8 }} testID="ai-start-islamic">
          <Text weight="semibold">{t('ai.islamic')}</Text>
          <Text variant="sm" tone="muted">{t('ai.islamicBody')}</Text>
          <Button label={t('ai.start')} variant="gold" loading={start.isPending && start.variables?.mode === 'islamic'} onPress={() => start.mutate({ mode: 'islamic' })} full />
        </Card>
      ) : null}
      {modes.includes('arabic') ? (
        <Card style={{ gap: 8 }} testID="ai-start-arabic">
          <Text weight="semibold">{t('ai.arabic')}</Text>
          <Text variant="sm" tone="muted">{t('ai.arabicBody')}</Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
            {(options.data?.scenarios ?? []).map((s) => (
              <Chip key={s.key} label={s.title} tone="teal" onPress={() => start.mutate({ mode: 'arabic', scenario: s.key })} />
            ))}
          </View>
        </Card>
      ) : null}

      <Text role="heading" weight="semibold">{t('ai.conversations')}</Text>
      {(conversations.data ?? []).length === 0 ? <Text tone="muted">{t('ai.none')}</Text> : null}
      {(conversations.data ?? []).map((c) => (
        <Card key={c.id} style={{ flexDirection: 'row', alignItems: 'center', gap: 10 }}>
          <Pressable role="button" accessibilityLabel={c.title} onPress={() => onOpen(c.id)} style={{ flex: 1, minHeight: 44, justifyContent: 'center' }}>
            <Text weight="medium" numberOfLines={1}>{c.title}</Text>
            <Text variant="sm" tone="muted">{c.mode === 'arabic' ? t('ai.arabic') : t('ai.islamic')}</Text>
          </Pressable>
          <IconButton icon="x" label={`${t('ai.delete')} ${c.title}`} onPress={() => remove(c.id)} />
        </Card>
      ))}
    </V2Screen>
  );
}

/** Extra lines under an AI answer: hint, fiqh notice, numbered sources, "ask a scholar", report. */
function AnswerExtra({ m, onReport, reported, onAsk }: { m: AiChatMessage; onReport: () => void; reported: boolean; onAsk?: (title: string) => void }) {
  const { t } = useTranslation();
  const c = useTheme();
  return (
    <View style={{ gap: 6, marginTop: 6 }}>
      {m.hint ? (
        <Text variant="sm" tone="muted">
          {t('ai.hint')}: {m.hint}
        </Text>
      ) : null}
      {m.notice ? (
        <Text variant="sm" style={{ backgroundColor: c.goldT, borderRadius: 10, padding: 8 }}>
          {m.notice}
        </Text>
      ) : null}
      {m.citations.length > 0 ? (
        <View style={{ gap: 2, borderTopWidth: 1, borderTopColor: c.line, paddingTop: 6 }} testID="ai-citations">
          <Text variant="sm" weight="semibold">{t('ai.sources')}</Text>
          {m.citations.map((s) => (
            <Text key={s.n} variant="sm">
              [{s.n}] {s.title}
              {s.source ? ` · ${s.source}` : ''}
              {s.reference ? ` ${s.reference}` : ''}
            </Text>
          ))}
        </View>
      ) : null}
      {/* What the tutor can explain (approved titles). On the latest reply only, each one asks about it. */}
      {m.status === 'info' && m.topics.length === 0 ? <Text variant="sm" tone="muted">{t('ai.noTopics')}</Text> : null}
      {m.topics.length > 0 && onAsk ? (
        <View style={{ gap: 6, borderTopWidth: 1, borderTopColor: c.line, paddingTop: 6 }} testID="ai-topics">
          <Text variant="sm" weight="semibold">{t('ai.topicsIntro')}</Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6 }}>
            {m.topics.map((topic) => (
              <Chip key={topic.content_item_id} label={topic.title} tone="teal" onPress={() => onAsk(topic.title)} />
            ))}
          </View>
        </View>
      ) : null}
      {m.reason === 'personal_ruling' || m.reason === 'no_sources' ? (
        m.ask_scholar ? (
          <Chip label={t('ai.askScholar')} tone="teal" onPress={() => router.push('/ask-a-scholar')} />
        ) : (
          <Text variant="sm" tone="muted">{t('ai.askScholarOffline')}</Text>
        )
      ) : null}
      {m.can_report ? (
        reported ? (
          <Text variant="sm" tone="muted">{t('ai.reported')}</Text>
        ) : (
          <Pressable role="button" onPress={onReport} style={{ minHeight: 32, justifyContent: 'center' }}>
            <Text variant="sm" tone="muted" style={{ textDecorationLine: 'underline' }}>{t('ai.report')}</Text>
          </Pressable>
        )
      ) : null}
    </View>
  );
}

function Conversation({ id, onBack }: { id: number; onBack: () => void }) {
  const { t } = useTranslation();
  const c = useTheme();
  const qc = useQueryClient();
  const key = ['ai-conversation', id];
  // Replies are written by a queued job on the server: poll every 2.5 s while one is pending.
  const conversation = useQuery({
    queryKey: key,
    queryFn: () => Api.aiConversation(id),
    refetchInterval: (query) => (query.state.data?.waiting ? 2500 : false),
  });
  const [text, setText] = useState('');
  const [sending, setSending] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [reported, setReported] = useState<number[]>([]);

  const send = async (override?: string) => {
    const body = (override ?? text).trim();
    if (body.length < 2 || sending) return;
    setSending(true);
    setError(null);
    try {
      const res = await Api.aiSend(id, body);
      setText('');
      qc.setQueryData<AiConversationDetail>(key, (old) => (old ? { ...old, waiting: res.reply.pending, messages: [...old.messages, res.message, res.reply] } : old));
      await qc.invalidateQueries({ queryKey: ['ai-conversations'] });
    } catch (e) {
      setError(e instanceof ApiError && e.status === 429 ? t('ai.rateLimited') : e instanceof ApiError && !e.isNetwork ? (e.field('text') ?? e.message) : t('common.errorBody'));
    } finally {
      setSending(false);
    }
  };

  const report = async (messageId: number) => {
    try {
      await Api.aiReport(messageId);
      setReported((r) => [...r, messageId]);
    } catch {
      setError(t('common.errorBody'));
    }
  };

  const remove = async () => {
    if (!(await confirmDelete(t('ai.delete'), t('ai.deleteConfirm'), t('ai.delete'), t('common.cancel')))) return;
    await Api.aiDelete(id);
    await qc.invalidateQueries({ queryKey: ['ai-conversations'] });
    onBack();
  };

  const data = conversation.data;
  const arabicMode = data?.mode === 'arabic';
  const lastId = data?.messages[data.messages.length - 1]?.id;
  const messages: AiMessage[] = (data?.messages ?? []).map((m) =>
    m.is_ai
      ? {
          id: m.id,
          from: 'ai',
          text: m.pending ? t('ai.thinking') : (m.text ?? ''),
          translation: m.translation ?? undefined,
          arabic: arabicMode && m.status === 'answered',
          extra: (
            <AnswerExtra
              m={m}
              reported={reported.includes(m.id)}
              onReport={() => report(m.id)}
              onAsk={m.id === lastId && !data?.waiting && !sending ? (title) => send(t('ai.askAbout', { title })) : undefined}
            />
          ),
        }
      : {
          id: m.id,
          from: 'me',
          text: m.text ?? t('ai.messageBlocked'),
          arabic: arabicMode && m.text !== null,
          extra: m.personal_data_removed ? <Text variant="sm">{t('ai.personalDataRemoved')}</Text> : undefined,
        },
  );

  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.paper, paddingHorizontal: 20, paddingTop: 12 }}>
      <Stack.Screen options={{ headerShown: false }} />
      <AiTutorView
        title={data?.title}
        subtitle={arabicMode ? t('ai.arabic') : t('ai.islamic')}
        banner={t('ai.voiceLater')}
        messages={messages}
        available
        onBack={onBack}
        headerRight={<IconButton icon="x" label={t('ai.delete')} onPress={remove} />}
        empty={<Text tone="muted" align="center">{arabicMode ? t('ai.emptyArabic') : t('ai.emptyIslamic')}</Text>}
        footer={error ? <Text role="alert" weight="semibold">{error}</Text> : null}
        value={text}
        onChangeText={setText}
        onSend={() => send()}
        sending={sending || !!data?.waiting}
        placeholder={arabicMode ? t('ai.placeholderArabic') : t('ai.placeholderIslamic')}
      />
    </SafeAreaView>
  );
}
