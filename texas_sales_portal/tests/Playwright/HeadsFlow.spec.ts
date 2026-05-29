import { test, expect } from '@playwright/test';

test.describe('Heads Management (CRUD)', () => {
    test.use({ storageState: 'storage/playwright/auth/salesman.json' });

    test('should create a new head and verify it in the table', async ({ page }) => {
        await page.goto('/heads');

        // Click Add Head button
        await page.click('[data-testid="add-head-btn"]');
        await expect(page.locator('[data-testid="create-head-modal"]')).toBeVisible();

        const testEmail = `test.head.${Date.now()}@example.com`;
        const firstName = 'Test';
        const lastName = `Head ${Date.now()}`;
        const fullName = `${firstName} ${lastName}`;

        // Fill the form
        await page.fill('input[name="first_name"]', firstName);
        await page.fill('input[name="last_name"]', lastName);
        await page.fill('input[name="mobile_no"]', '12345678');
        await page.fill('input[name="email"]', testEmail);
        await page.fill('input[name="address"]', 'Manama, Bahrain');

        // Select Nationality (Select2 might be tricky, let's try direct fill since it's a standard select first)
        // If Select2 is active, we might need to click and search.
        await page.selectOption('select[name="nationality"]', 'Bahrain');

        // Submit
        await page.click('button[type="submit"]:has-text("Add")');

        // Wait for modal to hide
        await expect(page.locator('[data-testid="create-head-modal"]')).toBeHidden();

        // Verify in table
        await expect(page.locator('table')).toContainText(fullName);
        await expect(page.locator('table')).toContainText(testEmail);
    });

    test('should search for an existing head', async ({ page }) => {
        await page.goto('/heads');

        // Assuming there's a search input either on desktop or mobile
        // The desktop table uses DataTables which often has a .dataTables_filter input
        const searchInput = page.locator('input[type="search"]').first();
        if (await searchInput.isVisible()) {
            await searchInput.fill('Admin');
            await page.waitForTimeout(500); // Wait for DataTables to filter
            await expect(page.locator('table')).toContainText('Admin');
        } else {
            // Try mobile search
            const mobileSearch = page.locator('[data-testid="mobile-search-input"]');
            if (await mobileSearch.isVisible()) {
                await mobileSearch.fill('Admin');
                await page.waitForTimeout(500);
                await expect(page.locator('.card-body')).toContainText('Admin');
            }
        }
    });

    test('should view head details', async ({ page }) => {
        await page.goto('/heads');

        // Click on the first head row (or specific link)
        // Using the data-testid we added to the link
        const firstViewLink = page.locator('[data-testid="view-head-link"]').first();
        if (await firstViewLink.isVisible()) {
            await firstViewLink.click();
        } else {
            // Fallback to row click if link not found (some rows are clickable)
            await page.locator('table tbody tr').first().click();
        }

        await expect(page).toHaveURL(/.*\/heads\/\d+/);
        await expect(page.locator('.head-profile-card')).toBeVisible();
        await expect(page.locator('[data-testid="settle-credit-btn"]')).toBeVisible();
    });
});

test.describe('Head Validation (Edge Cases)', () => {
    test.use({ storageState: 'storage/playwright/auth/salesman.json' });

    test('should show validation errors for missing fields', async ({ page }) => {
        await page.goto('/heads');
        await page.click('[data-testid="add-head-btn"]');
        
        // Try to submit empty form
        await page.click('button[type="submit"]:has-text("Add")');

        // Check for HTML5 validation or custom messages
        // Here we check if the form is still visible because it didn't submit
        await expect(page.locator('[data-testid="create-head-modal"]')).toBeVisible();
        
        // Check for 'was-validated' class which Laravel/Bootstrap often uses
        const form = page.locator('form.app-form');
        await expect(form).toHaveClass(/was-validated/);
    });

    test('should prevent duplicate email', async ({ page }) => {
        await page.goto('/heads');
        await page.click('[data-testid="add-head-btn"]');

        // Use an existing email (likely admin@admin.com or similar)
        await page.fill('input[name="first_name"]', 'Duplicate');
        await page.fill('input[name="last_name"]', 'Test');
        await page.fill('input[name="mobile_no"]', '12345678');
        await page.fill('input[name="email"]', 'admin@admin.com');
        await page.fill('input[name="address"]', 'Test');
        await page.selectOption('select[name="nationality"]', 'Bahrain');

        await page.click('button[type="submit"]:has-text("Add")');

        // Verify error message (Laravel uses session flash which usually appears in an alert)
        // Or it might be a JSON response if AJAX, but here it looks like a standard form submit
        await expect(page.locator('.alert-danger')).toBeVisible();
        await expect(page.locator('.alert-danger')).toContainText('email');
    });
});
