import { useIsFocused } from 'expo-router';
import { StatusBar } from 'expo-status-bar';

/**
 * Light status-bar icons while the screen that renders this is focused (for screens whose top edge is a dark hero band, the
 * Lisan Pro look). The root layout's dark style comes back when the screen loses focus.
 */
export function LightStatusBar() {
  const focused = useIsFocused();
  return focused ? <StatusBar style="light" /> : null;
}
