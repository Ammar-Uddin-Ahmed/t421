/**
 * Child-only routing (mobile): while it is live, a child account is sent to the Qaida lesson player from anywhere (cold
 * start, the tabs, a deep link, a notification). Only the player and the parent's password page are open to it, and
 * that page is reached only through the player's grown-ups gate. Does nothing while child-only routing is off.
 */
import { router, useSegments } from 'expo-router';
import { useEffect } from 'react';
import { View } from 'react-native';

import { useChildOnly } from '@/qaida/childOnly';
import { useTheme } from '@/theme';

const OPEN = new Set(['kids/qaida', 'kids/grown-ups']);

export function ChildOnlyGuard() {
  const c = useTheme();
  const { active, ready } = useChildOnly();
  const path = useSegments().join('/');

  useEffect(() => {
    if (ready && active && !OPEN.has(path)) router.replace('/kids/qaida');
  }, [active, ready, path]);

  // Until the answer is known, cover the screen, so a child never glimpses the tabs on a cold start.
  if (ready && !(active && !OPEN.has(path))) return null;
  return <View pointerEvents="auto" style={{ position: 'absolute', top: 0, left: 0, right: 0, bottom: 0, backgroundColor: c.kidsGround }} />;
}
