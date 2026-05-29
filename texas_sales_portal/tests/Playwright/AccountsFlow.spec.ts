import { test, expect } from '@playwright/test';

test.use({ storageState: 'storage/playwright/auth/accountant.json' });

test.describe('Accounts Portal E2E Flow', () => {
  
  test('Accountant can manage suppliers', async ({ page }) => {
    const accountsUrl = process.env.ACCOUNTS_PORTAL_URL || 'http://localhost:8001';
    await page.goto(`${accountsUrl}/master/suppliers`);
    
    await expect(page.locator('text=Suppliers')).toBeVisible();
    
    // Add New Supplier
    await page.click('text=Add New');
    await page.fill('input[name="name"]', 'Playwright Supplier');
    await page.fill('input[name="code"]', 'PW-SUP-001');
    await page.click('button[type="submit"]');

    await expect(page.locator('text=Supplier created successfully')).toBeVisible();
  });

});
