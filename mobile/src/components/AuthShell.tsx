import { router } from 'expo-router';
import type { ReactNode } from 'react';
import { KeyboardAvoidingView, Platform, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { useKeyboardInset } from '@/hooks/useKeyboardInset';
import { useTopInset } from '@/hooks/useTopInset';
import { useTheme } from '@/theme';
import { Icon, IconButton, LogoMark, Text, AmbientBackground } from '@/ui';

export function AuthShell({ title, subtitle, children }: { title: string; subtitle: string; children: ReactNode }) {
  const c = useTheme();
  const { t } = useTranslation();
  const keyboardInset = useKeyboardInset();
  const topInset = useTopInset();
  return (
    <SafeAreaView edges={['bottom', 'left', 'right']} style={{ flex: 1, backgroundColor: c.paper }}>
      <AmbientBackground />
      <View style={{ height: topInset }} />
      <KeyboardAvoidingView style={{ flex: 1, paddingBottom: keyboardInset }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView contentContainerStyle={{ padding: 20, gap: 24, paddingBottom: 40 }} keyboardShouldPersistTaps="handled">
          <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
            <IconButton icon="back" label={t('common.back')} onPress={() => (router.canGoBack() ? router.back() : router.replace('/welcome'))} />
            <LogoMark size={40} />
          </View>
          <View style={{ gap: 8 }}>
            <Text variant="h1" accessibilityRole="header" style={{ fontSize: 27, lineHeight: 32 }}>
              {title}
            </Text>
            <Text tone="muted">{subtitle}</Text>
          </View>
          {children}
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

export function FormError({ message }: { message?: string | null }) {
  const c = useTheme();
  if (!message) return null;
  return (
    <View accessibilityRole="alert" style={{ flexDirection: 'row', gap: 8, alignItems: 'flex-start', backgroundColor: c.badT, padding: 12, borderRadius: 12 }}>
      <Icon name="info" size={18} color={c.bad} />
      <Text variant="sm" tone="bad" style={{ flex: 1 }}>
        {message}
      </Text>
    </View>
  );
}
