// What each clip says: used by the generator (the text Piper reads) and by the review page (the caption).
const fs = require('fs');
const path = require('path');

const OVERRIDES = path.join(__dirname, 'tts-overrides.json');

/** Letter names, with vowels, for the bare-letter clips (alif.mp3, ba.mp3, ...), with a Latin reading. */
const LETTER_NAMES = {
  alif: ['أَلِف', 'alif'], ba: ['بَاء', 'baa'], ta: ['تَاء', 'taa'], tha: ['ثَاء', 'thaa'], jeem: ['جِيم', 'jeem'],
  haa: ['حَاء', 'ḥaa'], kha: ['خَاء', 'khaa'], dal: ['دَال', 'daal'], dhal: ['ذَال', 'dhaal'], ra: ['رَاء', 'raa'],
  zay: ['زَاي', 'zaay'], seen: ['سِين', 'seen'], sheen: ['شِين', 'sheen'], sad: ['صَاد', 'ṣaad'], dad: ['ضَاد', 'ḍaad'],
  tah: ['طَاء', 'ṭaa'], zah: ['ظَاء', 'ẓaa'], ain: ['عَيْن', 'ʿayn'], ghain: ['غَيْن', 'ghayn'], fa: ['فَاء', 'faa'],
  qaf: ['قَاف', 'qaaf'], kaf: ['كَاف', 'kaaf'], lam: ['لَام', 'laam'], meem: ['مِيم', 'meem'], noon: ['نُون', 'noon'],
  ha: ['هَاء', 'haa'], waw: ['وَاو', 'waaw'], ya: ['يَاء', 'yaa'],
};
/** The consonant sound of each letter, for the Latin reading of vowelled clips. */
const SOUND = {
  alif: 'ʾ', ba: 'b', ta: 't', tha: 'th', jeem: 'j', haa: 'ḥ', kha: 'kh', dal: 'd', dhal: 'dh', ra: 'r', zay: 'z',
  seen: 's', sheen: 'sh', sad: 'ṣ', dad: 'ḍ', tah: 'ṭ', zah: 'ẓ', ain: 'ʿ', ghain: 'gh', fa: 'f', qaf: 'q', kaf: 'k',
  lam: 'l', meem: 'm', noon: 'n', ha: 'h', waw: 'w', ya: 'y',
};
/**
 * The exact sound of each letter, in the notation this voice was trained on (espeak-ng Arabic, as it spells letters
 * inside real words: ص s̪, ط t̪, ض dˤ, خ χ). A lone vowelled letter given as Arabic text is read as the letter's NAME
 * (صَ → "ṣaad"), so vowelled clips are given these sounds directly, as Piper phonemes: [[ s̪ˈa ]].
 * ظ: the trained notation merges it with ذ (ð), so it is given as ðˤ; check it by ear.
 */
const IPA = {
  alif: 'ʔ', ba: 'b', ta: 't', tha: 'θ', jeem: 'dʒ', haa: 'ħ', kha: 'χ', dal: 'd', dhal: 'ð', ra: 'r', zay: 'z',
  seen: 's', sheen: 'ʃ', sad: 's̪', dad: 'dˤ', tah: 't̪', zah: 'ðˤ', ain: 'ʕ', ghain: 'ɣ', fa: 'f', qaf: 'q', kaf: 'k',
  lam: 'l', meem: 'm', noon: 'n', ha: 'h', waw: 'w', ya: 'j',
};
const IPA_VOWEL = { fatha: 'a', kasra: 'i', damma: 'u' };
const VOWEL = { fatha: 'a', kasra: 'i', damma: 'u', fathatan: 'an', kasratan: 'in', dammatan: 'un', sukoon: '' };

function loadOverrides() {
  return fs.existsSync(OVERRIDES) ? JSON.parse(fs.readFileSync(OVERRIDES, 'utf8')) : {};
}

/** The Arabic text Piper reads: the override first, else the letter's name for a bare letter, else the glyph. */
function spokenText(file, glyph, overrides = loadOverrides()) {
  const o = overrides[file];
  if (typeof o === 'string') return o;
  if (o && o.text) return o.text;
  const base = file.replace(/\.mp3$/, '');
  if (LETTER_NAMES[base]) return LETTER_NAMES[base][0];
  const [letter, mark] = base.split('_');
  if (IPA[letter] && IPA_VOWEL[mark]) return `[[ ${IPA[letter]}ˈ${IPA_VOWEL[mark]} ]]`;
  return glyph;
}

/** A Latin reading of the clip, from its file name (ba_fatha.mp3 → "ba"). Null when there is no simple one. */
function latin(file) {
  const [letter, mark] = file.replace(/\.mp3$/, '').split('_');
  if (!mark) return LETTER_NAMES[letter]?.[1] ?? null;
  if (!(letter in SOUND) || !(mark in VOWEL)) return null;
  return (letter === 'alif' ? '' : SOUND[letter]) + VOWEL[mark];
}

/** True when the text is Piper phonemes ([[ ... ]]) rather than Arabic. */
const isPhonemes = (text) => /^\s*\[\[.*\]\]\s*$/.test(text);

module.exports = { isPhonemes, OVERRIDES, LETTER_NAMES, loadOverrides, spokenText, latin };
