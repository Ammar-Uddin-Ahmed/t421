import { Amiri_400Regular, Amiri_700Bold } from '@expo-google-fonts/amiri';
import { IBMPlexSansArabic_400Regular, IBMPlexSansArabic_500Medium, IBMPlexSansArabic_600SemiBold, IBMPlexSansArabic_700Bold } from '@expo-google-fonts/ibm-plex-sans-arabic';
import { Inter_400Regular, Inter_500Medium, Inter_600SemiBold, Inter_700Bold } from '@expo-google-fonts/inter';
import { useFonts } from 'expo-font';
import { focusManager, QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { DefaultTheme, Stack, ThemeProvider } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import * as WebBrowser from 'expo-web-browser';
import { useEffect, useMemo, useState, type ReactNode } from 'react';
import { AppState, Platform } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { AuthProvider, useAuth } from '@/auth/AuthProvider';
import { ChildOnlyGuard } from '@/qaida/ChildOnlyGuard';
import { initLanguage, useDirection } from '@/i18n';
import { AppThemeProvider, fontFamily, riwaq, setFontsAvailable, useTheme } from '@/theme';

SplashScreen.preventAutoHideAsync().catch(() => {});
// Web: completes the hosted-checkout popup when it lands back on /payment-result.
WebBrowser.maybeCompleteAuthSession();

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30_000,
      retry: (count, error) => !(error instanceof ApiError && error.status >= 400 && error.status < 500) && count < 2,
    },
  },
});

// Refetch on app foreground (React Query's "window focus" for native).
if (Platform.OS !== 'web') {
  AppState.addEventListener('change', (state) => focusManager.setFocused(state === 'active'));
}

function RootNavigator() {
  const colors = useTheme();
  const { status } = useAuth();
  const { t } = useTranslation();
  const { arabicScript } = useDirection();
  const signedIn = status === 'signedIn';

  useEffect(() => {
    if (status !== 'loading') SplashScreen.hideAsync().catch(() => {});
  }, [status]);

  if (status === 'loading') return null;

  return (
    <>
    <Stack
      screenOptions={{
        headerStyle: { backgroundColor: colors.bg },
        headerTintColor: colors.ink,
        headerTitleStyle: { fontFamily: fontFamily('semibold', arabicScript), color: colors.ink },
        headerBackButtonDisplayMode: 'minimal',
        // Design v5: Lisan Quran centres its titles (calm); Lisan Pro keeps them start-aligned over a hairline (corporate).
        headerTitleAlign: riwaq.calm ? 'center' : 'left',
        headerShadowVisible: !riwaq.calm,
        contentStyle: { backgroundColor: colors.bg },
      }}>
      <Stack.Protected guard={signedIn}>
        <Stack.Screen name="(tabs)" options={{ headerShown: false }} />
        <Stack.Screen name="courses" options={{ headerShown: false }} />
        <Stack.Screen name="chat" options={{ headerShown: false }} />
        <Stack.Screen name="course/[slug]" options={{ headerShown: false }} />
        <Stack.Screen name="checkout" options={{ title: t('checkout.title') }} />
        <Stack.Screen name="payment-result" options={{ headerShown: false, gestureEnabled: false }} />
        <Stack.Screen name="enrollment/[id]/index" options={{ headerShown: false }} />
        <Stack.Screen name="enrollment/[id]/lesson/[lessonId]" options={{ title: t('enrollment.lesson') }} />
        <Stack.Screen name="conversation/[id]" options={{ title: t('chat.title') }} />
        <Stack.Screen name="practice/[lessonId]" options={{ headerShown: false }} />
        <Stack.Screen name="listen/[lessonId]" options={{ title: t('speaking.listen') }} />
        <Stack.Screen name="quiz/[lessonId]" options={{ title: t('play.quizTitle') }} />
        <Stack.Screen name="leaderboard" options={{ headerShown: false }} />
        <Stack.Screen name="parent/index" options={{ headerShown: false }} />
        <Stack.Screen name="content/[id]" options={{ title: t('content.title') }} />
        <Stack.Screen name="ask-a-scholar" options={{ title: t('scholar.title') }} />
        <Stack.Screen name="parent/add" options={{ title: t('parent.addChild') }} />
        <Stack.Screen name="parent/[id]" options={{ title: t('parent.childTitle') }} />
        <Stack.Screen name="parent/reader/[id]" options={{ title: t('parent.reader') }} />
        <Stack.Screen name="parent/courses/[id]" options={{ title: t('parent.addCourse') }} />
        <Stack.Screen name="experts/index" options={{ headerShown: false }} />
        <Stack.Screen name="experts/[id]" options={{ headerShown: false }} />
        <Stack.Screen name="kids/index" options={{ headerShown: false }} />
        <Stack.Screen name="kids/read" options={{ headerShown: false }} />
        <Stack.Screen name="kids/qaida" options={{ headerShown: false }} />
        <Stack.Screen name="kids/grown-ups" options={{ headerShown: false }} />
        <Stack.Screen name="offline/index" options={{ headerShown: false }} />
        <Stack.Screen name="offline/[enrollmentId]/index" options={{ headerShown: false }} />
        <Stack.Screen name="offline/[enrollmentId]/[lessonId]" options={{ headerShown: false }} />
      </Stack.Protected>
      <Stack.Protected guard={!signedIn}>
        <Stack.Screen name="(auth)" options={{ headerShown: false }} />
      </Stack.Protected>
    </Stack>
      {/* Child-only routing: keeps a child on the Qaida player while it is live; renders nothing otherwise. */}
      {signedIn ? <ChildOnlyGuard /> : null}
    </>
  );
}

function NavThemeShell({ children }: { children: ReactNode }) {
  const colors = useTheme();
  const base = DefaultTheme;
  const navTheme = useMemo(
    () => ({ ...base, dark: false, colors: { ...base.colors, background: colors.bg, card: colors.bg, primary: colors.brand, text: colors.ink, border: colors.line } }),
    [base, colors],
  );
  return (
    <ThemeProvider value={navTheme}>
      <StatusBar style="dark" />
      {children}
    </ThemeProvider>
  );
}

export default function RootLayout() {
  const [fontsLoaded, fontError] = useFonts({
    Inter_400Regular,
    Inter_500Medium,
    Inter_600SemiBold,
    Inter_700Bold,
    IBMPlexSansArabic_400Regular,
    IBMPlexSansArabic_500Medium,
    IBMPlexSansArabic_600SemiBold,
    IBMPlexSansArabic_700Bold,
    Amiri_400Regular,
    Amiri_700Bold,
  });
  const [langReady, setLangReady] = useState(false);

  useEffect(() => {
    initLanguage()
      .catch(() => {})
      .finally(() => setLangReady(true));
  }, []);

  // Google Fonts failed (offline first launch, etc.): fall back to the system font.
  setFontsAvailable(!fontError);

  if ((!fontsLoaded && !fontError) || !langReady) return null;

  return (
    <SafeAreaProvider>
      <QueryClientProvider client={queryClient}>
        <AppThemeProvider>
          <NavThemeShell>
          <AuthProvider>
            <RootNavigator />
          </AuthProvider>
          </NavThemeShell>
        </AppThemeProvider>
      </QueryClientProvider>
    </SafeAreaProvider>
  );
}
