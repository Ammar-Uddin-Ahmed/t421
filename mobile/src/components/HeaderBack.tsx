import { router } from 'expo-router';
import { useTranslation } from 'react-i18next';

import { IconButton } from '@/ui';

/** Back button for stack headers of routes that can be cold-loaded (Courses, Chat): goes Home when there is no history. */
export function HeaderBack() {
  const { t } = useTranslation();
  return <IconButton icon="back" label={t('common.back')} onPress={() => (router.canGoBack() ? router.back() : router.replace('/'))} />;
}
