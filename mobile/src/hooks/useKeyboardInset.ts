import { useCallback, useEffect, useRef, useState } from 'react';
import { Keyboard, Platform, type LayoutChangeEvent } from 'react-native';

type Measurable = { measureInWindow: (callback: (x: number, y: number, width: number, height: number) => void) => void };

/**
 * Bottom padding (px) that keeps content above the on-screen keyboard on Android.
 *
 * Whether Android already shrinks the window for the keyboard differs between builds (Expo Go resizes it, an
 * edge-to-edge build may not). Assuming either way leaves the content hidden or adds a blank band above the
 * keyboard, so the padding is measured: how far the keyboard actually overlaps the view that gets `onLayout`.
 * Put `onLayout` on a plain View that fills the screen's content area and `inset` on it as paddingBottom (the
 * padding does not change the view's frame, so it is not counted twice).
 * iOS is handled by KeyboardAvoidingView, so `inset` is always 0 there.
 */
export function useKeyboardInset() {
  const node = useRef<Measurable | null>(null);
  const keyboardTop = useRef<number | null>(null);
  const [inset, setInset] = useState(0);

  const measure = useCallback(() => {
    const top = keyboardTop.current;
    if (Platform.OS !== 'android' || top === null || !node.current) {
      setInset(0);
      return;
    }
    node.current.measureInWindow((_x, y, _width, height) => setInset(Math.max(0, Math.round(y + height - top))));
  }, []);

  useEffect(() => {
    if (Platform.OS !== 'android') {
      return;
    }

    const show = Keyboard.addListener('keyboardDidShow', (event) => {
      keyboardTop.current = event.endCoordinates.screenY;
      measure();
    });
    const hide = Keyboard.addListener('keyboardDidHide', () => {
      keyboardTop.current = null;
      setInset(0);
    });

    return () => {
      show.remove();
      hide.remove();
    };
  }, [measure]);

  /** Re-measures whenever the view's frame changes (for example when Android resizes the window for the keyboard). */
  const onLayout = useCallback(
    (event: LayoutChangeEvent) => {
      node.current = event.currentTarget as unknown as Measurable;
      measure();
    },
    [measure],
  );

  return { onLayout, inset };
}
