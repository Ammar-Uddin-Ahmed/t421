import type { ReactNode } from 'react';
import { RefreshControl, ScrollView, View, type StyleProp, type ViewStyle } from 'react-native';
import { SafeAreaView, type Edge } from 'react-native-safe-area-context';

import { useTopInset } from '@/hooks/useTopInset';
import { space, useTheme } from '@/theme';
import { Text } from '@/ui';

type Props = {
  children: ReactNode;
  /** Wrap content in a ScrollView (default true). */
  scroll?: boolean;
  refreshing?: boolean;
  onRefresh?: () => void;
  edges?: Edge[];
  contentStyle?: StyleProp<ViewStyle>;
  background?: string;
  footer?: ReactNode;
  /** Reserve room for the floating tab bar. */
  tabs?: boolean;
};

/** Page shell: paper background, safe areas, 16px gutters, optional pull-to-refresh and sticky footer. */
export function Screen({
  children,
  scroll = true,
  refreshing = false,
  onRefresh,
  edges = ['top'],
  contentStyle,
  background,
  footer,
  tabs,
}: Props) {
  const colors = useTheme();
  const topInset = useTopInset();
  return (
    <SafeAreaView edges={edges.filter((e) => e !== 'top')} style={{ flex: 1, backgroundColor: background ?? colors.bg }}>
      {edges.includes('top') ? <View style={{ height: topInset }} /> : null}
      {scroll ? (
        <ScrollView
          contentContainerStyle={[{ padding: 20, paddingTop: space.md, paddingBottom: tabs ? 110 : space.xxl, gap: space.lg + 4 }, contentStyle]}
          keyboardShouldPersistTaps="handled"
          refreshControl={
            onRefresh ? <RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor={colors.btn} colors={[colors.btn]} /> : undefined
          }>
          {children}
        </ScrollView>
      ) : (
        <View style={[{ flex: 1 }, contentStyle]}>{children}</View>
      )}
      {footer}
    </SafeAreaView>
  );
}

/** Large page title used at the top of tab screens (v2 h1). */
export function PageHeader({ title, subtitle, right }: { title: string; subtitle?: string; right?: ReactNode }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', gap: space.sm }}>
      <View style={{ flex: 1 }}>
        <Text variant="h1" accessibilityRole="header">
          {title}
        </Text>
        {subtitle ? (
          <Text variant="sm" tone="muted" style={{ marginTop: 2 }}>
            {subtitle}
          </Text>
        ) : null}
      </View>
      {right}
    </View>
  );
}
