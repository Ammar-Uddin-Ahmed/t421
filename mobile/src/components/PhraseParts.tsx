import { useState } from "react";
import { Modal, Pressable, ScrollView, View } from "react-native";
import { useTranslation } from "react-i18next";

import type { Phrase } from "@/api/types";
import { features } from "@/lib/features";
import { layout, useRiwaq, useTheme } from "@/theme";

import { OrnamentEyebrow } from "./Riwaq";
import {
  Button,
  Card,
  Chip,
  Icon,
  IconButton,
  Meter,
  SegmentedControl,
  Text,
} from "@/ui";

export type AccentOption = { code: string; label: string };

const MORE = "__more";

/** Server strings can be English, Arabic or a mix. Direction follows the dominant script, whatever the UI language is. */
function textDir(value: string): "rtl" | "ltr" {
  const ar = (value.match(/[\u0600-\u06FF]/g) ?? []).length;
  const latin = (value.match(/[A-Za-z]/g) ?? []).length;
  return ar > latin ? "rtl" : "ltr";
}
const isolate = (value: string) => `\u2068${value}\u2069`;
const MAX_SHOWN = 3;

/**
 * Round action (v2 board M03): 56px on the teal tint, or 92px gold with dark ink and a 10px gold-tint ring when `main`.
 * There is no audio library yet (expo-audio needs approval), so Listen and Slow are always disabled; the note under the row says so.
 */
function RoundAction({
  icon,
  label,
  main = false,
}: {
  icon: "speaker" | "gauge" | "mic";
  label: string;
  main?: boolean;
}) {
  const c = useTheme();
  const size = main ? 92 : 56;
  return (
    <View
      accessible
      accessibilityRole="button"
      accessibilityLabel={label}
      accessibilityState={{ disabled: true }}
      style={{
        width: size,
        height: size,
        borderRadius: size / 2,
        backgroundColor: main ? c.gold : c.tealT,
        boxShadow: main ? `0px 0px 0px 10px ${c.goldT}` : undefined,
        alignItems: "center",
        justifyContent: "center",
        opacity: 0.6,
      }}
    >
      <Icon name={icon} size={main ? 36 : 24} color={main ? c.inkSurface : c.tealX} />
    </View>
  );
}

/** Collapsible word and gloss list. Renders nothing when the phrase has no words. */
export function WordByWord({
  words,
  defaultOpen = false,
}: {
  words: Phrase["words"];
  defaultOpen?: boolean;
}) {
  const c = useTheme();
  const { t } = useTranslation();
  const [open, setOpen] = useState(defaultOpen);
  if (words.length === 0) return null;
  return (
    <Card padding={0} style={{ borderRadius: 20 }}>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={t("speaking.wordByWord")}
        accessibilityState={{ expanded: open }}
        onPress={() => setOpen((v) => !v)}
        style={{
          minHeight: layout.touchTarget,
          flexDirection: "row",
          alignItems: "center",
          gap: 8,
          paddingHorizontal: 16,
        }}
      >
        <Text variant="cap" tone="muted" style={{ flex: 1 }}>
          {t("speaking.wordByWord")}
        </Text>
        <View style={{ transform: [{ rotate: open ? "180deg" : "0deg" }] }}>
          <Icon name="chevron-down" size={20} color={c.ink2} />
        </View>
      </Pressable>
      {open ? (
        <View style={{ paddingHorizontal: 16, paddingBottom: 12 }}>
          {[...words]
            .sort((a, b) => a.position - b.position)
            .map((w) => (
              <View
                key={w.position}
                style={{
                  flexDirection: "row",
                  alignItems: "center",
                  gap: 12,
                  minHeight: 44,
                  borderTopWidth: 1,
                  borderTopColor: c.line,
                }}
              >
                <Text
                  arabic
                  weight="semibold"
                  style={{
                    fontSize: 22,
                    lineHeight: 32,
                    minWidth: 80,
                    writingDirection: "rtl",
                  }}
                >
                  {w.text_ar ?? ""}
                </Text>
                <Text
                  tone="muted"
                  style={{
                    flex: 1,
                    writingDirection: textDir(w.gloss),
                    textAlign: textDir(w.gloss) === "rtl" ? "right" : "left",
                  }}
                >
                  {w.gloss}
                </Text>
              </View>
            ))}
        </View>
      ) : null}
    </Card>
  );
}

/** Optional grammar tip. It never blocks progress; "Skip tips" hides tips for the rest of the practice. */
export function PhraseTip({
  tip,
  onSkip,
}: {
  tip: string;
  onSkip?: () => void;
}) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <View
      style={{
        backgroundColor: c.goldT,
        borderColor: c.line,
        borderWidth: 1,
        borderRadius: 20,
        paddingVertical: 6,
        paddingStart: 14,
        paddingEnd: 6,
        flexDirection: "row",
        alignItems: "center",
        gap: 10,
      }}
    >
      <Icon name="bulb" size={22} color={c.goldX} />
      <View style={{ flex: 1 }}>
        <Text variant="sm" weight="semibold">
          {t("speaking.tipLabel")}
        </Text>
        <Text
          variant="sm"
          style={{
            writingDirection: textDir(tip),
            textAlign: textDir(tip) === "rtl" ? "right" : "left",
          }}
        >
          {tip}
        </Text>
      </View>
      {onSkip ? (
        <Button
          label={t("speaking.skipTips")}
          variant="link"
          size="sm"
          onPress={onSkip}
        />
      ) : null}
    </View>
  );
}

function MoreAccentsSheet({
  options,
  active,
  onPick,
  onClose,
}: {
  options: AccentOption[];
  active: string;
  onPick: (code: string) => void;
  onClose: () => void;
}) {
  const c = useTheme();
  const { t } = useTranslation();
  return (
    <Modal
      transparent
      animationType="none"
      visible
      onRequestClose={onClose}
      statusBarTranslucent
    >
      <Pressable
        accessible={false}
        onPress={onClose}
        style={{
          flex: 1,
          backgroundColor: c.overlay,
          justifyContent: "flex-end",
        }}
      >
        <Pressable
          accessible={false}
          style={{
            backgroundColor: c.paper,
            borderTopStartRadius: 24,
            borderTopEndRadius: 24,
            padding: 20,
            paddingBottom: 32,
            gap: 8,
            maxHeight: "70%",
          }}
        >
          <View style={{ flexDirection: "row", alignItems: "center", gap: 12 }}>
            <Text variant="h3" accessibilityRole="header" style={{ flex: 1 }}>
              {t("speaking.moreTitle")}
            </Text>
            <IconButton icon="x" label={t("common.close")} onPress={onClose} />
          </View>
          <ScrollView contentContainerStyle={{ gap: 8 }}>
            {options.map((o) => {
              const on = o.code === active;
              return (
                <Pressable
                  key={o.code}
                  accessibilityRole="button"
                  accessibilityState={{ selected: on }}
                  accessibilityLabel={o.label}
                  onPress={() => onPick(o.code)}
                  style={{
                    minHeight: 48,
                    flexDirection: "row",
                    alignItems: "center",
                    gap: 10,
                    paddingHorizontal: 14,
                    borderRadius: 14,
                    backgroundColor: on ? c.tealT : c.card,
                    borderWidth: 1,
                    borderColor: on ? c.teal : c.line,
                  }}
                >
                  <Text weight={on ? "semibold" : "medium"} style={{ flex: 1 }}>
                    {o.label}
                  </Text>
                  {on ? <Icon name="check" size={20} color={c.tealX} /> : null}
                </Pressable>
              );
            })}
          </ScrollView>
        </Pressable>
      </Pressable>
    </Modal>
  );
}

/**
 * The "Say it" step (design mobile-03, listen-and-read). Plain props so it can be previewed with fixtures.
 * Audio playback is not wired (needs expo-audio), so Listen and Slow down are disabled with an honest note.
 * "Hold to speak" exists only behind features.voice_scoring and is then a disabled shell (no recording behind it).
 */
export function PhraseCard({
  phrase,
  accents,
  activeAccent,
  onAccent,
  accentLoading = false,
  accentError = false,
  step,
  onNext,
  onClose,
  tipsHidden = false,
  onSkipTips,
  wordsDefaultOpen = false,
  showSpeak = features.voice_scoring,
}: {
  phrase: Phrase;
  accents: AccentOption[];
  activeAccent: string;
  onAccent: (code: string) => void;
  accentLoading?: boolean;
  accentError?: boolean;
  step: { current: number; total: number };
  onNext: () => void;
  onClose?: () => void;
  tipsHidden?: boolean;
  onSkipTips?: () => void;
  wordsDefaultOpen?: boolean;
  showSpeak?: boolean;
}) {
  const { t } = useTranslation();
  const rq = useRiwaq();
  const [sheet, setSheet] = useState(false);

  const overflow = accents.length > MAX_SHOWN;
  let shown = accents.slice(0, overflow ? MAX_SHOWN : accents.length);
  if (overflow && !shown.some((a) => a.code === activeAccent)) {
    const active = accents.find((a) => a.code === activeAccent);
    if (active) shown = [...shown.slice(0, MAX_SHOWN - 1), active];
  }
  const rest = accents.filter((a) => !shown.some((s) => s.code === a.code));
  const options = [
    ...shown.map((a) => ({ value: a.code, label: a.label })),
    ...(overflow ? [{ value: MORE, label: `+${rest.length}` }] : []),
  ];
  const isLast = step.current >= step.total;
  const audioNote = phrase.audio_url
    ? t("speaking.audioSoon")
    : t("speaking.noAudio");

  return (
    <View style={{ gap: 14 }}>
      <View style={{ flexDirection: "row", alignItems: "center", gap: 12 }}>
        {onClose ? (
          <IconButton icon="x" label={t("speaking.close")} onPress={onClose} />
        ) : null}
        <View style={{ flex: 1 }}>
          <Meter
            value={(step.current / step.total) * 100}
            tone="gold"
            label={t("speaking.stepOf", {
              current: step.current,
              total: step.total,
            })}
          />
        </View>
      </View>

      <View style={{ flexDirection: "row", alignItems: "flex-start", gap: 8 }}>
        <View style={{ paddingTop: 8 }}>
          <OrnamentEyebrow label={t("speaking.sayIt")} center={false} />
        </View>
        <View
          style={{
            marginStart: "auto",
            alignItems: "flex-end",
            gap: 2,
            flexShrink: 1,
          }}
        >
          <Chip
            tone="ind"
            icon="shield-check"
            label={t("speaking.reviewedBy", {
              name: isolate(phrase.reviewer.name),
              interpolation: { escapeValue: false },
            })}
          />
          {phrase.reviewer.credential ? (
            <Text
              variant="sm"
              tone="muted"
              style={{ writingDirection: textDir(phrase.reviewer.credential) }}
            >
              {phrase.reviewer.credential}
            </Text>
          ) : null}
        </View>
      </View>

      <View style={{ opacity: accentLoading ? 0.5 : 1, gap: 14 }}>
        <Card
          padding={0}
          style={{
            // Design v5: arch-topped phrase card in Lisan Quran, a gold top rule in Lisan Pro.
            borderTopLeftRadius: rq.calm ? 140 : rq.radius.card,
            borderTopRightRadius: rq.calm ? 140 : rq.radius.card,
            borderTopWidth: rq.calm ? 1 : 3,
            borderTopColor: rq.calm ? rq.frame : rq.goldTo,
            paddingTop: rq.calm ? 40 : 22,
            paddingBottom: 22,
            paddingHorizontal: 20,
            alignItems: "center",
            gap: 6,
            boxShadow: rq.float,
          }}
        >
          <Text
            arabic
            weight="semibold"
            align="center"
            style={{ fontSize: 64, lineHeight: 84, writingDirection: "rtl" }}
          >
            {phrase.text_ar}
          </Text>
          {phrase.transliteration ? (
            <Text
              tone="muted"
              align="center"
              style={{ fontStyle: "italic", fontSize: 17, lineHeight: 24 }}
            >
              {phrase.transliteration}
            </Text>
          ) : null}
          <Text
            weight="semibold"
            align="center"
            style={{
              fontSize: 20,
              lineHeight: 28,
              writingDirection: textDir(phrase.meaning),
            }}
          >
            {phrase.meaning}
          </Text>
        </Card>
      </View>

      {accents.length > 1 ? (
        <View style={{ gap: 6 }}>
          <SegmentedControl
            label={t("speaking.accentGroup")}
            options={options}
            value={
              options.some((o) => o.value === activeAccent) ? activeAccent : ""
            }
            onChange={(v) => (v === MORE ? setSheet(true) : onAccent(v))}
          />
          {accentError ? (
            <Text variant="sm" tone="bad" accessibilityRole="alert">
              {t("speaking.accentError")}
            </Text>
          ) : null}
        </View>
      ) : null}
      {sheet ? (
        <MoreAccentsSheet
          options={accents}
          active={activeAccent}
          onPick={(code) => {
            setSheet(false);
            onAccent(code);
          }}
          onClose={() => setSheet(false)}
        />
      ) : null}

      <View
        style={{
          flexDirection: "row",
          justifyContent: "center",
          alignItems: "center",
          gap: 28,
          marginTop: 12,
          minHeight: 112,
        }}
      >
        {showSpeak ? (
          <>
            <RoundAction icon="speaker" label={`${t("speaking.listen")}. ${audioNote}`} />
            <RoundAction main icon="mic" label={`${t("play.holdToSpeak")}. ${audioNote}`} />
          </>
        ) : (
          <RoundAction main icon="speaker" label={`${t("speaking.listen")}. ${audioNote}`} />
        )}
        <RoundAction icon="gauge" label={`${t("speaking.slowDown")}. ${audioNote}`} />
      </View>
      <Text variant="sm" tone="muted" align="center" style={{ marginTop: 2 }}>
        {showSpeak ? `${t("play.holdToSpeak")} · ${audioNote}` : audioNote}
      </Text>

      {phrase.tip && !tipsHidden ? (
        <PhraseTip tip={phrase.tip} onSkip={onSkipTips} />
      ) : null}
      <WordByWord words={phrase.words} defaultOpen={wordsDefaultOpen} />

      <Text
        variant="sm"
        tone="muted"
        align="center"
        style={{ fontVariant: ["tabular-nums"] }}
      >
        {t("speaking.stepOf", { current: step.current, total: step.total })}
      </Text>
      <Button
        label={isLast ? t("speaking.finish") : t("speaking.next")}
        variant="gold"
        size="lg"
        press
        full
        onPress={onNext}
      />
    </View>
  );
}
