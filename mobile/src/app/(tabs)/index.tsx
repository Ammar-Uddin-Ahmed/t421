import { View } from 'react-native';

import { useAuth } from '@/auth/AuthProvider';
import { ProHome, QuranHome } from '@/components/HomeViews';
import { KidsHomeLive } from '@/components/KidsScreen';
import { ScrimScrollView } from '@/ui/ScrimScrollView';
import { useTopInset } from '@/hooks/useTopInset';
import { useFeature } from '@/lib/useFeature';
import { useRiwaq, useTheme } from '@/theme';

/**
 * Home (design v5 "Riwaq"). Lisan Quran gets its calm, centred home; Lisan Pro and the combined app get the corporate home with the
 * deep ink hero band. Both read the same endpoints (enrollments, path, progress, live sessions); see components/HomeViews.
 * Child accounts get the kids home instead while the kids_mode server flag is on (F-117, age-driven navigation).
 */
export default function Home() {
  const r = useRiwaq();
  const { user } = useAuth();
  const kidsOn = useFeature('kids_mode');
  if (user?.is_minor && kidsOn) return <KidsHomeTab />;
  return r.calm ? <QuranHome /> : <ProHome />;
}

function KidsHomeTab() {
  const c = useTheme();
  const topInset = useTopInset();
  return (
    <View style={{ flex: 1, backgroundColor: c.kidsGround }}>
      <ScrimScrollView contentContainerStyle={{ paddingTop: topInset + 12, paddingHorizontal: 20, paddingBottom: 130 }}>
        <KidsHomeLive />
      </ScrimScrollView>
    </View>
  );
}
