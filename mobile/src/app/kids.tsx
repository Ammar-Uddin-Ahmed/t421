/**
 * Kids mode shell (design v2, mobile-08). Behind the `kids_mode` flag (off by default); with the flag off this route goes Home.
 * No content and no sample data: an honest coming-soon state, disabled tiles, Team up disabled with the grown-up consent notice.
 */
import { Redirect, Stack } from 'expo-router';
import { ScrollView } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { KidsHome } from '@/components/KidsParts';
import { features } from '@/lib/features';
import { useTheme } from '@/theme';

export default function KidsScreen() {
  const c = useTheme();
  if (!features.kids_mode) return <Redirect href="/" />;
  return (
    <SafeAreaView edges={['top', 'bottom']} style={{ flex: 1, backgroundColor: c.kidsGround }}>
      <Stack.Screen options={{ headerShown: false }} />
      <ScrollView contentContainerStyle={{ paddingHorizontal: 20, paddingTop: 12, paddingBottom: 32 }}>
        <KidsHome />
      </ScrollView>
    </SafeAreaView>
  );
}
