import { expect, test, type Page } from '@playwright/test';
import { CHROMIUM_FAKE_MIC, E2E_RECITE_AYAH, cleanUpSpeech, setTranscript, speechLearner, teacherReviews } from '../speech-fixtures';

/**
 * Speech practice in both apps (web builds, expo-audio recording on Chromium's fake microphone): F-016, F-017, F-036.
 * The Quran app recites; the Pro app practises phrases. The fake speech driver decides what was heard.
 */
test.use(CHROMIUM_FAKE_MIC);

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-016, F-017, F-036: record in the app, see the word check, send it and read the teacher feedback', async ({ page }) => {
  test.setTimeout(150_000);
  const track = appTrack();
  const learner = speechLearner(track);
  try {
    await appLogin(page, learner.email);
    await page.goto(track === 'quran' ? '/recite' : '/pronounce');
    await page.getByRole('button', { name: 'Turn on speech checking' }).click();
    await expect(page.getByText(/Speech checking is on/)).toBeVisible({ timeout: 20_000 });

    if (track === 'quran') {
      await page.getByRole('button', { name: 'Show the verses' }).click();
      await expect(page.getByTestId('voice-ayat')).toHaveText(E2E_RECITE_AYAH);
      await expect(page.getByTestId('voice-reciter')).toHaveCount(0);
      setTranscript('E2E RECITE ONE TWO THREE EXTRA');
    } else {
      for (let i = 0; i < 80; i++) {
        if ((await page.getByTestId('voice-phrase').textContent()) === learner.phraseText) break;
        await page.getByRole('button', { name: 'Next phrase' }).click();
      }
      setTranscript(`${learner.phraseText} EXTRA`);
    }

    await page.getByTestId('voice-record').click();
    await page.waitForTimeout(1500);
    await page.getByTestId('voice-record').click();
    await expect(page.getByTestId('voice-accuracy').first()).toContainText('100%', { timeout: 30_000 });
    await expect(page.getByTestId('voice-word-extra').first()).toBeVisible();

    await page.getByRole('button', { name: 'Send to my teacher' }).first().click();
    await expect(page.getByTestId('voice-sent').first()).toBeVisible({ timeout: 20_000 });
    teacherReviews(learner.email);
    await page.reload();
    await expect(page.getByTestId('voice-feedback').first()).toContainText('80 / 100', { timeout: 20_000 });
  } finally {
    cleanUpSpeech();
  }
});
