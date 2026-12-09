import { Platform, StatusBar } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';

/**
 * Height of the system status bar / notch that content must start below.
 * Normally the safe-area inset. On Android the inset can read 0 while the status bar is drawn translucent over the app
 * (edge-to-edge), which puts headers underneath the clock and signal icons, so fall back to the status bar's own height.
 */
export function useTopInset(): number {
  const { top } = useSafeAreaInsets();
  if (Platform.OS === 'android') return Math.max(top, StatusBar.currentHeight ?? 0);
  return top;
}
