import type { ReactNode } from 'react';
import { RefreshControl, ScrollView, View, type StyleProp, type ViewStyle } from 'react-native';
import { SafeAreaView, type Edge } from 'react-native-safe-area-context';

import { space, useTheme } from '@/theme';

import { Text } from './Text';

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

/** Page shell: warm sand background, safe areas, 16px gutters, optional pull-to-refresh and sticky footer. */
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
  return (
    <SafeAreaView edges={edges} style={{ flex: 1, backgroundColor: background ?? colors.bg }}>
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

/** Large page title used at the top of tab screens. */
export function PageHeader({ title, subtitle, right }: { title: string; subtitle?: string; right?: ReactNode }) {
  const colors = useTheme();
  return (
    <View style={{ flexDirection: 'row', alignItems: 'flex-end', justifyContent: 'space-between', gap: space.sm }}>
      <View style={{ flex: 1 }}>
        <Text variant="h2" weight="bold" color={colors.ink} style={{ letterSpacing: -0.6 }}>
          {title}
        </Text>
        {subtitle ? (
          <Text muted style={{ marginTop: 2 }}>
            {subtitle}
          </Text>
        ) : null}
      </View>
      {right}
    </View>
  );
}
