import { expect, test } from '@playwright/test';
import { webLogin } from '../support';
import { cleanUpHandover, parentWithChild } from '../features-fixtures';

/**
 * A parent adds a course for their child on both websites: pick a course and group, pay at the (sandbox) checkout,
 * and the course opens in the child's kids mode as today's adventure.
 */

test('A parent pays for a course for their child and it opens in kids mode', async ({ page }) => {
  test.setTimeout(120_000);
  const family = parentWithChild();
  try {
    await webLogin(page, family.email, 'e2e-pass-123');
    await page.goto(`/parent/children/${family.childId}`);
    await expect(page.getByText(`${family.nickname} has no course yet.`, { exact: false })).toBeVisible();

    // Start from kids mode: "Add a course" asks for the parent's password, then opens the course picker.
    await page.getByTestId('open-kids-mode').click();
    await page.getByTestId('kids-add-course').click();
    await page.getByLabel('Parent password').fill('e2e-pass-123');
    await page.getByRole('button', { name: 'Continue' }).click();

    await expect(page.getByRole('heading', { name: `Add a course for ${family.nickname}` })).toBeVisible();
    const firstCourse = page.getByTestId('child-course-option').filter({ has: page.locator('[data-testid^="choose-group-"]') }).first();
    const courseTitle = (await firstCourse.getByRole('heading').first().innerText()).trim();
    await firstCourse.locator('[data-testid^="choose-group-"]').first().click();

    await expect(page).toHaveURL(/\/checkout\//);
    await expect(page.getByTestId('order-for-child')).toHaveText(new RegExp(`For ${family.nickname}`));
    await page.locator('input[name="accept_terms"]').check();
    await page.getByRole('button', { name: /^Pay / }).click();
    await page.getByRole('button', { name: /Pay now/ }).click();

    await page.getByTestId('back-to-child').click();
    await expect(page).toHaveURL(new RegExp(`/parent/children/${family.childId}$`));
    await expect(page.getByTestId('child-course').filter({ hasText: courseTitle })).toBeVisible();

    await page.getByTestId('open-kids-mode').click();
    await expect(page.getByRole('heading', { name: `Hi ${family.nickname}!` })).toBeVisible();
    await expect(page.getByText('No lesson waiting')).toHaveCount(0);
    await expect(page.getByText(courseTitle)).toBeVisible();
  } finally {
    cleanUpHandover();
  }
});
