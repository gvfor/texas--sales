import { test, expect } from '@playwright/test';

test.use({ storageState: 'storage/playwright/auth/operator.json' });

test.describe('Operations Portal E2E Flow', () => {
  
  test('Operator can view pending bookings', async ({ page }) => {
    const opsUrl = process.env.OPERATIONS_PORTAL_URL || 'http://localhost:8005';
    await page.goto(`${opsUrl}/dashboard`);
    
    await expect(page.locator('text=Dashboard')).toBeVisible();
    
    await page.goto(`${opsUrl}/bookings/pending`);
    await expect(page.locator('text=Pending Bookings')).toBeVisible();
  });

});
