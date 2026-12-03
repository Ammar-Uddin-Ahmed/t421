/**
 * AI roleplay tutor shell (design v2, mobile-06). Behind the `ai_tutor` flag (off by default); with the flag off this route goes Home.
 * There is no AI backend, so this screen shows an honest "not available yet" state and never invents replies.
 */
import { Redirect, router, Stack } from 'expo-router';
import { SafeAreaView } from 'react-native-safe-area-context';

import { AiTutorView } from '@/components/AiTutorParts';
import { features } from '@/lib/features';
import { useTheme } from '@/theme';

export default function AiTutorScreen() {
  const c = useTheme();
  if (!features.ai_tutor) return <Redirect href="/" />;
  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.paper, paddingHorizontal: 20, paddingTop: 12 }}>
      <Stack.Screen options={{ headerShown: false }} />
      <AiTutorView messages={[]} available={false} onBack={() => (router.canGoBack() ? router.back() : router.replace('/'))} />
    </SafeAreaView>
  );
}
