/**
 * AI tutor layout parts (design v2, mobile-06). Props-driven: ai-tutor.tsx passes real data from /api/v1/ai.
 * AI is always labelled: the banner at the top and the AI avatar on every AI message (ChatBubble `ai`).
 * Nothing here invents replies; replies and refusal texts come from the server.
 */
import type { ReactNode } from 'react';
import { ActivityIndicator, Pressable, ScrollView, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useDirection } from '@/i18n';
import { useTheme } from '@/theme';
import { ChatBubble, Chip, Icon, IconButton, IconTile, Text } from '@/ui';

export type AiMessage = {
  id: string | number;
  from: 'ai' | 'me';
  /** The Arabic line. */
  text: string;
  translation?: string;
  /** Clarity score for a learner message, 0 to 100. Only pass a real score. */
  clarity?: number;
  /** Arabic styling (roleplay lines). Defaults to true; false for Islamic-teacher answers in the app language. */
  arabic?: boolean;
  /** Extra content under the text: sources, notices, "ask a scholar", report. */
  extra?: ReactNode;
};

/** Indigo banner: replies come from an AI, not a person. Required whenever the AI tutor is shown. */
export function AiBanner({ note }: { note?: string }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View accessible accessibilityRole="text" style={{ flexDirection: 'row', alignItems: 'flex-start', gap: 10, backgroundColor: c.indT, borderRadius: 16, paddingVertical: 10, paddingHorizontal: 14 }}>
      <Icon name="info" size={20} color={c.indX} />
      <Text variant="sm" tone="ind" style={{ flex: 1 }}>
        {note ? `${t('ai.banner')} ${note}` : t('ai.banner')}
      </Text>
    </View>
  );
}

/** Messages as bubbles. Every AI message carries the AI avatar. */
export function AiMessageList({ messages }: { messages: AiMessage[] }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View style={{ gap: 12 }}>
      {messages.map((m) => {
        const me = m.from === 'me';
        return (
          <ChatBubble
            key={m.id}
            side={me ? 'out' : 'in'}
            ai={!me}
            aiLabel={t('ai.avatarLabel')}
            arabic={m.arabic ?? true}
            text={m.text}
            translation={m.translation}
            meta={
              <>
                {me && m.clarity != null ? (
                  <Text variant="sm" weight="semibold" color={c.onBrand}>
                    {t('ai.clear', { percent: m.clarity })}
                  </Text>
                ) : null}
                {m.extra}
              </>
            }
          />
        );
      })}
    </View>
  );
}

/** Reply chips: suggested replies (Arabic, teal), then Hint and Repeat slower. `disabled` greys them when there is no tutor. */
export function ReplyChips({ suggestions = [], onSuggestion, onHint, onSlower, disabled = false }: { suggestions?: string[]; onSuggestion?: (s: string) => void; onHint?: () => void; onSlower?: () => void; disabled?: boolean }) {
  const { t } = useTranslation();
  return (
    <View aria-disabled={disabled} style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8, opacity: disabled ? 0.5 : 1 }} pointerEvents={disabled ? 'none' : 'auto'}>
      {suggestions.map((s) => (
        <Chip key={s} label={s} tone="teal" onPress={() => onSuggestion?.(s)} />
      ))}
      <Chip label={t('ai.hint')} onPress={() => onHint?.()} />
      <Chip label={t('ai.repeatSlower')} onPress={() => onSlower?.()} />
    </View>
  );
}

/**
 * Input row: text field (56px, radius 18), a send button when `onSend` is given, and the gold mic button with its 3px
 * base when `onMic` is given (voice input waits for the speech-to-text service).
 */
export function ReplyInput({ value, onChangeText, onMic, onSend, sending = false, placeholder, disabled = false }: { value?: string; onChangeText?: (v: string) => void; onMic?: () => void; onSend?: () => void; sending?: boolean; placeholder?: string; disabled?: boolean }) {
  const c = useTheme();
  const { t } = useTranslation();
  const { isRTL } = useDirection();
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 10, opacity: disabled ? 0.5 : 1 }}>
      <TextInput
        value={value}
        onChangeText={onChangeText}
        editable={!disabled}
        accessibilityLabel={t('ai.replyLabel')}
        aria-disabled={disabled}
        placeholder={placeholder ?? t('ai.replyPlaceholder')}
        onSubmitEditing={disabled || sending ? undefined : onSend}
        returnKeyType={onSend ? 'send' : undefined}
        placeholderTextColor={c.ink2}
        textAlign={isRTL ? 'right' : 'left'}
        style={{ flex: 1, minHeight: 56, borderRadius: 18, borderWidth: 1.5, borderColor: c.line2, backgroundColor: c.card, paddingHorizontal: 16, color: c.ink, fontSize: 16 }}
      />
      {onSend ? (
        <Pressable
          onPress={disabled || sending ? undefined : onSend}
          role="button"
          accessibilityLabel={t('ai.send')}
          aria-disabled={disabled || sending}
          style={({ pressed }) => ({ width: 56, height: 56, borderRadius: 18, backgroundColor: c.teal, alignItems: 'center', justifyContent: 'center', opacity: pressed ? 0.85 : 1 })}>
          {sending ? <ActivityIndicator color={c.onBrand} /> : <Icon name="send" size={22} color={c.onBrand} />}
        </Pressable>
      ) : null}
      {onMic || !onSend ? (
        <Pressable
          onPress={disabled ? undefined : onMic}
          role="button"
          accessibilityLabel={t('ai.speakReply')}
          aria-disabled={disabled}
          style={({ pressed }) => ({ width: 56, height: 56, borderRadius: 18, backgroundColor: c.gold, alignItems: 'center', justifyContent: 'center', boxShadow: `0px 3px 0px ${c.goldD}`, opacity: pressed ? 0.85 : 1 })}>
          <Icon name="mic" size={24} color={c.inkSurface} />
        </Pressable>
      ) : null}
    </View>
  );
}

/** Honest state used while there is no AI backend. */
export function AiUnavailable() {
  const { t } = useTranslation();
  return (
    <View style={{ alignItems: 'center', gap: 10, paddingVertical: 28, paddingHorizontal: 8 }}>
      <IconTile icon="bulb" tone="ind" size={56} />
      <Text weight="semibold" align="center">
        {t('ai.unavailableTitle')}
      </Text>
      <Text variant="sm" tone="muted" align="center">
        {t('ai.unavailableBody')}
      </Text>
    </View>
  );
}

/**
 * Full chat layout. With `available` false it shows the unavailable state and a disabled composer. With `onSend` the
 * composer is live; `empty` is shown when the conversation has no messages yet.
 */
export function AiTutorView({
  title,
  subtitle,
  banner,
  messages,
  suggestions,
  available,
  onBack,
  onSend,
  sending,
  value,
  onChangeText,
  onSuggestion,
  placeholder,
  empty,
  headerRight,
  footer,
}: {
  title?: string;
  subtitle?: string;
  banner?: string;
  messages: AiMessage[];
  suggestions?: string[];
  available: boolean;
  onBack?: () => void;
  onSend?: () => void;
  sending?: boolean;
  value?: string;
  onChangeText?: (v: string) => void;
  onSuggestion?: (s: string) => void;
  placeholder?: string;
  empty?: ReactNode;
  headerRight?: ReactNode;
  footer?: ReactNode;
}) {
  const { t } = useTranslation();
  return (
    <View style={{ flex: 1, gap: 14 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 44 }}>
        {onBack ? <IconButton icon="back" label={t('common.back')} onPress={onBack} /> : null}
        <View style={{ flex: 1, alignItems: 'center' }}>
          <Text weight="semibold" role="heading" numberOfLines={1} style={{ fontSize: 16 }}>
            {title ?? t('ai.scenarioFallback')}
          </Text>
          {subtitle ? (
            <Text variant="sm" tone="muted" numberOfLines={1}>
              {subtitle}
            </Text>
          ) : null}
        </View>
        {headerRight ?? <Chip label={t('ai.title')} tone="ind" />}
      </View>
      <AiBanner note={banner} />
      <ScrollView style={{ flex: 1 }} contentContainerStyle={{ gap: 12, paddingBottom: 8 }}>
        {!available ? <AiUnavailable /> : messages.length === 0 ? empty ?? null : <AiMessageList messages={messages} />}
        {footer}
      </ScrollView>
      {suggestions && suggestions.length > 0 ? <ReplyChips suggestions={suggestions} onSuggestion={onSuggestion} disabled={!available || sending} /> : !onSend ? <ReplyChips disabled={!available} /> : null}
      <ReplyInput disabled={!available} onSend={onSend} sending={sending} value={value} onChangeText={onChangeText} placeholder={placeholder} />
    </View>
  );
}
