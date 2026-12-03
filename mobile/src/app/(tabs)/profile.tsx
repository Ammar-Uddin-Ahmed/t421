import Constants from 'expo-constants';
import { router } from 'expo-router';
import { useState } from 'react';
import { ActivityIndicator, Alert, Platform, Pressable, Switch, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ApiError } from '@/api/client';
import { useDialects, useInvoices, useOrders, useTracks } from '@/api/hooks';
import type { Invoice, LearnerType, Order } from '@/api/types';
import { useAuth } from '@/auth/AuthProvider';
import { Button } from '@/components/Button';
import { Icon } from '@/components/Icon';
import { Avatar, Card, Chip, Divider, Pill, SectionHeader } from '@/components/primitives';
import { PageHeader, Screen } from '@/components/Screen';
import { SegmentedControl } from '@/components/SegmentedControl';
import { EmptyState, ErrorState, LoadingState } from '@/components/States';
import { Text } from '@/components/Text';
import { TextField } from '@/components/TextField';
import { setLanguage, useDirection, type Language } from '@/i18n';
import { API_ORIGIN } from '@/lib/config';
import { longDate, money2 } from '@/lib/format';
import { openInvoicePdf } from '@/lib/invoices';
import { prefsStorage } from '@/lib/storage';
import { space, trackPalette, useTheme, useThemeContext } from '@/theme';

const LEARNER_TYPES: LearnerType[] = ['professional', 'child', 'general'];

function confirm(title: string, message: string, cancel: string): Promise<boolean> {
  if (Platform.OS === 'web') return Promise.resolve(window.confirm(message));
  return new Promise((resolve) =>
    Alert.alert(title, message, [
      { text: cancel, style: 'cancel', onPress: () => resolve(false) },
      { text: title, style: 'destructive', onPress: () => resolve(true) },
    ]),
  );
}

export default function Profile() {
  const colors = useTheme();
  const { t } = useTranslation();
  const { lang } = useDirection();
  const { mode, setMode } = useThemeContext();
  const { user, updateProfile, logout, refreshUser } = useAuth();
  const tracks = useTracks();
  const dialects = useDialects();
  const orders = useOrders();
  const invoices = useInvoices();

  const [editing, setEditing] = useState(false);
  const [name, setName] = useState(user?.name ?? '');
  const [phone, setPhone] = useState(user?.phone ?? '');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const [openingPdf, setOpeningPdf] = useState<string | null>(null);

  const learnerType = user?.profile?.learner_type ?? null;
  const preferredTrackId = user?.profile?.preferred_track_id ?? null;
  const dialectId = user?.profile?.dialect_id ?? null;
  const showOnLeaderboard = user?.profile?.show_on_leaderboard ?? true;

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

  const refreshing = orders.isRefetching || invoices.isRefetching;
  const onRefresh = () => {
    void orders.refetch();
    void invoices.refetch();
    void refreshUser().catch(() => {});
  };

  return (
    <Screen tabs refreshing={refreshing} onRefresh={onRefresh}>
      <PageHeader title={t('profile.title')} />

      <Card style={{ flexDirection: 'row', alignItems: 'center', gap: space.md }}>
        <Avatar label={user?.initials || '·'} size={64} color={colors.onBrand} background={colors.btn} />
        <View style={{ flex: 1 }}>
          <Text variant="title" weight="bold" color={colors.ink} style={{ letterSpacing: -0.3 }}>
            {user?.name}
          </Text>
          <Text variant="small" muted>
            {user?.email}
          </Text>
          {learnerType ? <Pill label={t(`learnerTypes.${learnerType}`)} style={{ marginTop: 6 }} /> : null}
        </View>
      </Card>

      {/* Details */}
      <View>
        <SectionHeader title={t('profile.details')} action={editing ? undefined : t('profile.edit')} onAction={() => setEditing(true)} />
        <Card style={{ gap: space.md }}>
          {editing ? (
            <>
              <TextField label={t('profile.name')} value={name} onChangeText={setName} error={error?.field('name')} />
              <TextField label={t('profile.phone')} value={phone} onChangeText={setPhone} keyboardType="phone-pad" error={error?.field('phone')} />
              <View style={{ flexDirection: 'row', gap: space.sm }}>
                <Button title={t('common.cancel')} variant="secondary" onPress={() => setEditing(false)} style={{ flex: 1 }} />
                <Button title={t('common.save')} onPress={saveDetails} loading={saving} style={{ flex: 1 }} />
              </View>
            </>
          ) : (
            <>
              <DetailRow label={t('profile.name')} value={user?.name} />
              <Divider />
              <DetailRow label={t('profile.email')} value={user?.email} />
              <Divider />
              <DetailRow label={t('profile.phone')} value={user?.phone || '—'} />
            </>
          )}
        </Card>
      </View>

      {dialects.data && dialects.data.length > 0 ? (
        <View>
          <SectionHeader title={t('play.accent')} />
          <Text variant="small" muted style={{ marginBottom: space.xs }}>
            {t('play.accentHint')}
          </Text>
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: space.xs }}>
            <Chip label={t('play.noAccent')} selected={dialectId === null} onPress={() => quickUpdate({ dialect_id: null })} />
            {dialects.data.map((d) => (
              <Chip key={d.id} label={d.name} selected={dialectId === d.id} onPress={() => quickUpdate({ dialect_id: d.id })} />
            ))}
          </View>
        </View>
      ) : null}

      <Card style={{ flexDirection: 'row', alignItems: 'center', gap: space.sm }}>
        <View style={{ flex: 1 }}>
          <Text weight="bold" color={colors.ink}>
            {t('play.showOnBoard')}
          </Text>
          <Text variant="small" muted>
            {t('play.showOnBoardHint')}
          </Text>
        </View>
        <Switch
          accessibilityLabel={t('play.showOnBoard')}
          value={showOnLeaderboard}
          onValueChange={(value) => quickUpdate({ show_on_leaderboard: value })}
        />
      </Card>

      {/* Language */}
      <View>
        <SectionHeader title={t('profile.language')} />
        <SegmentedControl
          value={lang}
          onChange={changeLanguage}
          options={[
            { value: 'en', label: 'English' },
            { value: 'ar', label: 'العربية' },
          ]}
        />
      </View>

      {/* Appearance */}
      <View>
        <SectionHeader title={t('profile.appearance')} />
        <SegmentedControl
          value={mode}
          onChange={setMode}
          options={[
            { value: 'system', label: t('profile.themeSystem') },
            { value: 'light', label: t('profile.themeLight') },
            { value: 'dark', label: t('profile.themeDark') },
          ]}
        />
      </View>

      {/* Learner type & track */}
      <View>
        <SectionHeader title={t('profile.learnerType')} />
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: space.xs }}>
          {LEARNER_TYPES.map((lt) => (
            <Chip key={lt} label={t(`learnerTypes.${lt}`)} selected={learnerType === lt} onPress={() => quickUpdate({ learner_type: lt })} />
          ))}
        </View>
      </View>

      {tracks.data ? (
        <View>
          <SectionHeader title={t('profile.preferredTrack')} />
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: space.xs }}>
            {tracks.data.map((tr) => (
              <Chip
                key={tr.id}
                label={t(`tracks.${tr.code}`)}
                color={trackPalette(tr.code, colors).main}
                selected={preferredTrackId === tr.id}
                onPress={() => {
                  void prefsStorage.merge({ track: tr.code });
                  void quickUpdate({ preferred_track_id: tr.id });
                }}
              />
            ))}
          </View>
        </View>
      ) : null}

      {/* Orders */}
      <View>
        <SectionHeader title={t('profile.orders')} />
        {orders.isLoading ? (
          <LoadingState style={{ paddingVertical: space.md }} />
        ) : orders.isError && !orders.data ? (
          <ErrorState error={orders.error} onRetry={() => orders.refetch()} />
        ) : orders.data && orders.data.length > 0 ? (
          <Card padded={false}>
            {orders.data.map((o, i) => (
              <View key={o.number}>
                {i > 0 ? <Divider /> : null}
                <OrderRow order={o} />
              </View>
            ))}
          </Card>
        ) : (
          <EmptyState icon="card-outline" title={t('profile.noOrders')} />
        )}
      </View>

      {/* Invoices */}
      <View>
        <SectionHeader title={t('profile.invoices')} />
        {invoices.isLoading ? (
          <LoadingState style={{ paddingVertical: space.md }} />
        ) : invoices.isError && !invoices.data ? (
          <ErrorState error={invoices.error} onRetry={() => invoices.refetch()} />
        ) : invoices.data && invoices.data.length > 0 ? (
          <Card padded={false}>
            {invoices.data.map((inv, i) => (
              <View key={inv.number}>
                {i > 0 ? <Divider /> : null}
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={`${inv.number} ${t('profile.openPdf')}`}
                  onPress={() => openPdf(inv)}
                  style={({ pressed }) => ({ flexDirection: 'row', alignItems: 'center', gap: space.sm, padding: space.md, opacity: pressed ? 0.7 : 1 })}>
                  <View style={{ width: 38, height: 38, borderRadius: 12, backgroundColor: colors.brandSoft, alignItems: 'center', justifyContent: 'center' }}>
                    <Icon name="document-text-outline" size={18} color={colors.brand} />
                  </View>
                  <View style={{ flex: 1 }}>
                    <Text weight="semibold">{inv.number}</Text>
                    <Text variant="small" muted>
                      {longDate(inv.issued_at)} · {money2(inv.total)}
                    </Text>
                  </View>
                  {openingPdf === inv.number ? (
                    <ActivityIndicator color={colors.brand} />
                  ) : (
                    <Pill label={t('profile.openPdf')} icon="download-outline" />
                  )}
                </Pressable>
              </View>
            ))}
          </Card>
        ) : (
          <EmptyState icon="receipt-outline" title={t('profile.noInvoices')} />
        )}
      </View>

      <Button title={t('profile.logout')} variant="secondary" icon="log-out-outline" iconDirectional onPress={doLogout} full />
      {__DEV__ ? <Button title="UI kit (dev only)" variant="secondary" icon="color-palette-outline" onPress={() => router.push('/ui-kit')} full /> : null}

      <View style={{ alignItems: 'center', gap: 2 }}>
        <Text variant="caption" muted>
          {t('profile.version', { version: Constants.expoConfig?.version ?? '1.0.0' })}
        </Text>
        <Text variant="caption" color={colors.subtle}>
          {t('profile.server')}: {API_ORIGIN}
        </Text>
      </View>
    </Screen>
  );
}

function DetailRow({ label, value }: { label: string; value?: string | null }) {
  return (
    <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: space.md }}>
      <Text variant="small" muted>
        {label}
      </Text>
      <Text variant="small" weight="semibold" style={{ flexShrink: 1 }} numberOfLines={1}>
        {value}
      </Text>
    </View>
  );
}

function OrderRow({ order }: { order: Order }) {
  const colors = useTheme();
  const { t } = useTranslation();
  const statusColor =
    order.status === 'paid' ? [colors.success, colors.successTint]
    : order.status === 'pending' ? [colors.warning, colors.warningTint]
    : order.status === 'failed' || order.status === 'cancelled' ? [colors.danger, colors.dangerTint]
    : [colors.muted, colors.surface2];
  return (
    <View style={{ padding: space.md, gap: 4 }}>
      <View style={{ flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: space.sm }}>
        <Text weight="semibold" numberOfLines={1} style={{ flex: 1 }}>
          {order.course?.title ?? order.number}
        </Text>
        <Pill label={t(`orderStatus.${order.status}`, { defaultValue: order.status_label })} color={statusColor[0]} background={statusColor[1]} />
      </View>
      <Text variant="small" muted>
        {order.number} · {longDate(order.created_at)} · {money2(order.total)}
      </Text>
    </View>
  );
}
