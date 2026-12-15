import { useState, type ComponentRef, type ReactNode, type Ref } from 'react';
import { useTranslation } from 'react-i18next';
import { Pressable, TextInput, View, type KeyboardTypeOptions, type TextInputProps } from 'react-native';

import { useDirection } from '@/i18n';
import { useRiwaq, useTheme } from '@/theme';

import { IconButton } from './IconButton';
import { Icon, type IconName } from './Icon';
import { useGlassStyle } from './glass';
import { Text } from './Text';
import { IconTile } from './Surfaces';
import type { Tone } from './tones';

/**
 * Segmented control: sunk track, 48px options, the selected one is a white card. A group of buttons where one is pressed
 * (selected state), not a radio group and not tabs. If it ever switches tab panels, use the tab role and arrow keys instead.
 */
export function SegmentedControl<T extends string>({
  options,
  value,
  onChange,
  label,
}: {
  options: { value: T; label: string; icon?: IconName }[];
  value: T;
  onChange: (value: T) => void;
  label?: string;
}) {
  const c = useTheme();
  const r = useRiwaq();
  const track = useGlassStyle({ flat: true });
  const thumb = useGlassStyle({ strong: true });
  return (
    <View accessibilityLabel={label} style={{ flexDirection: 'row', gap: 4, padding: 4, borderRadius: r.calm ? 999 : 12, ...track }}>
      {options.map((o) => {
        const on = o.value === value;
        return (
          <Pressable
            key={o.value}
            onPress={() => onChange(o.value)}
            role="button"
            accessibilityLabel={o.label}
            aria-pressed={on}
            style={{
              flex: 1,
              minHeight: 48,
              borderRadius: r.calm ? 999 : 9,
              paddingHorizontal: 12,
              flexDirection: 'row',
              alignItems: 'center',
              justifyContent: 'center',
              gap: 6,
              ...(on ? thumb : {}),
            }}>
            {o.icon ? <Icon name={o.icon} size={16} color={on ? c.ink : c.ink2} /> : null}
            <Text weight={on ? 'semibold' : 'medium'} tone={on ? 'ink' : 'muted'} style={{ fontSize: 13.5, lineHeight: 18 }}>
              {o.label}
            </Text>
          </Pressable>
        );
      })}
    </View>
  );
}

/** 48x28 switch. The thumb sits at the start side when off, so it mirrors in right-to-left layouts. */
export function Switch({
  value,
  onValueChange,
  label,
  disabled = false,
}: {
  value: boolean;
  onValueChange: (value: boolean) => void;
  label: string;
  disabled?: boolean;
}) {
  const c = useTheme();
  return (
    <Pressable
      onPress={() => onValueChange(!value)}
      disabled={disabled}
      hitSlop={{ top: 10, bottom: 10, left: 4, right: 4 }}
      role="switch"
      accessibilityLabel={label}
      aria-checked={value} aria-disabled={disabled}
      style={{
        width: 48,
        height: 28,
        borderRadius: 99,
        padding: 3,
        flexDirection: 'row',
        justifyContent: value ? 'flex-end' : 'flex-start',
        backgroundColor: value ? c.teal : c.line2,
        opacity: disabled ? 0.5 : 1,
      }}>
      <View style={{ width: 22, height: 22, borderRadius: 11, backgroundColor: c.onBrand, boxShadow: '0px 1px 2px rgba(0, 0, 0, 0.2)' }} />
    </Pressable>
  );
}

export type OptionState = 'good' | 'bad';

/**
 * Radio option, 60px tall. `state` marks a quiz answer as correct or incorrect: it also shows an icon and the
 * `stateLabel` text, never colour alone.
 */
export function RadioOption({
  label,
  sublabel,
  selected = false,
  state,
  stateLabel,
  onPress,
  trailing,
  testID,
}: {
  label: string;
  sublabel?: string;
  selected?: boolean;
  state?: OptionState;
  stateLabel?: string;
  onPress?: () => void;
  trailing?: ReactNode;
  testID?: string;
}) {
  const c = useTheme();
  const r = useRiwaq();
  const bg = state === 'good' ? c.okT : state === 'bad' ? c.badT : selected ? c.tealT : c.card;
  const line = state === 'good' ? c.okLine : state === 'bad' ? c.badLine : selected ? c.teal : c.line;
  const mark = state === 'good' ? c.ok : state === 'bad' ? c.bad : null;
  return (
    <Pressable
      testID={testID}
      onPress={onPress}
      role="radio"
      accessibilityLabel={stateLabel ? `${label}, ${stateLabel}` : label}
      aria-checked={selected}
      style={{
        minHeight: 60,
        paddingVertical: 10,
        paddingHorizontal: 14,
        borderRadius: r.radius.card,
        backgroundColor: bg,
        boxShadow: selected || state ? undefined : r.lift,
        borderWidth: selected && !state ? 2 : 1.5,
        borderColor: line,
        flexDirection: 'row',
        alignItems: 'center',
        gap: 12,
      }}>
      <View
        style={{
          width: 22,
          height: 22,
          borderRadius: 11,
          backgroundColor: c.card,
          borderWidth: selected ? 7 : 2,
          borderColor: selected ? c.teal : c.line2,
        }}
      />
      <View style={{ flex: 1 }}>
        <Text weight="medium">{label}</Text>
        {sublabel ? (
          <Text variant="sm" tone="muted">
            {sublabel}
          </Text>
        ) : null}
      </View>
      {trailing}
      {mark ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4 }}>
          <Icon name={state === 'good' ? 'check' : 'x'} size={18} color={mark} />
          {stateLabel ? (
            <Text variant="sm" weight="semibold" color={mark}>
              {stateLabel}
            </Text>
          ) : null}
        </View>
      ) : null}
    </Pressable>
  );
}

/**
 * Text field, 52px tall, radius 16. The error always shows an icon and text. A password field (`secureTextEntry`) gets
 * an eye button at the end of the input that shows or hides what was typed.
 */
export function TextField({
  label,
  helper,
  error,
  inputRef,
  secureTextEntry,
  ...input
}: {
  label: string;
  helper?: string;
  error?: string;
  value?: string;
  onChangeText?: (text: string) => void;
  placeholder?: string;
  secureTextEntry?: boolean;
  keyboardType?: KeyboardTypeOptions;
  autoCapitalize?: TextInputProps['autoCapitalize'];
  autoComplete?: TextInputProps['autoComplete'];
  editable?: boolean;
  testID?: string;
  onSubmitEditing?: () => void;
  returnKeyType?: TextInputProps['returnKeyType'];
  /** iOS autofill hint (username, emailAddress, password, newPassword ...). */
  textContentType?: TextInputProps['textContentType'];
  /** Ref to the underlying input, for moving focus to the next field. */
  inputRef?: Ref<ComponentRef<typeof TextInput>>;
}) {
  const c = useTheme();
  const { isRTL } = useDirection();
  const [focused, setFocused] = useState(false);
  const r = useRiwaq();
  const glass = useGlassStyle({ strong: true, flat: true });
  const { t } = useTranslation();
  const [revealed, setRevealed] = useState(false);
  const isPassword = !!secureTextEntry;
  return (
    <View style={{ gap: 6 }}>
      <Text variant="sm" weight="semibold">
        {label}
      </Text>
      <View style={{ justifyContent: 'center' }}>
        <TextInput
          {...input}
          secureTextEntry={isPassword && !revealed}
          ref={inputRef}
          accessibilityLabel={label}
          placeholderTextColor={c.ink2}
          onFocus={() => setFocused(true)}
          onBlur={() => setFocused(false)}
          style={{
            minHeight: 52,
            paddingStart: 16,
            paddingEnd: isPassword ? 56 : 16,
            ...glass,
            borderRadius: r.radius.field,
            borderWidth: focused || error ? 2 : 1.5,
            borderColor: error ? c.bad : focused ? c.teal : c.line2,
            color: c.ink,
            fontSize: 15,
            textAlign: isRTL ? 'right' : 'left',
          }}
        />
        {isPassword ? (
          <Pressable
            onPress={() => setRevealed((v) => !v)}
            role="button"
            accessibilityLabel={revealed ? t('auth.hidePassword') : t('auth.showPassword')}
            aria-pressed={revealed}
            hitSlop={4}
            testID={input.testID ? `${input.testID}-toggle` : undefined}
            style={{ position: 'absolute', end: 4, width: 44, height: 44, alignItems: 'center', justifyContent: 'center' }}>
            <Icon name={revealed ? 'eye-off' : 'eye'} size={20} color={c.ink2} />
          </Pressable>
        ) : null}
      </View>
      {error ? (
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
          <Icon name="info" size={16} color={c.bad} />
          <Text variant="sm" tone="bad" style={{ flex: 1 }}>
            {error}
          </Text>
        </View>
      ) : helper ? (
        <Text variant="sm" tone="muted">
          {helper}
        </Text>
      ) : null}
    </View>
  );
}

/** Top bar: optional back button, a title and a trailing slot. Min height 48. */
export function TopBar({ title, onBack, backLabel, trailing }: { title?: string; onBack?: () => void; backLabel?: string; trailing?: ReactNode }) {
  return (
    <View style={{ flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 48 }}>
      {onBack ? <IconButton icon="back" label={backLabel ?? 'Back'} onPress={onBack} /> : null}
      <View style={{ flex: 1 }}>
        {title ? (
          <Text variant="h3" role="heading" numberOfLines={1}>
            {title}
          </Text>
        ) : null}
      </View>
      {trailing}
    </View>
  );
}

/** Settings row: icon tile, label, sublabel and a trailing slot (a switch, a value or the default chevron when tappable). */
export function SettingsRow({
  icon,
  tone = 'teal',
  label,
  sublabel,
  trailing,
  onPress,
}: {
  icon?: IconName;
  tone?: Tone;
  label: string;
  sublabel?: string;
  trailing?: ReactNode;
  onPress?: () => void;
}) {
  const c = useTheme();
  const body = (
    <View style={{ minHeight: 56, flexDirection: 'row', alignItems: 'center', gap: 12 }}>
      {icon ? <IconTile icon={icon} tone={tone} /> : null}
      <View style={{ flex: 1 }}>
        <Text weight="medium">{label}</Text>
        {sublabel ? (
          <Text variant="sm" tone="muted">
            {sublabel}
          </Text>
        ) : null}
      </View>
      {trailing ?? (onPress ? <Icon name="chevron" size={20} color={c.ink2} /> : null)}
    </View>
  );
  if (!onPress) return body;
  return (
    <Pressable onPress={onPress} role="button" accessibilityLabel={sublabel ? `${label}, ${sublabel}` : label} style={({ pressed }) => ({ opacity: pressed ? 0.85 : 1 })}>
      {body}
    </Pressable>
  );
}
