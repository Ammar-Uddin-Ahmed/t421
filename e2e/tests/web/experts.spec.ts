import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { childLearner, webLogin } from '../support';
import { cleanUpExperts, confirmRequest, expertWithTime, verifiedAdult } from '../features-fixtures';

/** F-110 expert booking on both websites: request a free time, the teacher confirms, the learner cancels; children refused. */

test('F-110: a learner requests an expert time, sees it confirmed and cancels it; English and Arabic', async ({ page }) => {
  const e = expertWithTime();
  const learner = verifiedAdult('experts-web');
  try {
    await webLogin(page, learner.email, 'e2e-pass-123');
    await page.goto('/experts');
    await expect(page.getByRole('heading', { name: 'Book an expert' })).toBeVisible();
    await expect(page.getByTestId('my-bookings')).toContainText('No bookings yet.');
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(results.violations.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);

    await page.getByTestId(`expert-${e.expertId}`).click();
    await expect(page.getByRole('heading', { name: e.name })).toBeVisible();
    await page.getByTestId(`slot-${e.slotId}`).check();
    await page.getByLabel('What would you like help with?').fill('Practise a short meeting introduction');
    await page.getByRole('button', { name: 'Send request' }).click();

    await expect(page.getByText('Request sent. The expert will confirm or decline it.')).toBeVisible();
    const booking = page.getByTestId('my-bookings').locator('li').first();
    await expect(booking).toHaveAttribute('data-status', 'requested');
    await expect(booking).toContainText('Waiting for the expert');

    confirmRequest(e.slotId);
    await page.reload();
    await expect(booking).toHaveAttribute('data-status', 'confirmed');

    await page.goto('/experts?lang=ar');
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await page.goto('/experts?lang=en');

    page.once('dialog', (d) => void d.accept());
    await booking.getByRole('button', { name: 'Cancel' }).click();
    await expect(page.getByTestId('my-bookings').locator('li').first()).toHaveAttribute('data-status', 'cancelled');
  } finally {
    cleanUpExperts();
  }
});

test('F-110: experts are hidden while the flag is off and refused to child accounts', async ({ page }) => {
  const learner = verifiedAdult('experts-off');
  await webLogin(page, learner.email, 'e2e-pass-123');
  const off = await page.goto('/experts');
  expect(off?.status()).toBe(404);

  const e = expertWithTime();
  try {
    await page.context().clearCookies();
    const child = childLearner();
    await webLogin(page, child.email, child.password);
    const res = await page.goto('/experts');
    expect(res?.status()).toBe(403);
    void e;
  } finally {
    cleanUpExperts();
  }
});
