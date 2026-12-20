/** Qaida pathway (F-013) built from the alphabet: letters, shapes, vowels, tanween, sukun, shadda, long vowels. */
import { useQuery } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Text } from '@/ui';

export default function QaidaScreen() {
  return (
    <QuranGate flag="qaida">
      <Qaida />
    </QuranGate>
  );
}

function Qaida() {
  const c = useTheme();
  const { t } = useTranslation();
  const q = useQuery({ queryKey: ['quran-qaida'], queryFn: QuranApi.qaida });
  return (
    <V2Screen edges={[]} gap={14} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.qaida') }} />
      <Text variant="sm" tone="muted">{t('quranStudy.mediaPending')}</Text>
      {q.isLoading ? (
        <V2Loading />
      ) : q.isError || !q.data ? (
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      ) : (
        q.data.map((lesson, i) => (
          <View key={lesson.key} style={{ gap: 6 }} testID={`qaida-${lesson.key}`}>
            <Text variant="h3" role="heading">{i + 1}. {lesson.title}</Text>
            <Text variant="sm" tone="muted">{lesson.intro}</Text>
            <View style={{ direction: 'rtl', flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
              {lesson.items.map((item, j) => (
                <View key={j} accessible accessibilityLabel={`${item.text}, ${item.label}`} style={{ minWidth: 76, padding: 8, borderRadius: 14, backgroundColor: c.card, borderWidth: 1, borderColor: c.line, alignItems: 'center' }}>
                  <Text arabic style={{ fontSize: 26, lineHeight: 44 }}>{item.text}</Text>
                  <Text variant="sm" tone="muted">{item.label}</Text>
                </View>
              ))}
            </View>
          </View>
        ))
      )}
    </V2Screen>
  );
}
