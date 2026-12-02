import { Tabs } from 'expo-router/js-tabs';
import { useTranslation } from 'react-i18next';

import { useConversations } from '@/api/hooks';
import { Icon, type IconName } from '@/components/Icon';
import { useDirection } from '@/i18n';
import { fontFamily, makeShadow, useThemeContext } from '@/theme';

function tabIcon(active: IconName, inactive: IconName) {
  return function TabIcon({ focused, color }: { focused: boolean; color: unknown }) {
    return <Icon name={focused ? active : inactive} size={22} color={typeof color === 'string' ? color : undefined} />;
  };
}

/** Floating rounded tab bar (inset 14px, 66px high, active tab gets a brand-soft pill). */
export default function TabsLayout() {
  const { t } = useTranslation();
  const { isArabic } = useDirection();
  const { colors, isDark } = useThemeContext();
  // Light polling keeps the unread badge fresh; the Chat screen polls faster while open.
  const conversations = useConversations(30_000);
  const unread = conversations.data?.reduce((sum, c) => sum + (c.unread_count || 0), 0) ?? 0;

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.brand,
        tabBarInactiveTintColor: colors.subtle,
        tabBarActiveBackgroundColor: colors.brandSoft,
        tabBarStyle: {
          position: 'absolute',
          start: 14,
          end: 14,
          bottom: 14,
          height: 66,
          borderRadius: 26,
          backgroundColor: colors.surface,
          borderWidth: 1,
          borderColor: colors.line,
          borderTopWidth: 1,
          borderTopColor: colors.line,
          paddingHorizontal: 6,
          paddingTop: 0,
          paddingBottom: 0,
          ...makeShadow(isDark).raised,
        },
        tabBarItemStyle: { borderRadius: 18, marginVertical: 7, marginHorizontal: 2 },
        tabBarLabelStyle: { fontFamily: fontFamily('semibold', isArabic), fontSize: 10.5 },
        sceneStyle: { backgroundColor: colors.bg },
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
          tabBarBadgeStyle: { backgroundColor: colors.danger, color: colors.onBrand, fontSize: 10 },
        }}
      />
      <Tabs.Screen name="profile" options={{ title: t('tabs.profile'), tabBarIcon: tabIcon('person-circle', 'person-circle-outline') }} />
    </Tabs>
  );
}
