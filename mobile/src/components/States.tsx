import { ActivityIndicator, View, type StyleProp, type ViewStyle } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { colors, radius, space } from '@/theme';

import { Button } from './Button';
import { Icon, type IconName } from './Icon';
import { Text } from './Text';

export function LoadingState({ label, style }: { label?: string; style?: StyleProp<ViewStyle> }) {
  return (
    <View style={[{ paddingVertical: space.xxl, alignItems: 'center', gap: space.sm }, style]}>
      <ActivityIndicator color={colors.brand700} size="large" />
      {label ? <Text muted>{label}</Text> : null}
    </View>
  );
}

export function EmptyState({
  icon = 'sparkles-outline',
  title,
  body,
  action,
  onAction,
  tint = colors.brand100,
  iconColor = colors.brand700,
}: {
  icon?: IconName;
  title: string;
  body?: string;
  action?: string;
  onAction?: () => void;
  tint?: string;
  iconColor?: string;
}) {
  return (
    <View style={{ paddingVertical: space.xl, paddingHorizontal: space.lg, alignItems: 'center', gap: space.sm }}>
      <View style={{ width: 64, height: 64, borderRadius: radius.lg, backgroundColor: tint, alignItems: 'center', justifyContent: 'center' }}>
        <Icon name={icon} size={28} color={iconColor} />
      </View>
      <Text weight="semibold" align="center">
        {title}
      </Text>
      {body ? (
        <Text muted align="center" variant="small">
          {body}
        </Text>
      ) : null}
      {action ? <Button title={action} onPress={onAction} variant="secondary" size="sm" style={{ marginTop: space.xs }} /> : null}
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
      icon={isNetwork ? 'cloud-offline-outline' : 'alert-circle-outline'}
      tint={colors.dangerTint}
      iconColor={colors.danger}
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
