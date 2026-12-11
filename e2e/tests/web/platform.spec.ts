import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { webLogin } from '../support';
import { cleanUpPlatform, platformLearner } from '../platform-fixtures';

/** F-111 ratings, F-112 progression, F-113 objectives, F-114 missions and F-115 analytics on both websites, English and Arabic. */

const siteTrack = () => ((test.info().project.use.baseURL ?? '').includes(':8432') ? 'quran' : 'pro');

async function noAxeViolations(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);
}

test('F-111: a learner rates a graded assignment with stars and a comment', async ({ page }) => {
  const f = platformLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto('/ratings');
    const form = page.getByTestId(`rate-assignment-${f.assignment}`);
    await expect(form).toBeVisible();
    await noAxeViolations(page);
    await form.getByLabel('4 of 5 stars').check();
    await form.getByLabel(/Comment/).fill('Clear feedback, thank you.');
    await form.getByRole('button', { name: 'Send rating' }).click();
    await expect(page.getByRole('status')).toContainText('after a moderator checks it');
    await expect(page.getByTestId(`rate-assignment-${f.assignment}`)).toHaveCount(0);
  } finally {
    cleanUpPlatform(f);
  }
});

test('F-114 and F-115: missions show team totals without names, progress shows analytics (Arabic, RTL)', async ({ page }) => {
  const f = platformLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto('/missions');
    await expect(page.getByText(f.mission)).toBeVisible();
    await expect(page.getByText('Falcons: 0')).toBeVisible();
    await expect(page.getByText('Hidden Mate')).toHaveCount(0);

    await page.goto('/progress?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByTestId('learner-analytics')).toBeVisible();
    await expect(page.getByText('وقت التعلّم (تقديري)')).toBeVisible();
    await noAxeViolations(page);
  } finally {
    cleanUpPlatform(f);
  }
});

test('F-113: lesson objectives are shown on the lesson page', async ({ page }) => {
  const f = platformLearner(siteTrack());
  try {
    await webLogin(page, f.email, 'e2e-pass-123');
    await page.goto(`/learn/${f.enrollment}/lessons/${f.lesson}`);
    await expect(page.getByTestId('lesson-objectives')).toContainText('Greet a colleague');
  } finally {
    cleanUpPlatform(f);
  }
});

test('F-112: institution staff see the academic year and record end-of-year decisions', async ({ page }) => {
  const f = platformLearner(siteTrack());
  try {
    await webLogin(page, f.staff, 'e2e-pass-123');
    await page.goto(`/institution/${f.institution}`);
    await expect(page.getByTestId('academic-years')).toContainText('2026-2027');
    await expect(page.getByTestId('institution-analytics')).toBeVisible();
    await page.getByRole('link', { name: 'End-of-year decisions' }).click();
    await expect(page.getByTestId('progression-table')).toContainText('Platform L.');
    await noAxeViolations(page);
    await page.getByRole('button', { name: 'Save decisions' }).click();
    await expect(page.getByRole('status')).toContainText('decisions saved');
  } finally {
    cleanUpPlatform(f);
  }
});
