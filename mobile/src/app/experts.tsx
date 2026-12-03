/**
 * Expert live sessions shell (design v2, mobile-07 expert half). Behind the `expert_booking` flag (off by default); with the flag off this route goes Home.
 * There is no expert data and no payments yet: filters are UI only, the list is an honest empty state and Book is not rendered.
 */
import { Redirect, router, Stack } from 'expo-router';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { ExpertFilters, ExpertsEmpty, NO_FILTERS, type ExpertFilterState } from '@/components/ExpertParts';
import { V2Screen } from '@/components/V2Screen';
import { features } from '@/lib/features';
import { TopBar } from '@/ui';

export default function ExpertsScreen() {
  const { t } = useTranslation();
  const [filters, setFilters] = useState<ExpertFilterState>(NO_FILTERS);
  if (!features.expert_booking) return <Redirect href="/" />;
  return (
    <V2Screen edges={['top', 'bottom']} gap={14}>
      <Stack.Screen options={{ headerShown: false }} />
      <TopBar title={t('experts.title')} onBack={() => (router.canGoBack() ? router.back() : router.replace('/'))} backLabel={t('common.back')} />
      <ExpertFilters value={filters} onChange={setFilters} />
      <ExpertsEmpty />
    </V2Screen>
  );
}
