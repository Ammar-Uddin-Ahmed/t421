import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';
import { adultLearner, webLogin } from '../support';

/**
 * F-095 on both websites: the skip link is the first keyboard stop and moves focus to the main content, and visitors
 * who ask for reduced motion get no running animations or transitions.
 */

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

async function expectAccessible(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${v.help} (${v.nodes.length})`)).toEqual([]);
}

async function expectSkipLinkWorks(page: Page, label: string): Promise<void> {
  await page.keyboard.press('Tab');
  const skip = page.getByTestId('skip-link');
  await expect(skip, `skip link focused first on ${page.url()}`).toBeFocused();
  await expect(skip).toHaveText(label);
  await expect(skip).toBeInViewport();
  await page.keyboard.press('Enter');
  await expect(page.locator('main#main')).toBeFocused();
}

for (const lang of ['en', 'ar'] as const) {
  const label = lang === 'ar' ? 'انتقل إلى المحتوى الرئيسي' : 'Skip to main content';

  test(`the skip link is the first stop and jumps to the main content (${lang})`, async ({ page }) => {
    for (const path of ['/', '/login', '/register']) {
      await page.goto(`${path}?lang=${lang}`);
      await expectSkipLinkWorks(page, label);
    }

    const learner = await adultLearner();
    await webLogin(page, learner.email, learner.password);
    for (const path of ['/dashboard', '/account']) {
      await page.goto(`${path}?lang=${lang}`);
      await expectSkipLinkWorks(page, label);
      await expectAccessible(page);
    }
  });
}

test('pages run no animation for visitors who ask for reduced motion', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  for (const path of ['/', '/login', '/third-parties']) {
    await page.goto(path);
    const moving = await page.evaluate(() =>
      document.getAnimations().filter((a) => Number(a.effect?.getTiming().duration ?? 0) > 1 && a.playState === 'running').length,
    );
    expect(moving, `running animations on ${path}`).toBe(0);
    expect(await page.evaluate(() => getComputedStyle(document.documentElement).scrollBehavior)).not.toBe('smooth');
  }
});

test('with motion allowed the decorative art may still turn (reduced motion is opt in)', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'no-preference' });
  await page.goto('/');
  const duration = await page.evaluate(() => {
    const art = document.querySelector('.art-medallion-solo, .seal-art, .star-pattern .art-medallion');
    return art ? getComputedStyle(art).animationDuration : null;
  });
  test.skip(duration === null, 'no turning art on this home page');
  expect(duration).toBe('180s');
});
