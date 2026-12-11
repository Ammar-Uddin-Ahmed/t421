import { expect, test, type Page } from '@playwright/test';
import { api } from '../support';
import { playerLearner } from '../lesson-player-fixtures';

/** F-105 lesson player in both apps (web builds): chapters, captions, transcript toggle and playlist. */

const appTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8442') ? 'quran' : 'pro');

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('F-105: chapters, transcript toggle and playlist on the lesson screen', async ({ page }) => {
  const f = playerLearner(appTrack());
  try {
    await appLogin(page, f.email);
    await page.goto(`/enrollment/${f.enrollment}/lesson/${f.lesson}`);

    await expect(page.getByTestId('lesson-chapters')).toContainText('DEMO practice');
    await expect(page.getByTestId('lesson-transcript')).toContainText('DEMO transcript for the player test');
    await page.getByTestId('transcript-toggle').click();
    await expect(page.getByText('DEMO transcript for the player test')).toHaveCount(0);

    // A chapter starts the player at that point (the video file itself is not needed for the screen to react).
    await page.getByTestId('chapter-75').click();
    await expect(page.getByTestId('lesson-video-player')).toBeVisible();

    await expect(page.getByTestId('lesson-playlist')).toBeVisible();
    await page.getByTestId(`playlist-${f.nextLesson}`).click();
    await expect(page).toHaveURL(new RegExp(`/lesson/${f.nextLesson}`));
  } finally {
    f.restore();
  }
});

test('F-105: the player API gives the caption file and resumes where the app stopped', async () => {
  const f = playerLearner(appTrack());
  const ctx = await api();
  try {
    const login = await ctx.post('api/v1/auth/login', { data: { email: f.email, password: 'e2e-pass-123', device_name: 'e2e' } });
    expect(login.ok()).toBeTruthy();
    const headers = { Authorization: `Bearer ${(await login.json()).token}`, 'X-Lisan-App': appTrack() };
    const lesson = `api/v1/enrollments/${f.enrollment}/lessons/${f.lesson}`;
    expect((await ctx.put(`${lesson}/position`, { headers, data: { position_seconds: 33 } })).ok()).toBeTruthy();
    const player = await (await ctx.get(`${lesson}/player`, { headers })).json();
    expect(player.data.resume_seconds).toBe(33);
    expect(player.data.captions[0].lang).toBe('en');
    expect(player.data.chapters.map((c: { start_seconds: number }) => c.start_seconds)).toEqual([0, 75]);
  } finally {
    await ctx.dispose();
    f.restore();
  }
});
