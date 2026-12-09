/**
 * AI roleplay tutor shell (design v2, mobile-06). Behind the `ai_tutor` flag (off by default); with the flag off this route goes Home.
 * There is no AI backend, so this screen shows an honest "not available yet" state and never invents replies.
 */
import { Redirect, router, Stack } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';

import { useAuth } from '@/auth/AuthProvider';
import { AiTutorView } from '@/components/AiTutorParts';
import { FeatureGate } from '@/components/FeatureGate';
import { useTheme } from '@/theme';

/** F-093: never for a child account, and only while the ai_tutor server flag is on for this app. */
export default function GuardedAiTutor() {
  const { user } = useAuth();
  if (user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="ai_tutor" fallback="/">
      <AiTutorScreen />
    </FeatureGate>
  );
}

function AiTutorScreen() {
  const c = useTheme();
  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.paper, paddingHorizontal: 20, paddingTop: 12 }}>
      <Stack.Screen options={{ headerShown: false }} />
      <AiTutorView messages={[]} available={false} onBack={() => (router.canGoBack() ? router.back() : router.replace('/'))} />
    </SafeAreaView>
  );
}
