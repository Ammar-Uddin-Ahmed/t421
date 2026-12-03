import { ActivityIndicator, View, type StyleProp, type ViewStyle } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { space, useTheme } from '@/theme';
import { Button, Icon, Text, type IconName } from '@/ui';

export function LoadingState({ label, style }: { label?: string; style?: StyleProp<ViewStyle> }) {
  const c = useTheme();
  return (
    <View accessibilityRole="progressbar" accessibilityLabel={label} style={[{ paddingVertical: space.xxl, alignItems: 'center', justifyContent: 'center', gap: space.sm }, style]}>
      <ActivityIndicator color={c.teal} size="large" />
      {label ? (
        <Text tone="muted" align="center">
          {label}
        </Text>
      ) : null}
    </View>
  );
}

/** Older callers pass Ionicons names; these map to the v2 icon set. Unknown names fall back to `info`. */
const LEGACY_ICONS: Record<string, IconName> = {
  'sparkles-outline': 'star',
  'book-outline': 'book',
  'videocam-outline': 'video',
  'chatbubbles-outline': 'chat-round',
  'document-text-outline': 'file',
  'card-outline': 'card',
  'receipt-outline': 'receipt',
  'trophy-outline': 'trophy',
  'alert-circle-outline': 'info',
  'cloud-offline-outline': 'info',
};

export function EmptyState({
  icon = 'star',
  title,
  body,
  action,
  onAction,
  bad = false,
}: {
  /** A v2 icon name (or a legacy Ionicons name, mapped). */
  icon?: IconName | (string & {});
  title: string;
  body?: string;
  action?: string;
  onAction?: () => void;
  /** Error look: red tint with the icon, never colour alone (the title says what happened). */
  bad?: boolean;
  /** Ignored. Kept so older callers still compile. */
  tint?: string;
  iconColor?: string;
}) {
  const c = useTheme();
  const name = (LEGACY_ICONS[icon] ?? icon) as IconName;
  return (
    <View style={{ paddingVertical: space.xl, paddingHorizontal: space.lg, alignItems: 'center', gap: space.sm }}>
      <View style={{ width: 64, height: 64, borderRadius: 20, backgroundColor: bad ? c.badT : c.tealT, alignItems: 'center', justifyContent: 'center' }}>
        <Icon name={name} size={28} color={bad ? c.bad : c.tealX} />
      </View>
      <Text variant="h3" align="center">
        {title}
      </Text>
      {body ? (
        <Text variant="sm" tone="muted" align="center">
          {body}
        </Text>
      ) : null}
      {action ? (
        <View style={{ marginTop: space.xs }}>
          <Button label={action} onPress={onAction} variant="quiet" size="sm" press />
        </View>
      ) : null}
    </View>
  );
}

export function errorMessage(error: unknown, fallback: string, networkMsg: string): string {
  if (error instanceof ApiError) {
    if (error.isNetwork) return networkMsg;
    return error.message || fallback;
  }
  return fallback;
}

export function ErrorState({ error, onRetry }: { error?: unknown; onRetry?: () => void }) {
  const { t } = useTranslation();
  const isNetwork = error instanceof ApiError && error.isNetwork;
  return (
    <EmptyState
      icon="info"
      bad
      title={t('common.errorTitle')}
      body={isNetwork ? t('common.networkError') : t('common.errorBody')}
      action={onRetry ? t('common.retry') : undefined}
      onAction={onRetry}
    />
  );
}

/** Renders loading / error / content for a React Query result in one line. */
export function QueryBoundary<T>({
  query,
  children,
}: {
  query: { data: T | undefined; isLoading: boolean; isError: boolean; error: unknown; refetch: () => unknown };
  children: (data: T) => React.ReactNode;
}) {
  if (query.isLoading) return <LoadingState />;
  if (query.isError && query.data === undefined) return <ErrorState error={query.error} onRetry={() => query.refetch()} />;
  if (query.data === undefined) return null;
  return <>{children(query.data)}</>;
}
