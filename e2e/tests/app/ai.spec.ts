import { expect, test, type Page } from '@playwright/test';
import { AI_TOPIC, aiOn, cleanUpAi, publishedAiItem } from '../ai-fixtures';
import { adultLearner, childLearner } from '../support';

/**
 * AI tutor in both apps (F-060 grounded answers, F-037 roleplay in Lisan Pro, F-093 child rule). The backend uses the
 * fake AI client: no model is called. E2E text only.
 */

async function appLogin(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

async function open(page: Page, route: string): Promise<void> {
  await page.goto(route);
  await page.waitForLoadState('networkidle');
}

test.afterEach(() => cleanUpAi());

test('F-060: an adult opens the AI tutor from Me, gets a cited answer and deletes the conversation', async ({ page }) => {
  aiOn();
  publishedAiItem();
  const learner = await adultLearner();
  await appLogin(page, learner.email, learner.password);

  await open(page, '/profile');
  await page.getByText('AI tutor').first().click();
  await expect(page.getByText('Replies come from an AI', { exact: false }).first()).toBeVisible();

  await page.getByTestId('ai-start-islamic').getByRole('button', { name: 'Start' }).click();
  await page.getByLabel('Your reply').fill(`What is ${AI_TOPIC}?`);
  const sent = page.waitForResponse((r) => r.url().includes('/api/v1/ai/conversations/') && r.request().method() === 'POST');
  await page.getByRole('button', { name: 'Send' }).click();
  expect((await sent).status()).toBe(201);
  await expect(page.getByText(`[1] E2E AI ITEM ${AI_TOPIC}`)).toBeVisible();
  await expect(page.getByLabel('AI', { exact: true }).first()).toBeVisible();

  page.once('dialog', (d) => d.accept());
  await page.getByRole('button', { name: 'Delete', exact: true }).click();
  await expect(page.getByText('No conversations yet.')).toBeVisible();
});

test('F-037: roleplay is offered in Lisan Pro only', async ({ page }, testInfo) => {
  aiOn();
  const learner = await adultLearner();
  await appLogin(page, learner.email, learner.password);
  await open(page, '/ai-tutor');
  await expect(page.getByTestId('ai-start-islamic')).toBeVisible();

  if (testInfo.project.name === 'app-quran') {
    await expect(page.getByTestId('ai-start-arabic')).toHaveCount(0);
    return;
  }
  await page.getByText('At the cafe').click();
  await page.getByLabel('Your reply').fill('مرحبا');
  await page.getByRole('button', { name: 'Send' }).click();
  await expect(page.getByText('Welcome! What would you like to drink?')).toBeVisible();
});

test('F-093: a child never reaches the AI tutor', async ({ page }) => {
  aiOn();
  const child = childLearner();
  await appLogin(page, child.email, child.password);
  await open(page, '/ai-tutor');
  await expect(page).not.toHaveURL(/ai-tutor/);
});
