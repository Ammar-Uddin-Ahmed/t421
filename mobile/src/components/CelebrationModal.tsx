import { useEffect, useState } from 'react';
import { AccessibilityInfo, Animated, Easing, Modal, Pressable, View } from 'react-native';
import { useTranslation } from 'react-i18next';

import { ArchBadge, OrnamentEyebrow } from '@/components/Riwaq';
import { useRiwaq, useTheme } from '@/theme';
import { type IconName, Button, StarPattern, Text } from '@/ui';

/**
 * A celebration for a reached goal or an earned reward: an arch medallion with the icon, an ornament eyebrow, a title, a
 * short message and one button that closes it. It fades in and the card rises gently; it stays still when the system asks
 * to reduce motion. Tapping outside the card, the back button or the button closes it.
 *
 *   <CelebrationModal visible={open} onClose={() => setOpen(false)} icon="trophy" title="Goal reached" body="Well done!" />
 */
export function CelebrationModal({
  visible,
  onClose,
  title,
  body,
  icon = 'trophy',
  eyebrow,
  actionLabel,
  testID,
}: {
  visible: boolean;
  onClose: () => void;
  title: string;
  body?: string;
  icon?: IconName;
  eyebrow?: string;
  actionLabel?: string;
  testID?: string;
}) {
  const c = useTheme();
  const r = useRiwaq();
  const { t } = useTranslation();
  const [reduceMotion, setReduceMotion] = useState(false);
  const [progress] = useState(() => new Animated.Value(0));

  useEffect(() => {
    AccessibilityInfo.isReduceMotionEnabled()
      .then(setReduceMotion)
      .catch(() => {});
    const sub = AccessibilityInfo.addEventListener('reduceMotionChanged', setReduceMotion);
    return () => sub.remove();
  }, []);

  useEffect(() => {
    if (!visible) {
      progress.setValue(0);
      return;
    }
    if (reduceMotion) {
      progress.setValue(1);
      return;
    }
    Animated.timing(progress, { toValue: 1, duration: 420, easing: Easing.out(Easing.back(1.6)), useNativeDriver: true }).start();
  }, [visible, reduceMotion, progress]);

  const scale = progress.interpolate({ inputRange: [0, 1], outputRange: [0.86, 1] });
  const translateY = progress.interpolate({ inputRange: [0, 1], outputRange: [24, 0] });

  return (
    <Modal visible={visible} transparent animationType="fade" statusBarTranslucent onRequestClose={onClose}>
      <Pressable
        accessibilityLabel={t('common.close')}
        onPress={onClose}
        style={{ flex: 1, backgroundColor: 'rgba(10, 20, 16, 0.55)', alignItems: 'center', justifyContent: 'center', padding: 24 }}>
        <Animated.View style={{ width: '100%', maxWidth: 380, opacity: progress, transform: [{ scale }, { translateY }] }}>
          <Pressable
            onPress={() => {}}
            testID={testID}
            accessibilityViewIsModal
            role="alert"
            style={{
              backgroundColor: c.card,
              borderRadius: r.radius.card,
              overflow: 'hidden',
              shadowColor: '#000',
              shadowOpacity: 0.25,
              shadowRadius: 24,
              shadowOffset: { width: 0, height: 12 },
              elevation: 12,
            }}>
            {/* Ornament band behind the medallion */}
            <View style={{ height: 132, backgroundColor: r.accentTint, overflow: 'hidden', alignItems: 'center', justifyContent: 'flex-end' }}>
              <StarPattern light medallion="center" />
              <View style={{ marginBottom: -28 }}>
                <ArchBadge icon={icon} size={76} />
              </View>
            </View>
            <View style={{ paddingHorizontal: 24, paddingTop: 40, paddingBottom: 24, gap: 10, alignItems: 'center' }}>
              {eyebrow ? <OrnamentEyebrow label={eyebrow} center /> : null}
              <Text variant="h2" align="center">{title}</Text>
              {body ? <Text tone="muted" align="center">{body}</Text> : null}
              <View style={{ alignSelf: 'stretch', marginTop: 8 }}>
                <Button label={actionLabel ?? t('common.continue')} variant="gold" full onPress={onClose} testID={testID ? `${testID}-close` : undefined} />
              </View>
            </View>
          </Pressable>
        </Animated.View>
      </Pressable>
    </Modal>
  );
}
