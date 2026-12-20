import { router, Stack } from 'expo-router';
import { useMemo, useState } from 'react';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { FeatureGate } from '@/components/FeatureGate';
import { TwoToneHeading } from '@/components/Riwaq';
import { V2Empty, V2Error, V2Loading, V2Screen } from '@/components/V2Screen';
import { CONTENT_GROUPS, filterContent, useContentList, type ContentCardItem, type ContentGroup } from '@/lib/religiousContent';
import { Button, Card, Chip, Text, TextField } from '@/ui';

/** Cards shown at first and added by "Load more". */
const PAGE = 20;

/**
 * Religious content list (board tooling, both apps), the phone version of the web content page: every published item,
 * newest first, with search and the same category tabs. Opens only while the religious_content server flag is on.
 */
export default function GuardedContentList() {
  return (
    <FeatureGate name="religious_content" fallback="/">
      <ContentList />
    </FeatureGate>
  );
}

function ContentList() {
  const { t } = useTranslation();
  const list = useContentList();
  const [tab, setTab] = useState<'all' | ContentGroup>('all');
  const [query, setQuery] = useState('');
  const [shown, setShown] = useState(PAGE);
  const matches = useMemo(() => filterContent(list.data ?? [], tab, query), [list.data, tab, query]);

  const choose = (next: 'all' | ContentGroup) => {
    setTab(next);
    setShown(PAGE);
  };

  return (
    <V2Screen edges={[]} gap={12} contentStyle={{ paddingBottom: 48 }} refreshing={list.isRefetching} onRefresh={() => list.refetch()}>
      <Stack.Screen options={{ title: t('religiousContent.title') }} />
      <TwoToneHeading eyebrow={t('religiousContent.verified')} title={t('religiousContent.title')} size="h2" />
      <Text tone="muted">{t('religiousContent.intro')}</Text>
      {list.isLoading ? (
        <V2Loading />
      ) : list.isError ? (
        <V2Error error={list.error} onRetry={() => list.refetch()} />
      ) : (list.data ?? []).length === 0 ? (
        <V2Empty icon="book" title={t('religiousContent.empty')} />
      ) : (
        <>
          <TextField label={t('religiousContent.search')} value={query} onChangeText={(v) => { setQuery(v); setShown(PAGE); }} returnKeyType="search" testID="content-search" />
          <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }} accessibilityRole="tablist">
            {CONTENT_GROUPS.map((g) => (
              <Chip key={g} label={t(`religiousContent.tabs.${g}`)} selected={tab === g} onPress={() => choose(g)} testID={`content-tab-${g}`} />
            ))}
          </View>
          <Text variant="sm" tone="muted">{t('religiousContent.count', { count: matches.length })}</Text>
          {matches.length === 0 ? (
            <V2Empty icon="search" title={t('religiousContent.noMatch')} />
          ) : (
            matches.slice(0, shown).map((item) => <ContentCardView key={item.id} item={item} />)
          )}
          {matches.length > shown ? (
            <Button label={t('religiousContent.loadMore')} variant="quiet" onPress={() => setShown((n) => n + PAGE)} testID="content-more" />
          ) : null}
        </>
      )}
    </V2Screen>
  );
}

function ContentCardView({ item }: { item: ContentCardItem }) {
  const { t } = useTranslation();
  const open = () => router.push({ pathname: '/content/[id]', params: { id: String(item.id) } });
  return (
    <Card padding={14} style={{ gap: 8 }} onPress={open} accessibilityLabel={`${item.title}. ${t('religiousContent.readMore')}`}>
      <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 6 }}>
        <Chip label={item.area_label} tone="em" />
        {item.collection ? <Chip label={item.collection} /> : null}
        {item.is_demo ? <Chip label={t('content.demo')} tone="gold" /> : null}
      </View>
      <Text weight="semibold" variant="h3">{item.title}</Text>
      {item.arabic ? (
        <Text arabic align="end" numberOfLines={3} style={{ writingDirection: 'rtl', lineHeight: 30 }}>{item.arabic}</Text>
      ) : null}
      <Text numberOfLines={4} style={{ lineHeight: 24 }}>{item.text}</Text>
      {item.grade ? <Text variant="sm" tone="muted" numberOfLines={2}>{item.grade}</Text> : null}
      <Text weight="semibold" tone="teal">{t('religiousContent.readMore')}</Text>
    </Card>
  );
}
