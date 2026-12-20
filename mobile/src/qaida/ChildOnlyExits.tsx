/**
 * Child-only routing: the ways out, shown only inside the player's grown-ups panel (behind the hold and the sum).
 * Switch child and back to the parent area both still ask for the parent's password (kids/grown-ups); log out ends
 * the child's session on this device.
 */
import { router } from 'expo-router';
import { View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { useAuth } from '@/auth/AuthProvider';
import { Button } from '@/ui';

export function ChildOnlyExits({ close }: { close: () => void }) {
  const { t } = useTranslation();
  const { logout } = useAuth();
  const go = (then?: 'switch') => {
    close();
    router.push(then ? { pathname: '/kids/grown-ups', params: { then } } : '/kids/grown-ups');
  };
  return (
    <View style={{ gap: 10 }} testID="qaida-exits">
      <Button label={t('qaidaPlayer.switchChild')} icon="user" variant="quiet" full onPress={() => go('switch')} testID="qaida-switch-child" />
      <Button label={t('qaidaPlayer.parentArea')} variant="quiet" full onPress={() => go()} testID="qaida-parent-area" />
      <Button label={t('qaidaPlayer.logOut')} icon="logout" variant="quiet" full onPress={() => { close(); void logout(); }} testID="qaida-logout" />
    </View>
  );
}
