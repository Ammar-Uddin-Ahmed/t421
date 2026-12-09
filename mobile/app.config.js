const base = require('./app.json').expo;

// APP_VARIANT=pro | quran builds a single-track app; unset keeps the combined app.
const variant = process.env.APP_VARIANT === 'pro' || process.env.APP_VARIANT === 'quran' ? process.env.APP_VARIANT : null;
const META = {
  pro: { name: 'Lisan Pro', slug: 'lisan-pro', id: 'academy.lisan.pro', scheme: 'lisanpro', accent: '#3A5A50' },
  quran: { name: 'Lisan Quran', slug: 'lisan-quran', id: 'academy.lisan.quran', scheme: 'lisanquran', accent: '#187A56' },
};

// Combined app: accent is the teal token value from src/theme/tokens.ts.
const COMBINED = { name: 'Lisan', accent: '#0B5D4B' };

module.exports = () => {
  if (!variant) {
    return { expo: { ...base, extra: { ...base.extra, appProfile: { variant: 'combined', name: COMBINED.name, accent: COMBINED.accent } } } };
  }
  const m = META[variant];
  return {
    expo: {
      ...base,
      name: m.name,
      slug: m.slug,
      scheme: m.scheme,
      ios: { ...base.ios, bundleIdentifier: m.id },
      android: { ...base.android, package: m.id, adaptiveIcon: { ...base.android.adaptiveIcon, backgroundColor: m.accent } },
      extra: { ...base.extra, lockedTrack: variant, appProfile: { variant, name: m.name, accent: m.accent } },
    },
  };
};
