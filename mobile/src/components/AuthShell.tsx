import { router } from 'expo-router';
import type { ReactNode } from 'react';
import { KeyboardAvoidingView, Platform, ScrollView, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { useKeyboardInset } from '@/hooks/useKeyboardInset';
import { useTopInset } from '@/hooks/useTopInset';
import { getAppProfile, useRiwaq, useTheme } from '@/theme';
import { Icon, IconButton, LightStatusBar, LogoMark, StarPattern, Text } from '@/ui';

import { ArchFrame, HeroGlass, TwoToneHeading } from './Riwaq';

/**
 * Auth page shell (design v5). Lisan Pro: a deep ink band with the light logo, a gold ornament eyebrow and a white title, and the form
 * in a white card floating over the band's lower edge. Lisan Quran: ivory ground, a small emerald arch with the logo, a centred
 * two-tone title and the form in a soft round card. Behaviour (back, keyboard handling) is unchanged.
 */
export function AuthShell({ title, highlight, subtitle, children }: { title: string; highlight?: string; subtitle: string; children: ReactNode }) {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const keyboard = useKeyboardInset();
  const topInset = useTopInset();
  const goBack = () => (router.canGoBack() ? router.back() : router.replace('/welcome'));
  const appName = getAppProfile().name;

  const card = (
    <View style={{ backgroundColor: c.card, borderRadius: r.radius.hero, borderWidth: 1, borderColor: c.line, padding: 20, gap: 22, boxShadow: r.float }}>{children}</View>
  );

  if (r.calm) {
    return (
      <SafeAreaView edges={['bottom', 'left', 'right']} style={{ flex: 1, backgroundColor: c.paper }}>
        <View style={{ height: topInset }} />
        <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
          {/* Android: padding measured against the keyboard (useKeyboardInset), so there is no blank band. */}
          <View onLayout={keyboard.onLayout} style={{ flex: 1, paddingBottom: keyboard.inset }}>
          <ScrollView contentContainerStyle={{ padding: 20, gap: 22, paddingBottom: 40 }} keyboardShouldPersistTaps="handled">
            <View style={{ flexDirection: 'row', alignItems: 'center' }}>
              <IconButton icon="back" round label={t('common.back')} onPress={goBack} />
            </View>
            <View style={{ alignItems: 'center', gap: 16 }}>
              <ArchFrame size={132}>
                <LogoMark size={38} variant="light" />
              </ArchFrame>
              <TwoToneHeading eyebrow={appName} title={title} highlight={highlight} lead={subtitle} size="h1" center />
            </View>
            {card}
          </ScrollView>
          </View>
        </KeyboardAvoidingView>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView edges={['bottom', 'left', 'right']} style={{ flex: 1, backgroundColor: c.paper }}>
      <LightStatusBar />
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        {/* Android: padding measured against the keyboard (useKeyboardInset), so there is no blank band. */}
        <View onLayout={keyboard.onLayout} style={{ flex: 1, paddingBottom: keyboard.inset }}>
        <ScrollView contentContainerStyle={{ paddingBottom: 40 }} keyboardShouldPersistTaps="handled">
          <View style={{ backgroundColor: r.band, paddingTop: topInset + 12, paddingHorizontal: 20, paddingBottom: 64, gap: 20, overflow: 'hidden' }}>
            <StarPattern />
            <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' }}>
              <IconButton icon="back" label={t('common.back')} onPress={goBack} />
              <LogoMark size={40} variant="light" />
            </View>
            <HeroGlass>
              <TwoToneHeading eyebrow={appName} title={title} highlight={highlight} lead={subtitle} size="h1" onDark />
            </HeroGlass>
          </View>
          <View style={{ marginTop: -40, paddingHorizontal: 20 }}>{card}</View>
        </ScrollView>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

export function FormError({ message }: { message?: string | null }) {
  const c = useTheme();
  if (!message) return null;
  return (
    <View role="alert" style={{ flexDirection: 'row', gap: 8, alignItems: 'flex-start', backgroundColor: c.badT, padding: 12, borderRadius: 12 }}>
      <Icon name="info" size={18} color={c.bad} />
      <Text variant="sm" tone="bad" style={{ flex: 1 }}>
        {message}
      </Text>
    </View>
  );
}
