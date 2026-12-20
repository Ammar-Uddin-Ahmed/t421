/** Makharij (F-015): Lisan's own simplified diagram (paths from the API) with numbered, labelled points. No media. */
import { useQuery } from '@tanstack/react-query';
import { Stack } from 'expo-router';
import { View } from 'react-native';
import Svg, { Circle, G, Path, Text as SvgText } from 'react-native-svg';
import { useTranslation } from 'react-i18next';

import { QuranGate } from '@/components/QuranStudyParts';
import { V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { QuranApi } from '@/lib/quranStudy';
import { useTheme } from '@/theme';
import { Card, Text } from '@/ui';

export default function MakharijScreen() {
  return (
    <QuranGate flag="qaida">
      <Makharij />
    </QuranGate>
  );
}

function Makharij() {
  const c = useTheme();
  const { t } = useTranslation();
  const q = useQuery({ queryKey: ['quran-makharij'], queryFn: QuranApi.makharij });
  const d = q.data;
  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }}>
      <Stack.Screen options={{ title: t('quranStudy.makharij') }} />
      <Text tone="muted">{t('quranStudy.makharijIntro')}</Text>
      {q.isLoading ? (
        <V2Loading />
      ) : q.isError || !d ? (
        <V2Error error={q.error} onRetry={() => q.refetch()} />
      ) : (
        <>
          <Card padding={12} testID="makharij-diagram">
            <View accessible role="img" accessibilityLabel={t('quranStudy.makharijIntro')} style={{ width: '100%', aspectRatio: 1 }}>
              <Svg viewBox="0 0 200 200" width="100%" height="100%">
                <Path d={d.outline.head} fill="#F6EFE2" stroke="#5E5E5E" strokeWidth={1.5} />
                {(['nose', 'tongue', 'throat'] as const).map((k) => <Path key={k} d={d.outline[k]} fill="none" stroke="#8A6A2B" strokeWidth={2} strokeLinecap="round" />)}
                {d.points.map((p, i) => (
                  <G key={p.key}>
                    <Circle cx={p.x} cy={p.y} r={4.5} fill={c.em} />
                    <SvgText x={p.x} y={p.y + 2} fontSize={5.5} textAnchor="middle" fill="#fff">{String(i + 1)}</SvgText>
                  </G>
                ))}
              </Svg>
            </View>
          </Card>
          {d.points.map((p, i) => (
            <Card key={p.key} padding={12} style={{ flexDirection: 'row', gap: 10, alignItems: 'center' }}>
              <Text weight="semibold" tone="em" style={{ width: 24 }}>{i + 1}</Text>
              <View style={{ flex: 1 }}>
                <Text weight="semibold">{p.name}</Text>
                <Text variant="sm" tone="muted">{p.area_name}</Text>
              </View>
              <Text arabic style={{ fontSize: 22 }}>{p.letters}</Text>
            </Card>
          ))}
          <Text variant="sm" tone="muted">{t('quranStudy.mediaPending')}</Text>
        </>
      )}
    </V2Screen>
  );
}
