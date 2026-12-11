/** A parent sees and runs a child profile's memorisation tracker (F-021). Saving needs the parent's active consent. */
import { Stack, useLocalSearchParams } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { HifzView } from '@/components/HifzView';
import { QuranGate } from '@/components/QuranStudyParts';
import { V2Screen } from '@/components/V2Screen';

export default function ChildHifzScreen() {
  const { t } = useTranslation();
  const params = useLocalSearchParams<{ id: string }>();
  return (
    <QuranGate flag="hifz_tools">
      <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
        <Stack.Screen options={{ title: t('quranStudy.childHifz') }} />
        <HifzView childId={Number(params.id) || 0} />
      </V2Screen>
    </QuranGate>
  );
}
