import { router } from 'expo-router';
import { Tabs } from 'expo-router/js-tabs';
import { useTranslation } from 'react-i18next';

import { useCurrentLesson } from '@/hooks/useCurrentLesson';
import { useTheme } from '@/theme';
import { TabBar, type IconName, type TabItem } from '@/ui';

/**
 * Home, Live, Speak (centre mic), Ranks, Me. The v2 TabBar mirrors in right-to-left layouts by itself (it is a row).
 * Courses and Chat are root stack routes (src/app/courses.tsx, chat.tsx; same URLs /courses and /chat). Courses is one tap from
 * Home; Chat is the message icon on Home and a row in Me.
 */
export default function TabsLayout() {
  const { t } = useTranslation();
  const c = useTheme();
  const current = useCurrentLesson();

  const items: TabItem[] = [
    { key: 'index', label: t('tabs.home'), icon: 'home' },
    { key: 'live', label: t('tabs.live'), icon: 'calendar' },
    { key: 'speak', label: t('tabs.speak'), icon: 'mic' as IconName, mic: true },
    { key: 'ranks', label: t('tabs.ranks'), icon: 'trophy' },
    { key: 'profile', label: t('tabs.me'), icon: 'user' },
  ];

  return (
    <Tabs
      screenOptions={{ headerShown: false, sceneStyle: { backgroundColor: c.paper } }}
      tabBar={({ state }) => (
        <TabBar
          items={items}
          activeKey={state.routes[state.index]?.name ?? 'index'}
          onPress={(key) => {
            // Speak opens the current lesson in listen-and-read mode; with no lesson it shows an honest empty state.
            if (key === 'speak' && current.href) {
              router.push(current.href);
              return;
            }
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
