import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { childLearner, setFlag, webLogin } from '../support';
import { CHROMIUM_FAKE_MIC, E2E_RECITE_AYAH, cleanUpSpeech, setTranscript, speechLearner, teacherReviews } from '../speech-fixtures';

/**
 * Speech and voice on both websites (F-016, F-017, F-018 as recitation accuracy, F-022, F-036, F-065, F-091). The fake
 * microphone records a beep; the fake speech driver decides what was heard.
 */
test.use(CHROMIUM_FAKE_MIC);

const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

test('F-016, F-017: recite, see wrong, skipped and extra words, send to the teacher and read the feedback', async ({ page }) => {
  test.setTimeout(120_000);
  const learner = speechLearner(siteTrack());
  try {
    await webLogin(page, learner.email, 'e2e-pass-123');
    await page.goto('/recite?lang=en');
    await expect(page.getByRole('heading', { name: 'Recite and check' })).toBeVisible();
    await page.getByRole('button', { name: 'Turn on speech checking' }).click();
    await expect(page.getByText('Speech checking is on.', { exact: true })).toBeVisible();

    await page.getByRole('button', { name: 'Show the verses' }).click();
    await expect(page.getByTestId('voice-ayat')).toHaveText(E2E_RECITE_AYAH);
    await expect(page.getByTestId('voice-reciter')).toHaveCount(0); // no licensed recitation imported: no compare

    setTranscript('E2E RECITE WON THREE EXTRA');
    await page.getByTestId('voice-record').click();
    await page.waitForTimeout(1500);
    await page.getByTestId('voice-record').click();

    const card = page.getByTestId('voice-recording').first();
    await expect(card.getByTestId('voice-accuracy')).toBeVisible({ timeout: 20_000 });
    await expect(card.locator('[data-status="extra"]')).toHaveCount(1);
    await expect(card.locator('[data-status="skipped"], [data-status="wrong"]')).not.toHaveCount(0);
    await expect(card.getByText('This is not a tajweed score')).toBeVisible();

    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);

    await card.getByRole('button', { name: 'Send to my teacher' }).click();
    await expect(page.getByTestId('voice-sent')).toBeVisible({ timeout: 20_000 });
    teacherReviews(learner.email);
    await page.reload();
    await expect(page.getByTestId('voice-feedback')).toContainText('Tajweed (teacher): 80 / 100');
    await expect(page.getByTestId('voice-feedback')).toContainText('E2E feedback: lengthen the madd');

    page.once('dialog', (d) => void d.accept());
    await page.getByRole('button', { name: 'Delete recording' }).click();
    await expect(page.getByText('Recording deleted.')).toBeVisible();
    await expect(page.getByTestId('voice-recording')).toHaveCount(0);

    await page.goto('/recite?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('heading', { name: 'اتلُ وتحقّق' })).toBeVisible();
    await page.goto('/recite?lang=en');
  } finally {
    cleanUpSpeech();
  }
});

test('F-022 and F-065: find a verse by voice and open lessons by voice command', async ({ page }) => {
  test.setTimeout(120_000);
  const learner = speechLearner(siteTrack());
  try {
    await webLogin(page, learner.email, 'e2e-pass-123');
    await page.goto('/recite?lang=en');
    await page.getByRole('button', { name: 'Turn on speech checking' }).click();

    setTranscript('RECITE ONE');
    await page.getByRole('button', { name: 'Search by voice' }).click();
    await page.waitForTimeout(1000);
    await page.getByRole('button', { name: 'Stop and search' }).click();
    await expect(page.getByTestId('voice-search-result').first()).toContainText('1:1', { timeout: 20_000 });
    await page.getByRole('button', { name: 'Recite this verse' }).first().click();
    await expect(page.getByTestId('voice-ayat')).toHaveText(E2E_RECITE_AYAH);

    setTranscript('open lessons');
    await page.getByRole('button', { name: 'Voice command' }).click();
    await page.waitForTimeout(1000);
    await page.getByRole('button', { name: 'Stop listening' }).click();
    await expect(page).toHaveURL(/\/dashboard|\/kids/, { timeout: 20_000 });
  } finally {
    cleanUpSpeech();
  }
});

test('F-036: say a reviewed phrase and see every word heard', async ({ page }) => {
  test.setTimeout(120_000);
  const learner = speechLearner(siteTrack());
  try {
    await webLogin(page, learner.email, 'e2e-pass-123');
    await page.goto('/pronounce?lang=en');
    await page.getByRole('button', { name: 'Turn on speech checking' }).click();
    for (let i = 0; i < 80; i++) {
      if ((await page.getByTestId('voice-phrase').textContent()) === learner.phraseText) break;
      await page.getByRole('button', { name: 'Next phrase' }).click();
    }
    await expect(page.getByTestId('voice-phrase')).toHaveText(learner.phraseText);

    setTranscript(learner.phraseText);
    await page.getByTestId('voice-record').click();
    await page.waitForTimeout(1200);
    await page.getByTestId('voice-record').click();
    await expect(page.getByTestId('voice-accuracy').first()).toHaveText('100%', { timeout: 20_000 });
  } finally {
    cleanUpSpeech();
  }
});

test('F-091: a child account is never offered upload or speech checking, and the pages stay hidden while the flag is off', async ({ page }) => {
  const child = childLearner('Speech Child');
  setFlag('voice_scoring', true);
  try {
    await webLogin(page, child.email, child.password);
    await page.goto('/pronounce?lang=en');
    await expect(page.getByTestId('voice-child-notice')).toBeVisible();
    await expect(page.getByTestId('voice-consent')).toHaveCount(0);
  } finally {
    setFlag('voice_scoring', false);
  }
  const res = await page.goto('/recite');
  expect(res?.status()).toBe(404);
});
