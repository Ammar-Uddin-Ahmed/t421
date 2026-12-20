import { expect, test, type Page } from '@playwright/test';
import { cleanUpHandover, parentWithChild, payChildOrder } from '../features-fixtures';

/**
 * A parent adds a course for their child in both apps (web builds): pick a course and group, see the checkout for the
 * child, pay (sandbox, on the server), and the course shows on the child's page and in kids mode.
 */

async function appLogin(page: Page, email: string): Promise<void> {
  await page.goto('/login');
  await page.getByLabel('Email').fill(email);
  await page.getByRole('textbox', { name: 'Password', exact: true }).fill('e2e-pass-123');
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20_000 });
}

test('A parent adds a course for their child and it opens in kids mode', async ({ page }) => {
  test.setTimeout(180_000);
  const family = parentWithChild();
  try {
    await appLogin(page, family.email);
    await page.goto(`/parent/${family.childId}`);

    // Start from kids mode: "Add a course" asks for the parent's password, then opens the course picker.
    await page.getByTestId('open-kids-mode').click({ timeout: 30_000 });
    await page.getByTestId('kids-add-course').click({ timeout: 60_000 });
    await page.getByTestId('kids-parent-password').fill('e2e-pass-123');
    await page.getByTestId('kids-exit').click();

    const firstCourse = page.getByTestId('child-course-option').first();
    await expect(firstCourse).toBeVisible({ timeout: 30_000 });
    await firstCourse.locator('[data-testid^="choose-group-"]').first().click();
    await expect(page.getByTestId('order-for-child')).toContainText(`For ${family.nickname}`, { timeout: 30_000 });

    expect(payChildOrder(family.childId)).toBe('paid');

    await page.goto(`/parent/${family.childId}`);
    await expect(page.getByTestId('child-course').first()).toBeVisible({ timeout: 30_000 });
    await page.getByTestId('open-kids-mode').click();
    await expect(page.getByText(`Hi ${family.nickname}!`)).toBeVisible({ timeout: 60_000 });
    await expect(page.getByText('No lesson waiting')).toHaveCount(0);
  } finally {
    cleanUpHandover();
  }
});
