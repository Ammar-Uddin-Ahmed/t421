import { expect, test } from '@playwright/test';

test('the app opens on its welcome screen', async ({ page }) => {
  await page.goto('/');
  await expect(page.locator('body')).not.toBeEmpty();
  await page.waitForTimeout(3000);
  console.log((await page.locator('body').innerText()).slice(0, 600));
});
