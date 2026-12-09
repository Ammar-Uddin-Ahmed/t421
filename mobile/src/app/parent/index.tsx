import { router } from 'expo-router';
import { Alert, Platform, Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useChildren } from '@/api/hooks';
import { useAuth } from '@/auth/AuthProvider';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { useRiwaq, useTheme } from '@/theme';
import { OrnamentEyebrow, PageHero, StatStrip } from '@/components/Riwaq';
import { Avatar, Button, Card, Chip, Icon, Text } from '@/ui';

export default function ParentHome() {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const { user, logout } = useAuth();
  const children = useChildren();

  const doLogout = () => {
    if (Platform.OS === 'web') {
      if (window.confirm(t('parent.logoutConfirm'))) void logout();
      return;
    }
    Alert.alert(t('parent.logout'), t('parent.logoutConfirm'), [
      { text: t('common.cancel'), style: 'cancel' },
      { text: t('parent.logout'), style: 'destructive', onPress: () => void logout() },
    ]);
  };

  return (
    <V2Screen refreshing={children.isRefetching} onRefresh={() => void children.refetch()} gap={14}>
      {/* Design v5: the parent area leads with its own hero (ink panel in Pro, emerald arch in Quran) and a floating stat row. */}
      <PageHero icon="group" eyebrow={t('parent.area')} title={t('parent.welcome')} lead={user?.name ?? undefined}>
        <Button label={t('parent.addChild')} icon="plus" variant="gold" full={!r.calm} onPress={() => router.push('/parent/add')} />
      </PageHero>
      {children.data ? (
        <StatStrip
          floating={false}
          items={[
            { icon: 'group', value: String(children.data.length), label: t('riwaq.statChildren') },
            { icon: 'shield-check', value: t('riwaq.consentFirst'), label: t('parent.consent') },
          ]}
        />
      ) : null}
      <OrnamentEyebrow label={t('riwaq.childrenEyebrow')} />

      {children.isLoading ? (
        <V2Loading />
      ) : children.isError && !children.data ? (
        <V2Error error={children.error} onRetry={() => children.refetch()} />
      ) : children.data && children.data.length > 0 ? (
        <Card padding={0} style={{ paddingHorizontal: 14 }}>
          {children.data.map((ch, i) => (
            <Pressable
              key={ch.id}
              accessibilityRole="button"
              accessibilityLabel={ch.nickname}
              onPress={() => router.push({ pathname: '/parent/[id]', params: { id: String(ch.id) } })}
              style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 64, borderTopWidth: i === 0 ? 0 : 1, borderTopColor: c.line, opacity: pressed ? 0.85 : 1 })}>
              <Avatar initials={ch.nickname.slice(0, 1).toUpperCase()} size="m" me label={ch.nickname} />
              <View style={{ flex: 1 }}>
                <Text weight="medium" numberOfLines={1}>{ch.nickname}</Text>
              </View>
              <Chip tone="dim" label={t('parent.bandYears', { band: ch.age_band })} />
              <Icon name="chevron" size={18} color={c.ink2} />
            </Pressable>
          ))}
        </Card>
      ) : (
        <Card>
          <V2Empty icon="group" title={t('parent.childrenEmpty')} body={t('parent.childrenEmptyBody')} />
        </Card>
      )}

      <Button label={t('parent.logout')} icon="logout" variant="quiet" full onPress={doLogout} />
    </V2Screen>
  );
}
