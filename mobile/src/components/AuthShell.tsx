import { router } from 'expo-router';
import type { ReactNode } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { useKeyboardInset } from '@/hooks/useKeyboardInset';
import { colors, space } from '@/theme';

import { BrandMark } from './BrandMark';
import { Icon } from './Icon';
import { Text } from './Text';

export function AuthShell({ title, subtitle, children }: { title: string; subtitle: string; children: ReactNode }) {
  const { t } = useTranslation();
  const keyboardInset = useKeyboardInset();
  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: colors.sand50 }}>
      <KeyboardAvoidingView style={{ flex: 1, paddingBottom: keyboardInset }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView contentContainerStyle={{ padding: space.md, gap: space.lg, paddingBottom: space.xxl }} keyboardShouldPersistTaps="handled">
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={t('common.back')}
            hitSlop={12}
            onPress={() => (router.canGoBack() ? router.back() : router.replace('/welcome'))}
            style={{ alignSelf: 'flex-start', padding: 4 }}>
            <Icon name="arrow-back" size={22} color={colors.brand900} directional />
          </Pressable>
          <View style={{ gap: space.sm }}>
            <BrandMark size={44} />
            <Text variant="h2" weight="bold" color={colors.brand900} style={{ marginTop: space.xs }}>
              {title}
            </Text>
            <Text muted>{subtitle}</Text>
          </View>
          {children}
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

export function FormError({ message }: { message?: string | null }) {
  if (!message) return null;
  return (
    <View style={{ flexDirection: 'row', gap: space.xs, alignItems: 'flex-start', backgroundColor: colors.dangerTint, padding: space.sm, borderRadius: 8 }}>
      <Icon name="alert-circle-outline" size={18} color={colors.danger} />
      <Text variant="small" color={colors.danger} style={{ flex: 1 }}>
        {message}
      </Text>
    </View>
  );
}
