import { Redirect, router } from 'expo-router';
import { Tabs } from 'expo-router/js-tabs';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { useOfflineSync } from '@/hooks/useOffline';
import { useFeature } from '@/lib/useFeature';
import { useTheme } from '@/theme';
import { TabBar, type TabItem } from '@/ui';

/**
 * Redesign v2 tab bar: Home, Live, Speak (the raised gold centre button), Ranks, Me. All five are existing routes in this group.
 * Courses and Chat are root stack routes: Courses opens from Home ("Your courses", the Continue card's empty state), Chat from the
 * message button in the Home top bar (it carries the unread badge) and from Me.
 */
export default function TabsLayout() {
  const { t } = useTranslation();
  const paper = useTheme().paper;
  const { user } = useAuth();
  // F-096: send lessons finished offline when the app starts or returns to the foreground.
  useOfflineSync();

  // G-1: the Live tab exists only while the live_sessions server flag is on for this app.
  const liveOn = useFeature('live_sessions');
  const items: TabItem[] = [
    { key: 'index', label: t('tabs.home'), icon: 'home' },
    ...(liveOn ? [{ key: 'live', label: t('tabs.live'), icon: 'calendar' } as TabItem] : []),
    { key: 'speak', label: t('tabs.speak'), icon: 'mic', mic: true },
    { key: 'ranks', label: t('tabs.ranks'), icon: 'trophy' },
    { key: 'profile', label: t('tabs.me'), icon: 'user' },
  ];

  // Parent accounts use the parent area, not the learner tabs.
  if (user?.role === 'parent') return <Redirect href="/parent" />;

  return (
    <Tabs
      screenOptions={{ headerShown: false, sceneStyle: { backgroundColor: paper } }}
      tabBar={({ state }) => (
        <TabBar
          items={items}
          activeKey={state.routes[state.index]?.name ?? 'index'}
          onPress={(key) => {
            if (key === 'index') router.navigate('/');
            else if (key === 'live') router.navigate('/live');
            else if (key === 'speak') router.navigate('/speak');
            else if (key === 'ranks') router.navigate('/ranks');
            else if (key === 'profile') router.navigate('/profile');
          }}
        />
      )}>
      <Tabs.Screen name="index" />
      <Tabs.Screen name="live" />
      <Tabs.Screen name="speak" />
      <Tabs.Screen name="ranks" />
      <Tabs.Screen name="profile" />
    </Tabs>
  );
}
