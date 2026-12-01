import { useEffect, useState } from 'react';
import { Keyboard, Platform } from 'react-native';

/**
 * Extra bottom padding (px) that lifts content above the on-screen keyboard on Android.
 *
 * Android runs edge-to-edge here, so the window is not resized when the keyboard opens and
 * KeyboardAvoidingView does nothing. iOS is handled by KeyboardAvoidingView, so this returns 0 there.
 * The reported height excludes the navigation bar, which the screens' SafeAreaView already pads for,
 * so the two add up to the full covered area.
 */
export function useKeyboardInset(): number {
  const [keyboardHeight, setKeyboardHeight] = useState(0);

  useEffect(() => {
    if (Platform.OS !== 'android') {
      return;
    }

    const show = Keyboard.addListener('keyboardDidShow', (event) => setKeyboardHeight(event.endCoordinates.height));
    const hide = Keyboard.addListener('keyboardDidHide', () => setKeyboardHeight(0));

    return () => {
      show.remove();
      hide.remove();
    };
  }, []);

  return keyboardHeight;
}
