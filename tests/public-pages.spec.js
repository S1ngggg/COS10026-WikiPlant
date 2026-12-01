const { test, expect } = require('@playwright/test');

const publicPages = [
  ['index.php', /living world/i, 'main'],
  ['register.php', /Create an Account/i, 'form'],
  ['contribute.php', /Submit a Contribution/i, 'form'],
  ['enquiry.php', /WikiPlant Enquiry Form/i, 'form'],
  ['login.php', /Welcome Back/i, 'form'],
  ['explorer.php', /Explorer/i, 'form'],
  ['enhancement2.php', /Website Enhancements/i, 'main']
];

test.describe('WikiPlant public pages', () => {
  for (const [path, heading, requiredElement] of publicPages) {
    test(`${path} renders its main content`, async ({ page }) => {
      await page.goto(path);
      await expect(page.getByRole('heading', { name: heading }).first()).toBeVisible();
      await expect(page.locator(requiredElement).first()).toBeVisible();
    });
  }

  test('plant database search returns a matching record', async ({ page }) => {
    await page.goto('explorer.php?search=Snake%20Plant&type=all');
    await expect(page.getByText('Search Results (1)')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Snake Plant' })).toBeVisible();
    await expect(page.getByText(/Dracaena trifasciata/i)).toBeVisible();
  });

  test('protected pages redirect guests to login', async ({ page }) => {
    for (const path of ['identify.php', 'manage_users.php', 'manage_plants.php']) {
      await page.goto(path);
      await expect(page).toHaveURL(/login\.php/);
    }
  });

  test('an authenticated administrator can search the Identify database', async ({ page }) => {
    await page.goto('login.php');
    await page.locator('#loginId').fill(process.env.WIKIPLANT_ADMIN_USERNAME || 'Admin');
    await page.locator('#loginPassword').fill(process.env.WIKIPLANT_ADMIN_PASSWORD || 'Admin');
    await page.getByRole('button', { name: 'Login' }).click();
    await expect(page).toHaveURL(/admin\.php/);

    await page.goto('identify.php?plant_search=Snake%20Plant');
    await expect(page.getByRole('heading', { name: 'Search the Plant Database' })).toBeVisible();
    await expect(page.getByText('Snake Plant').first()).toBeVisible();
  });
});
