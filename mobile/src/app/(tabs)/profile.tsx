import Constants from 'expo-constants';
import { router } from 'expo-router';
import { useState, type ReactNode } from 'react';
import { ActivityIndicator, Alert, Platform, Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useFeature } from '@/lib/useFeature';
import { useQuranFlag } from '@/lib/quranStudy';

import { Api } from '@/api/endpoints';

import { ApiError } from '@/api/client';
import { useDialects, useInstitutions, useInvoices, useOrders, useProgress, useTracks, useUpdateSettings } from '@/api/hooks';
import type { Invoice, LearnerType, Order } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { useUnreadCount } from '@/components/MessageButton';
import { useSavedPacks } from '@/hooks/useOffline';
import { GoalRow, GraceRow, Group, QuietRow, TeacherPrefRow } from '@/components/SettingsRows';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { enabledLanguages, LOCALES, setLanguage, useDirection, type Language } from '@/i18n';
import { API_ORIGIN } from '@/lib/config';
import { features } from '@/lib/features';
import { longDate, money2 } from '@/lib/format';
import { openInvoicePdf } from '@/lib/invoices';
import { prefsStorage } from '@/lib/storage';
import { LOCKED_TRACK } from '@/lib/variant';
import { onDark, useRiwaq, useTheme } from '@/theme';
import { ArchFrame, OrnamentEyebrow } from '@/components/Riwaq';
import { Avatar, Button, Card, Chip, HeroPanel, IconTile, SegmentedControl, SettingsRow, Switch, Text, TextField, type ChipTone } from '@/ui';

// D-5: learners pick only these; an account marked as a child keeps that type (the server enforces it too).
const LEARNER_TYPES: LearnerType[] = ['professional', 'general'];

function confirm(title: string, message: string, cancel: string): Promise<boolean> {
  if (Platform.OS === 'web') return Promise.resolve(window.confirm(message));
  return new Promise((resolve) =>
    Alert.alert(title, message, [
      { text: cancel, style: 'cancel', onPress: () => resolve(false) },
      { text: title, style: 'destructive', onPress: () => resolve(true) },
    ]),
  );
}

/** Group label (design v5): the gold ornament eyebrow, start-aligned in Lisan Pro and centred in Lisan Quran. */
function Cap({ children }: { children: string }) {
  return (
    <View role="heading" style={{ marginTop: 8 }}>
      <OrnamentEyebrow label={children} />
    </View>
  );
}

/**
 * Account header. Lisan Pro: a deep ink panel with the gold "me" avatar, name, email and chips, start-aligned (a business card).
 * Lisan Quran: a centred emerald arch holding the avatar, with the name, email and chips centred under it.
 */
function AccountHeader({ chips }: { chips: ReactNode }) {
  const { user } = useAuth();
  const { t } = useTranslation();
  const c = useTheme();
  const r = useRiwaq();
  if (r.calm) {
    return (
      <View style={{ alignItems: 'center', gap: 10, paddingTop: 4 }}>
        <OrnamentEyebrow label={t('riwaq.accountEyebrow')} />
        <ArchFrame size={148}>
          <Avatar initials={user?.initials || '·'} size="l" me label={user?.name} />
        </ArchFrame>
        <Text weight="semibold" align="center" numberOfLines={2} role="heading" style={{ fontSize: 22, lineHeight: 28 }}>
          {user?.name}
        </Text>
        <Text variant="sm" tone="muted" align="center" numberOfLines={1}>
          {user?.email}
        </Text>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6, justifyContent: 'center' }}>{chips}</View>
      </View>
    );
  }
  return (
    <HeroPanel padding={18} style={{ gap: 12 }}>
      <OrnamentEyebrow label={t('riwaq.accountEyebrow')} onDark />
      <View style={{ flexDirection: 'row', alignItems: 'center', gap: 14 }}>
        <Avatar initials={user?.initials || '·'} size="l" me label={user?.name} ring={r.goldTo} />
        <View style={{ flex: 1 }}>
          <Text weight="semibold" color={c.onBrand} numberOfLines={1} role="heading" style={{ fontSize: 21, lineHeight: 26, letterSpacing: -0.2 }}>
            {user?.name}
          </Text>
          <Text variant="sm" color={onDark.soft} numberOfLines={1}>
            {user?.email}
          </Text>
        </View>
      </View>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6 }}>{chips}</View>
    </HeroPanel>
  );
}

export default function Profile() {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const { lang } = useDirection();
  const { user, updateProfile, logout, refreshUser } = useAuth();
  const tracks = useTracks();
  const dialects = useDialects();
  const orders = useOrders();
  const invoices = useInvoices();
  const progress = useProgress();
  const institutions = useInstitutions();
  const settings = useUpdateSettings(t('common.errorTitle'), t('common.errorBody'));
  const unread = useUnreadCount();

  const [editing, setEditing] = useState(false);
  const [name, setName] = useState(user?.name ?? '');
  const [phone, setPhone] = useState(user?.phone ?? '');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [openingPdf, setOpeningPdf] = useState<string | null>(null);

  const learnerType = user?.profile?.learner_type ?? null;
  const preferredTrackId = user?.profile?.preferred_track_id ?? null;
  const dialectId = user?.profile?.dialect_id ?? null;
  // F-061: Ask a scholar, for adults only, while its server flag is on.
  const askScholar = useFeature('scholar_questions') && !user?.is_minor;
  // F-093: the AI tutor is never offered to a child account (the server refuses them too).
  const aiTutor = useFeature('ai_tutor') && !user?.is_minor;
  const expertsOn = useFeature('expert_booking') && !user?.is_minor;
  // Quran app study tools (F-001 to F-023): the Quran app only, while quran_reader is on.
  const quranOn = useQuranFlag('quran_reader') === 'on' && LOCKED_TRACK !== 'pro';
  // F-096: shown while the flag is on, and also whenever packs are saved (they open with no network).
  const savedPacks = useSavedPacks();
  const offlineOn = useFeature('offline_packs') || Object.keys(savedPacks.data ?? {}).length > 0;
  const showOnLeaderboard = user?.profile?.show_on_leaderboard ?? false; // F-081: opt-in
  const quietMode = user?.profile?.quiet_mode ?? false;
  const graceEnabled = user?.profile?.grace_days_enabled ?? true;
  const teacherPref = user?.profile?.teacher_gender_preference ?? 'any';
  const dailyGoal = user?.profile?.daily_goal ?? 3;
  const saving_ = settings.isPending;
  const dialectName = dialects.data?.find((d) => d.id === dialectId)?.name;

  const saveDetails = async () => {
    setSaving(true);
    setError(null);
    try {
      await updateProfile({ name: name.trim(), phone: phone.trim() || null });
      setEditing(false);
    } catch (e) {
      if (e instanceof ApiError) setError(e);
    } finally {
      setSaving(false);
    }
  };

  const changeLanguage = async (next: Language) => {
    if (next === lang) return;
    // Store on the profile too so emails/invoices follow the learner's language.
    try {
      await updateProfile({ locale: next });
    } catch {
      // offline: the local preference still applies
    }
    await setLanguage(next);
  };

  const quickUpdate = async (input: Parameters<typeof updateProfile>[0]) => {
    try {
      await updateProfile(input);
    } catch (e) {
      Alert.alert(t('common.errorTitle'), e instanceof ApiError ? e.message : t('common.errorBody'));
    }
  };

  const openPdf = async (inv: Invoice) => {
    setOpeningPdf(inv.number);
    try {
      await openInvoicePdf(inv);
    } catch {
      if (Platform.OS === 'web') window.alert(t('profile.pdfError'));
      else Alert.alert(t('common.errorTitle'), t('profile.pdfError'));
    } finally {
      setOpeningPdf(null);
    }
  };

  const doLogout = async () => {
    if (await confirm(t('profile.logout'), t('profile.logoutConfirm'), t('common.cancel'))) await logout();
  };
  // F-100: end every session of this account (all phones and browsers), then sign out here.
  const doLogoutEverywhere = async () => {
    if (!(await confirm(t('profile.logoutEverywhere'), t('profile.logoutEverywhereConfirm'), t('common.cancel')))) return;
    try {
      await Api.logoutEverywhere();
    } finally {
      await logout();
    }
  };

  const refreshing = orders.isRefetching || invoices.isRefetching;
  const onRefresh = () => {
    void orders.refetch();
    void invoices.refetch();
    void progress.refetch();
    void refreshUser().catch(() => {});
  };

  return (
    <V2Screen refreshing={refreshing} onRefresh={onRefresh} gap={12} contentStyle={{ paddingBottom: 120 }}>
      {/* Header (design v5): account card per app, with the level and points chips (hidden in quiet mode) */}
      <AccountHeader
        chips={
          <>
            {progress.data ? <Chip tone="ok" label={t('play.level', { level: progress.data.level })} /> : null}
            {progress.data ? <Chip tone="gold" icon="star-fill" label={String(progress.data.points)} accessibilityLabel={t('play.points', { count: progress.data.points })} /> : null}
            {learnerType ? <Chip tone={r.calm ? 'dim' : 'gold'} label={t(`learnerTypes.${learnerType}`)} /> : null}
          </>
        }
      />

      {/* Quick rows */}
      <Group>
        <SettingsRow
          icon="message"
          tone="ind"
          label={t('profile.messages')}
          sublabel={unread > 0 ? t('profile.unreadCount', { count: unread }) : undefined}
          onPress={() => router.push('/chat')}
        />
        <SettingsRow icon="award" tone="gold" label={t('engage.badges')} onPress={() => router.push('/badges')} />
        <SettingsRow icon="chart" tone="teal" label={t('platform.progressTitle')} onPress={() => router.push('/progress' as never)} />
        <SettingsRow icon="trophy" tone="gold" label={t('platform.missionsTitle')} onPress={() => router.push('/missions' as never)} />
        <SettingsRow icon="star" tone="ind" label={t('platform.ratingsTitle')} onPress={() => router.push('/ratings' as never)} />
        {expertsOn ? <SettingsRow icon="group" tone="ind" label={t('experts.title')} onPress={() => router.push('/experts')} /> : null}
        <SettingsRow icon="refresh" tone="teal" label={t('review.title')} onPress={() => router.push('/review')} />
        <SettingsRow icon="bulb" tone="gold" label={t('focus.title')} onPress={() => router.push('/focus')} />
        {(institutions.data ?? []).length > 0 ? (
          <SettingsRow icon="building" tone="teal" label={t('institution.title')} onPress={() => router.push('/institution')} />
        ) : null}
        <SettingsRow icon="language" tone="em" label={t('alphabet.title')} onPress={() => router.push('/alphabet')} />
        {quranOn ? <SettingsRow icon="book" tone="em" label={t('quranStudy.title')} onPress={() => router.push('/quran' as never)} /> : null}
        <SettingsRow icon="gauge" tone="gold" label={t('placement.title')} onPress={() => router.push('/placement')} />
        <SettingsRow icon="language" label={t('profile.accentRow')} sublabel={dialectName ?? t('play.noAccent')} />
        {offlineOn ? <SettingsRow icon="download" tone="em" label={t('profile.offlinePacks')} onPress={() => router.push('/offline')} /> : null}
      </Group>

      {dialects.data && dialects.data.length > 0 ? (
        <View style={{ gap: 8 }}>
          <Text variant="sm" tone="muted">
            {t('play.accentHint')}
          </Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
            <Chip label={t('play.noAccent')} selected={dialectId === null} onPress={() => quickUpdate({ dialect_id: null })} />
            {dialects.data.map((d) => (
              <Chip key={d.id} label={d.name} selected={dialectId === d.id} onPress={() => quickUpdate({ dialect_id: d.id })} />
            ))}
          </View>
        </View>
      ) : null}

      <Cap>{t('profile.calmPrivacy')}</Cap>
      <Group>
        {features.daily_goal ? <GoalRow value={dailyGoal} onChange={(v) => settings.mutate({ daily_goal: v })} disabled={saving_} /> : null}
        {features.quiet_mode_settings ? <QuietRow value={quietMode} onChange={(v) => settings.mutate({ quiet_mode: v })} disabled={saving_} /> : null}
        {features.grace_days ? <GraceRow value={graceEnabled} onChange={(v) => settings.mutate({ grace_days_enabled: v })} disabled={saving_} /> : null}
        {/* F-044 / F-045 reading aids */}
        <SettingsRow
          label={t('profile.showTransliteration')}
          sublabel={t('profile.showTransliterationHint')}
          trailing={<Switch value={user?.profile?.show_transliteration ?? true} onValueChange={(v) => settings.mutate({ show_transliteration: v })} label={t('profile.showTransliteration')} disabled={saving_} />}
        />
        <SettingsRow
          label={t('profile.showTashkeel')}
          sublabel={t('profile.showTashkeelHint')}
          trailing={<Switch value={user?.profile?.show_tashkeel ?? true} onValueChange={(v) => settings.mutate({ show_tashkeel: v })} label={t('profile.showTashkeel')} disabled={saving_} />}
        />
        <SettingsRow
          label={t('play.showOnBoard')}
          sublabel={t('play.showOnBoardHint')}
          trailing={<Switch value={showOnLeaderboard} onValueChange={(value) => quickUpdate({ show_on_leaderboard: value })} label={t('play.showOnBoard')} />}
        />
      </Group>

      {features.teacher_preference ? (
        <>
          <Cap>{t('profile.liveSessions')}</Cap>
          <Group>
            {features.teacher_preference ? <TeacherPrefRow value={teacherPref} onChange={(v) => settings.mutate({ teacher_gender_preference: v })} disabled={saving_} /> : null}
          </Group>
        </>
      ) : null}

      {/* Details */}
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', minHeight: 44 }}>
        <Cap>{t('profile.details')}</Cap>
        {editing ? null : <Button label={t('profile.edit')} variant="link" size="sm" onPress={() => setEditing(true)} />}
      </View>
      <Card style={{ gap: 14 }}>
        {editing ? (
          <>
            <TextField label={t('profile.name')} value={name} onChangeText={setName} error={error?.field('name')} />
            <TextField label={t('profile.phone')} value={phone} onChangeText={setPhone} keyboardType="phone-pad" error={error?.field('phone')} />
            <View style={{ flexDirection: 'row', gap: 12 }}>
              <View style={{ flex: 1 }}>
                <Button label={t('common.cancel')} variant="quiet" full onPress={() => setEditing(false)} />
              </View>
              <View style={{ flex: 1 }}>
                <Button label={t('common.save')} variant="gold" full loading={saving} onPress={saveDetails} />
              </View>
            </View>
          </>
        ) : (
          <>
            <DetailRow label={t('profile.name')} value={user?.name} />
            <DetailRow label={t('profile.email')} value={user?.email} />
            <DetailRow label={t('profile.phone')} value={user?.phone || '—'} />
          </>
        )}
      </Card>

      <Cap>{t('profile.language')}</Cap>
      <SegmentedControl
        label={t('profile.language')}
        value={lang}
        onChange={changeLanguage}
        options={enabledLanguages.map((code) => ({ value: code, label: LOCALES[code].native }))}
      />

      <Cap>{t('profile.learnerType')}</Cap>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
        {learnerType === 'child' ? (
          <Chip label={t('learnerTypes.child')} selected />
        ) : (
          LEARNER_TYPES.map((lt) => <Chip key={lt} label={t(`learnerTypes.${lt}`)} selected={learnerType === lt} onPress={() => quickUpdate({ learner_type: lt })} />)
        )}
      </View>

      {tracks.data && !LOCKED_TRACK ? (
        <>
          <Cap>{t('profile.preferredTrack')}</Cap>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
            {tracks.data.map((tr) => (
              <Chip
                key={tr.id}
                label={t(`tracks.${tr.code}`)}
                selected={preferredTrackId === tr.id}
                onPress={() => {
                  void prefsStorage.merge({ track: tr.code });
                  void quickUpdate({ preferred_track_id: tr.id });
                }}
              />
            ))}
          </View>
        </>
      ) : null}

      {/* Orders */}
      <Cap>{t('profile.orders')}</Cap>
      {orders.isLoading ? (
        <V2Loading padded={false} />
      ) : orders.isError && !orders.data ? (
        <V2Error error={orders.error} onRetry={() => orders.refetch()} />
      ) : orders.data && orders.data.length > 0 ? (
        <Card padding={0} style={{ paddingHorizontal: 14 }}>
          {orders.data.map((o, i) => (
            <View key={o.number} style={{ borderTopWidth: i === 0 ? 0 : 1, borderTopColor: c.line }}>
              <OrderRow order={o} />
            </View>
          ))}
        </Card>
      ) : (
        <Card>
          <V2Empty icon="card" title={t('profile.noOrders')} />
        </Card>
      )}

      {/* Invoices */}
      <Cap>{t('profile.invoices')}</Cap>
      {invoices.isLoading ? (
        <V2Loading padded={false} />
      ) : invoices.isError && !invoices.data ? (
        <V2Error error={invoices.error} onRetry={() => invoices.refetch()} />
      ) : invoices.data && invoices.data.length > 0 ? (
        <Card padding={0} style={{ paddingHorizontal: 14 }}>
          {invoices.data.map((inv, i) => (
            <Pressable
              key={inv.number}
              role="button"
              accessibilityLabel={`${inv.number} ${t('profile.openPdf')}`}
              onPress={() => openPdf(inv)}
              style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 60, borderTopWidth: i === 0 ? 0 : 1, borderTopColor: c.line, opacity: pressed ? 0.85 : 1 })}>
              <IconTile icon="receipt" />
              <View style={{ flex: 1 }}>
                <Text weight="medium">{inv.number}</Text>
                <Text variant="sm" tone="muted">
                  {longDate(inv.issued_at)} · {money2(inv.total)}
                </Text>
              </View>
              {openingPdf === inv.number ? <ActivityIndicator color={c.teal} /> : <Chip tone="teal" icon="download" label={t('profile.openPdf')} />}
            </Pressable>
          ))}
        </Card>
      ) : (
        <Card>
          <V2Empty icon="receipt" title={t('profile.noInvoices')} />
        </Card>
      )}

      {aiTutor ? <SettingsRow label={t('ai.title')} onPress={() => router.push('/ai-tutor')} /> : null}
      {askScholar ? <SettingsRow label={t('scholar.title')} onPress={() => router.push('/ask-a-scholar')} /> : null}
      <Button label={t('profile.logout')} icon="logout" variant="quiet" full onPress={doLogout} />
      <Button label={t('profile.logoutEverywhere')} variant="quiet" full onPress={doLogoutEverywhere} />
      {__DEV__ ? <Button label="UI kit (dev only)" icon="grid" variant="quiet" full onPress={() => router.push('/ui-kit')} /> : null}

      <View style={{ alignItems: 'center', gap: 2 }}>
        <Text variant="sm" tone="muted">
          {t('profile.version', { version: Constants.expoConfig?.version ?? '1.0.0' })}
        </Text>
        <Text variant="sm" tone="muted">
          {t('profile.server')}: {API_ORIGIN}
        </Text>
      </View>
    </V2Screen>
  );
}

function DetailRow({ label, value }: { label: string; value?: string | null }) {
  return (
    <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 16 }}>
      <Text variant="sm" tone="muted">
        {label}
      </Text>
      <Text variant="sm" weight="semibold" style={{ flexShrink: 1 }} numberOfLines={1}>
        {value}
      </Text>
    </View>
  );
}

function OrderRow({ order }: { order: Order }) {
  const { t } = useTranslation();
  const tone: ChipTone = order.status === 'paid' ? 'ok' : order.status === 'pending' ? 'gold' : order.status === 'failed' || order.status === 'cancelled' ? 'bad' : 'dim';
  return (
    <View style={{ paddingVertical: 12, gap: 4 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
        <Text weight="medium" numberOfLines={1} style={{ flex: 1 }}>
          {order.course?.title ?? order.number}
        </Text>
        <Chip tone={tone} label={t(`orderStatus.${order.status}`, { defaultValue: order.status_label })} />
      </View>
      <Text variant="sm" tone="muted">
        {order.number} · {longDate(order.created_at)} · {money2(order.total)}
      </Text>
    </View>
  );
}
