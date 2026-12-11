/**
 * Kids mode (F-117), its own screen. Child accounts only and behind the kids_mode server flag (the server checks both).
 * The Home tab shows the same kids home to child accounts while the flag is on.
 */
import { Redirect, Stack } from 'expo-router';
import { ScrollView } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { useAuth } from '@/auth/AuthProvider';
import { FeatureGate } from '@/components/FeatureGate';
import { KidsHomeLive } from '@/components/KidsScreen';
import { useTheme } from '@/theme';

export default function KidsScreen() {
  const c = useTheme();
  const { user } = useAuth();
  if (!user?.is_minor) return <Redirect href="/" />;
  return (
    <FeatureGate name="kids_mode" fallback="/">
      <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.kidsGround }}>
        <Stack.Screen options={{ headerShown: false }} />
        <ScrollView contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32 }}>
          <KidsHomeLive />
        </ScrollView>
      </SafeAreaView>
    </FeatureGate>
  );
}
