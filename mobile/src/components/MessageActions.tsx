import { useState } from 'react';
import { Modal, Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Api } from '@/api/endpoints';
import type { Message } from '@/api/types';
import { useReducedMotion } from '@/hooks/useReducedMotion';
import { space, useTheme } from '@/theme';
import { Text } from '@/ui';

export const REPORT_REASONS = ['inappropriate', 'bullying', 'contact_request', 'spam', 'other'] as const;
export type ReportReason = (typeof REPORT_REASONS)[number];

/**
 * F-101: report a message or block its sender. Opened by long-press on someone else's message, or by the "Report"
 * accessibility action (screen readers). Reports go to the admin moderation queue; blocking hides that person's
 * messages and stops direct messages both ways.
 */
export function MessageActions({ message, onClose, onBlocked }: { message: Message | null; onClose: () => void; onBlocked: (userId: number) => void }) {
  const { t } = useTranslation();
  const c = useTheme();
  const reduceMotion = useReducedMotion();
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState<string | null>(null);

  const close = () => {
    setNotice(null);
    onClose();
  };

  const run = async (action: () => Promise<unknown>, done: string) => {
    setBusy(true);
    try {
      await action();
      setNotice(done);
    } catch (e) {
      setNotice(e instanceof ApiError && !e.isNetwork ? e.message : t('common.errorBody'));
    } finally {
      setBusy(false);
    }
  };

  const row = (label: string, onPress: () => void, danger = false) => (
    <Pressable
      key={label}
      role="button"
      disabled={busy}
      onPress={onPress}
      style={({ pressed }) => ({ minHeight: 48, justifyContent: 'center', paddingHorizontal: space.md, borderRadius: 14, backgroundColor: pressed ? c.surface2 : 'transparent' })}>
      <Text weight={danger ? 'semibold' : 'regular'} color={danger ? c.danger : undefined}>
        {label}
      </Text>
    </Pressable>
  );

  return (
    <Modal visible={!!message} transparent animationType={reduceMotion ? 'none' : 'fade'} onRequestClose={close}>
      <Pressable accessibilityLabel={t('common.close')} onPress={close} style={{ flex: 1, backgroundColor: 'rgba(0,0,0,0.35)', justifyContent: 'flex-end' }}>
        <Pressable onPress={() => {}} style={{ backgroundColor: c.card, borderTopLeftRadius: 24, borderTopRightRadius: 24, padding: space.md, gap: 4 }}>
          {notice ? (
            <>
              <Text role="alert" weight="semibold" style={{ padding: space.md }}>
                {notice}
              </Text>
              {row(t('common.close'), close)}
            </>
          ) : message ? (
            <>
              <Text variant="cap" tone="muted" style={{ paddingHorizontal: space.md, paddingTop: space.xs }}>
                {t('chat.reportTitle')}
              </Text>
              {REPORT_REASONS.map((reason) => row(t(`chat.reason.${reason}`), () => run(() => Api.reportMessage(message.id, reason), t('chat.reported'))))}
              <View style={{ height: 1, backgroundColor: c.line, marginVertical: 4 }} />
              {row(
                t('chat.block', { name: message.user.name }),
                () =>
                  run(async () => {
                    await Api.blockUser(message.user.id);
                    onBlocked(message.user.id);
                  }, t('chat.blocked')),
                true,
              )}
              {row(t('common.cancel'), close)}
            </>
          ) : null}
        </Pressable>
      </Pressable>
    </Modal>
  );
}
