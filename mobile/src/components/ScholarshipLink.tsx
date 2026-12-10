import { router } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { useFeature } from '@/lib/useFeature';
import { Button } from '@/ui';

/** F-098: the way to ask for a scholarship from a paid course. Only for adults, only while the scholarships flag is on. */
export function ScholarshipLink({ slug, price }: { slug: string; price: string | number }) {
  const { t } = useTranslation();
  const { user } = useAuth();
  const on = useFeature('scholarships');
  if (!on || !user || user.is_minor || Number(price) <= 0) return null;
  return (
    <Button
      label={t('scholarship.link')}
      variant="link"
      testID="scholarship-link"
      onPress={() => router.push({ pathname: '/scholarship/[slug]', params: { slug } })}
    />
  );
}
