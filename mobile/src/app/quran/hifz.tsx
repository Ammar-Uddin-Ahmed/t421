/** The learner's own memorisation tracker and tests (F-019, F-021). Behind quran_reader and hifz_tools. */
import { Stack } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { HifzView } from '@/components/HifzView';
import { QuranGate } from '@/components/QuranStudyParts';
import { V2Screen } from '@/components/V2Screen';

export default function HifzScreen() {
  const { t } = useTranslation();
  return (
    <QuranGate flag="hifz_tools">
      <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
        <Stack.Screen options={{ title: t('quranStudy.hifz') }} />
        <HifzView />
      </V2Screen>
    </QuranGate>
  );
}
