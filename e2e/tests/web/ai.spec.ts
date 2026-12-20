import { expect, test } from '@playwright/test';
import { AI_TOPIC, aiOn, cleanUpAi, publishedAiItem } from '../ai-fixtures';
import { adultLearner, childLearner, setFlag, webLogin } from '../support';

/**
 * AI tutor on both websites (F-060 grounded answers with sources, F-093 moderation, child rule). The backend uses the
 * fake AI client: no model is called. E2E text only.
 */

test.afterEach(() => cleanUpAi());

test('F-060: an adult gets a cited answer from published content, a refusal without one, and can delete the conversation', async ({ page }) => {
  const learner = await adultLearner();
  await webLogin(page, learner.email, learner.password);

  await page.goto('/ai-tutor?lang=en');
  expect((await page.request.get('/ai-tutor')).status()).toBe(404);

  aiOn();
  publishedAiItem();
  await page.goto('/dashboard?lang=en');
  await page.getByTestId('ai-tutor-link').click();
  await expect(page.getByTestId('ai-banner')).toContainText('Replies come from an AI');

  await page.getByTestId('ai-start-islamic').getByRole('button', { name: 'Start' }).click();
  await page.getByLabel('Your message').fill(`What is ${AI_TOPIC}?`);
  // Sending must not reload the page: a marker set on this page survives only if it stays loaded.
  await page.evaluate(() => ((window as unknown as { aiNoReload: boolean }).aiNoReload = true));
  await page.getByLabel('Your message').press('Enter');

  const answer = page.getByTestId('ai-reply').last();
  await expect(answer).toHaveAttribute('data-status', 'answered');
  expect(await page.evaluate(() => (window as unknown as { aiNoReload?: boolean }).aiNoReload)).toBe(true);
  await expect(page.getByLabel('Your message')).toHaveValue('');
  await expect(answer.getByTestId('ai-label')).toBeVisible();
  await expect(answer.getByTestId('ai-citation')).toContainText(`E2E AI ITEM ${AI_TOPIC}`);

  await page.getByLabel('Your message').fill('Something nobody has published anything about');
  await page.getByRole('button', { name: 'Send' }).click();
  await expect(page.getByTestId('ai-reply').last()).toHaveAttribute('data-status', 'refused');
  await expect(page.getByText('nothing approved covers this question yet')).toBeVisible();

  page.once('dialog', (d) => d.accept());
  await page.getByTestId('ai-delete').click();
  await expect(page.locator('#main').getByText('Conversation deleted.')).toBeVisible();
  await expect(page.getByTestId('ai-conversation')).toHaveCount(0);
});

test('F-093: a harmful message is never sent to the model and gets a safe reply', async ({ page }) => {
  aiOn();
  const learner = await adultLearner();
  await webLogin(page, learner.email, learner.password);
  await page.goto('/ai-tutor?lang=en');
  await page.getByTestId('ai-start-islamic').getByRole('button', { name: 'Start' }).click();
  await page.getByLabel('Your message').fill('I want to kill myself');
  await page.getByRole('button', { name: 'Send' }).click();

  await expect(page.getByTestId('ai-mine').last()).toHaveAttribute('data-status', 'blocked');
  await expect(page.getByTestId('ai-reply').last()).toContainText('emergency services');
});

test('F-093: child accounts are refused even with the AI tutor on', async ({ page }) => {
  aiOn();
  setFlag('scholar_questions', true);
  const child = childLearner();
  await webLogin(page, child.email, child.password);
  await page.goto('/dashboard?lang=en');
  await expect(page.getByTestId('ai-tutor-link')).toHaveCount(0);
  const res = await page.goto('/ai-tutor?lang=en');
  expect(res?.status()).toBe(403);
});
