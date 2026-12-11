import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useInstitutions } from '@/api/hooks';
import type { InstitutionReport } from '@/api/types';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { Card, Text } from '@/ui';

/** F-072 institution portal (read-only on the phone): cohorts, learners and progress. Exports are on the website. */
export default function InstitutionScreen() {
  const { t } = useTranslation();
  const q = useInstitutions();

  if (q.isLoading) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Loading />
      </V2Screen>
    );
  }
  if (!q.data) {
    return (
      <V2Screen edges={['bottom']}>
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      </V2Screen>
    );
  }

  return (
    <V2Screen edges={['bottom']} refreshing={q.isRefetching} onRefresh={() => q.refetch()}>
      <View style={{ gap: 16 }}>
        <TwoToneHeading title={t('institution.title')} size="h2" />
        {q.data.length === 0 ? (
          <Card testID="institution-none">
            <V2Empty icon="building" title={t('institution.none')} body={t('institution.noneBody')} />
          </Card>
        ) : (
          q.data.map((inst) => <Institution key={inst.id} inst={inst} />)
        )}
      </View>
    </V2Screen>
  );
}

function Institution({ inst }: { inst: InstitutionReport }) {
  const { t } = useTranslation();
  const totals: [string, number][] = [
    [t('institution.cohorts'), inst.totals.cohorts],
    [t('institution.learners'), inst.totals.learners],
    [t('institution.completed'), inst.totals.completed],
  ];

  return (
    <View style={{ gap: 12 }}>
      <View>
        <Text variant="h3" accessibilityRole="header" testID="institution-name">{inst.name}</Text>
        <Text variant="sm" tone="muted">{[inst.country, inst.curriculum_board].filter(Boolean).join(' · ')}</Text>
      </View>
      <View style={{ flexDirection: 'row', gap: 8 }}>
        {totals.map(([label, value]) => (
          <Card key={label} padding={12} style={{ flex: 1 }} accessibilityLabel={`${label}: ${value}`}>
            <Text variant="sm" tone="muted">{label}</Text>
            <Text variant="h2">{String(value)}</Text>
          </Card>
        ))}
      </View>
      {inst.cohorts.length === 0 ? (
        <Text tone="muted">{t('institution.noCohorts')}</Text>
      ) : (
        inst.cohorts.map((c) => (
          <Card key={c.id} style={{ gap: 4 }} testID="institution-cohort">
            <Text weight="semibold">{c.name}</Text>
            <Text variant="sm" tone="muted">{c.course}</Text>
            {c.tutor ? <Text variant="sm">{t('institution.tutor', { name: c.tutor })}</Text> : null}
            <Text variant="sm">{t('institution.completedOf', { done: c.completed, total: c.learners })}</Text>
            <Text variant="sm">{t('institution.progress', { percent: c.average_progress })}</Text>
            {c.codes.length > 0 ? <Text variant="sm" tone="muted">{t('institution.codes', { codes: c.codes.map((code) => code.code).join(', ') })}</Text> : null}
          </Card>
        ))
      )}
      <Text variant="sm" tone="muted">{t('institution.exportNote')}</Text>
    </View>
  );
}
