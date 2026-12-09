import type { ReactNode } from 'react';
import { ActivityIndicator, RefreshControl, ScrollView, View, type StyleProp, type ViewStyle } from 'react-native';
import { SafeAreaView, type Edge } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { Button, Card, IconTile, Text, type IconName, AmbientBackground } from '@/ui';
import { useTopInset } from '@/hooks/useTopInset';
import { useTheme } from '@/theme';

/** v2 page shell: paper background, real safe-area insets, 20px side padding, optional pull to refresh. */
export function V2Screen({
  children,
  scroll = true,
  refreshing = false,
  onRefresh,
  edges = ['top'],
  footer,
  gap = 16,
  contentStyle,
}: {
  children: ReactNode;
  scroll?: boolean;
  refreshing?: boolean;
  onRefresh?: () => void;
  edges?: Edge[];
  footer?: ReactNode;
  gap?: number;
  contentStyle?: StyleProp<ViewStyle>;
}) {
  const c = useTheme();
  const topInset = useTopInset();
  return (
    <SafeAreaView edges={edges.filter((e) => e !== 'top')} style={{ flex: 1, backgroundColor: c.paper }}>
      <AmbientBackground />
      {edges.includes('top') ? <View style={{ height: topInset }} /> : null}
      {scroll ? (
        <ScrollView
          contentContainerStyle={[{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32, gap }, contentStyle]}
          keyboardShouldPersistTaps="handled"
          refreshControl={onRefresh ? <RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={c.teal} colors={[c.teal]} /> : undefined}>
          {children}
        </ScrollView>
      ) : (
        <View style={[{ flex: 1, paddingHorizontal: 20, paddingTop: 12, gap }, contentStyle]}>{children}</View>
      )}
      {footer}
    </SafeAreaView>
  );
}

export function V2Loading({ padded = true }: { padded?: boolean }) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View accessibilityLabel={t('common.loading')} style={{ paddingVertical: padded ? 32 : 0, alignItems: 'center' }}>
      <ActivityIndicator color={c.teal} size="large" />
    </View>
  );
}

export function V2Empty({
  icon = 'book',
  title,
  body,
  action,
  onAction,
  tone = 'teal',
}: {
  icon?: IconName;
  title: string;
  body?: string;
  action?: string;
  onAction?: () => void;
  tone?: 'teal' | 'bad';
}) {
  return (
    <View style={{ alignItems: 'center', gap: 10, paddingVertical: 20, paddingHorizontal: 8 }}>
      <IconTile icon={icon} tone={tone} size={56} />
      <Text weight="semibold" align="center">
        {title}
      </Text>
      {body ? (
        <Text variant="sm" tone="muted" align="center">
          {body}
        </Text>
      ) : null}
      {action ? (
        <View style={{ alignSelf: 'center', alignItems: 'center' }}>
          <Button label={action} onPress={onAction} variant="quiet" size="sm" />
        </View>
      ) : null}
    </View>
  );
}

export function V2Error({ error, onRetry }: { error?: unknown; onRetry?: () => void }) {
  const { t } = useTranslation();
  const network = error instanceof ApiError && error.isNetwork;
  return (
    <Card>
      <V2Empty
        icon="info"
        tone="bad"
        title={t('common.errorTitle')}
        body={network ? t('common.networkError') : t('common.errorBody')}
        action={onRetry ? t('common.retry') : undefined}
        onAction={onRetry}
      />
    </Card>
  );
}

/** Section title row: h3 on the start side, an optional link-style action on the end side. */
export function SectionTitle({ title, action, onAction }: { title: string; action?: string; onAction?: () => void }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', minHeight: 44 }}>
      <Text variant="h3" accessibilityRole="header">
        {title}
      </Text>
      {action ? <Button label={action} variant="link" size="sm" onPress={onAction} /> : null}
    </View>
  );
}
