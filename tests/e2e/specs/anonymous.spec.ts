import { test, expect } from '@playwright/test';
import { expectNoA11yViolations } from '../lib/axe';

test.describe('anonymous', () => {
  test('/user/login has no WCAG 2.2 AA violations', async ({ page }, testInfo) => {
    await page.goto('/user/login');
    await expect(page.locator('input[name="name"]')).toBeVisible();
    await expectNoA11yViolations(page, testInfo, { label: 'anon-user-login', lang: 'en' });
  });

  for (const path of ['/', '/dashboard', '/node/1', '/taxonomy/term/1', '/search/node?keys=policy']) {
    test(`${path} asks for a login and shows no navigation`, async ({ page }) => {
      await page.goto(path);
      expect(new URL(page.url()).pathname).toBe('/user/login');
      await expect(page.locator('input[name="name"]')).toBeVisible();
      await expect(page.locator('a[href*="/taxonomy/term/"]')).toHaveCount(0);
    });
  }
});
