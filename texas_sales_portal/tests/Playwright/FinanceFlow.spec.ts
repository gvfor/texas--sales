import { test, expect } from '@playwright/test';

test.describe('Finance & Receipts Flow', () => {
    test.use({ storageState: 'storage/playwright/auth/salesman.json' });

    test('should create a cash receipt for a head', async ({ page }) => {
        await page.goto('/receipts/create');

        // Select Head
        await page.selectOption('select[name="head_id"]', { index: 1 }); // Select first available head

        // Fill Narration
        await page.fill('input[name="narration"]', 'Test Cash Receipt via Playwright');

        // Select Service
        await page.selectOption('#receipt_service', 'flights');

        // Fill Amount
        await page.fill('input[name="amount"]', '50.000');

        // Select Payment Mode: Cash
        await page.selectOption('#receipt_payment_mode', 'cash');

        // Submit
        await page.click('button[type="submit"]:has-text("Create Receipt")');

        // Verify redirect and success
        await expect(page).toHaveURL(/.*\/receipts/);
        await expect(page.locator('.alert-success')).toBeVisible();
    });

    test('should settle credit from head details page', async ({ page }) => {
        // Go to a head details page (assuming id 1 exists, or we find one)
        await page.goto('/heads');
        const viewLink = page.locator('[data-testid="view-head-link"]').first();
        await viewLink.click();

        // Click Settle Credit
        await page.click('[data-testid="settle-credit-btn"]');

        // Verify pre-filled head in receipt form
        await expect(page).toHaveURL(/.*\/receipts\/create\?head_id=\d+/);
        
        // Fill the rest
        await page.fill('input[name="narration"]', 'Settlement Test');
        await page.selectOption('#receipt_service', 'flights');
        await page.fill('input[name="amount"]', '10.000');
        await page.selectOption('#receipt_payment_mode', 'cash');

        await page.click('button[type="submit"]:has-text("Create Receipt")');

        await expect(page).toHaveURL(/.*\/receipts/);
    });
});
