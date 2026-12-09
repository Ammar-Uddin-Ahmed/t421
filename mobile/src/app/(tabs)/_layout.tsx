import { Redirect, router } from 'expo-router';
import { Tabs } from 'expo-router/js-tabs';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { useUnreadCount } from '@/components/MessageButton';
import { useTheme } from '@/theme';
import { TabBar, type TabItem } from '@/ui';

/**
 * V3 tab bar: Learn, Classes, Home (raised centre), Ranks, Chat. Learn opens the Courses list and Chat the Chat list; both are root
 * stack routes (same URLs /courses and /chat), so the bar is hidden there and the back button returns. Speak and Profile stay registered
 * routes: Speak opens from the Speaking tile on Home, Profile from the avatar in the Home header.
 */
export default function TabsLayout() {
  const { t } = useTranslation();
  const paper = useTheme().paper;
  const unread = useUnreadCount();
  const { user } = useAuth();

  const items: TabItem[] = [
    { key: 'learn', label: t('tabs.learn'), icon: 'book' },
    { key: 'live', label: t('tabs.classes'), icon: 'calendar' },
    { key: 'index', label: t('tabs.home'), icon: 'home', center: true },
    { key: 'ranks', label: t('tabs.ranks'), icon: 'trophy' },
    { key: 'chat', label: t('tabs.chat'), icon: 'chat', badge: unread || undefined },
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
            if (key === 'learn') router.push('/courses');
            else if (key === 'chat') router.push('/chat');
            else if (key === 'index') router.navigate('/');
            else if (key === 'live') router.navigate('/live');
            else if (key === 'ranks') router.navigate('/ranks');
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
