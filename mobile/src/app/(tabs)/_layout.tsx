import { Tabs } from 'expo-router/js-tabs';
import { useTranslation } from 'react-i18next';

import { useConversations } from '@/api/hooks';
import { Icon, type IconName } from '@/components/Icon';
import { useDirection } from '@/i18n';
import { colors, fontFamily } from '@/theme';

function tabIcon(active: IconName, inactive: IconName) {
  return function TabIcon({ focused, color }: { focused: boolean; color: unknown }) {
    return <Icon name={focused ? active : inactive} size={24} color={typeof color === 'string' ? color : colors.textMuted} />;
  };
}

export default function TabsLayout() {
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  // Light polling keeps the unread badge fresh; the Chat screen polls faster while open.
  const conversations = useConversations(30_000);
  const unread = conversations.data?.reduce((sum, c) => sum + (c.unread_count || 0), 0) ?? 0;

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.brand700,
        tabBarInactiveTintColor: colors.textMuted,
        tabBarStyle: { backgroundColor: colors.white, borderTopColor: colors.sand200, borderTopWidth: 1 },
        tabBarLabelStyle: { fontFamily: fontFamily('medium', isArabic), fontSize: 11 },
        sceneStyle: { backgroundColor: colors.sand50 },
      }}>
      <Tabs.Screen name="index" options={{ title: t('tabs.home'), tabBarIcon: tabIcon('home', 'home-outline') }} />
      <Tabs.Screen name="courses" options={{ title: t('tabs.courses'), tabBarIcon: tabIcon('book', 'book-outline') }} />
      <Tabs.Screen name="live" options={{ title: t('tabs.live'), tabBarIcon: tabIcon('videocam', 'videocam-outline') }} />
      <Tabs.Screen
        name="chat"
        options={{
          title: t('tabs.chat'),
          tabBarIcon: tabIcon('chatbubbles', 'chatbubbles-outline'),
          tabBarBadge: unread > 0 ? (unread > 99 ? '99+' : unread) : undefined,
          tabBarBadgeStyle: { backgroundColor: colors.danger, fontSize: 10 },
        }}
      />
      <Tabs.Screen name="profile" options={{ title: t('tabs.profile'), tabBarIcon: tabIcon('person-circle', 'person-circle-outline') }} />
    </Tabs>
  );
}
