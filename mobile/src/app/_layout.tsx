import {
  IBMPlexSansArabic_400Regular,
  IBMPlexSansArabic_500Medium,
  IBMPlexSansArabic_600SemiBold,
  IBMPlexSansArabic_700Bold,
} from '@expo-google-fonts/ibm-plex-sans-arabic';
import { Inter_400Regular, Inter_500Medium, Inter_600SemiBold, Inter_700Bold, useFonts } from '@expo-google-fonts/inter';
import { focusManager, QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { DefaultTheme, Stack, ThemeProvider } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import * as WebBrowser from 'expo-web-browser';
import { useEffect, useState } from 'react';
import { AppState, Platform } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { AuthProvider, useAuth } from '@/auth/AuthProvider';
import { initLanguage, useDirection } from '@/i18n';
import { colors, fontFamily, setFontsAvailable } from '@/theme';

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

const navTheme = {
  ...DefaultTheme,
  colors: { ...DefaultTheme.colors, background: colors.sand50, card: colors.sand50, primary: colors.brand700, text: colors.brand900, border: colors.sand200 },
};

function RootNavigator() {
  const { status } = useAuth();
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const signedIn = status === 'signedIn';

  useEffect(() => {
    if (status !== 'loading') SplashScreen.hideAsync().catch(() => {});
  }, [status]);

  if (status === 'loading') return null;

  return (
    <Stack
      screenOptions={{
        headerStyle: { backgroundColor: colors.sand50 },
        headerShadowVisible: false,
        headerTintColor: colors.brand900,
        headerTitleStyle: { fontFamily: fontFamily('semibold', isArabic), color: colors.brand900 },
        headerBackButtonDisplayMode: 'minimal',
        contentStyle: { backgroundColor: colors.sand50 },
      }}>
      <Stack.Protected guard={signedIn}>
        <Stack.Screen name="(tabs)" options={{ headerShown: false }} />
        <Stack.Screen name="course/[slug]" options={{ title: '' }} />
        <Stack.Screen name="checkout" options={{ title: t('checkout.title') }} />
        <Stack.Screen name="payment-result" options={{ headerShown: false, gestureEnabled: false }} />
        <Stack.Screen name="enrollment/[id]/index" options={{ title: '' }} />
        <Stack.Screen name="enrollment/[id]/lesson/[lessonId]" options={{ title: t('enrollment.lesson') }} />
        <Stack.Screen name="conversation/[id]" options={{ title: t('chat.title') }} />
      </Stack.Protected>
      <Stack.Protected guard={!signedIn}>
        <Stack.Screen name="(auth)" options={{ headerShown: false }} />
      </Stack.Protected>
    </Stack>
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
        <ThemeProvider value={navTheme}>
          <AuthProvider>
            <StatusBar style="dark" />
            <RootNavigator />
          </AuthProvider>
        </ThemeProvider>
      </QueryClientProvider>
    </SafeAreaProvider>
  );
}
