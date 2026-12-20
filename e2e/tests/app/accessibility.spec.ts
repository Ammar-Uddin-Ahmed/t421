import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

/**
 * F-095 in the apps (web builds): with reduced motion asked for, the first screens run no animation and stay
 * accessible. On phones the same hook (useReducedMotion) reads the system setting.
 */
test.setTimeout(120_000);

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

async function expectAccessible(page: Page): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(WCAG).analyze();
  const blocking = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
  expect(blocking.map((v) => `${v.id}: ${v.help} (${v.nodes.length})`)).toEqual([]);
}

test('first screens run no animation with reduced motion and stay accessible', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  for (const route of ['/welcome', '/login', '/register']) {
    await page.goto(route);
    await page.waitForLoadState('networkidle');
    expect(await page.evaluate(() => matchMedia('(prefers-reduced-motion: reduce)').matches)).toBe(true);
    const moving = await page.evaluate(() =>
      document.getAnimations().filter((a) => Number(a.effect?.getTiming().duration ?? 0) > 1 && a.playState === 'running').length,
    );
    expect(moving, `running animations on ${route}`).toBe(0);
    await expectAccessible(page);
  }
});
