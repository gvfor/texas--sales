import { test, expect } from '@playwright/test';

test.describe('Flight Bookings Flow', () => {
    test.use({ storageState: 'storage/playwright/auth/salesman.json' });

    test('should create a flight booking with Cash payment (In-House)', async ({ page }) => {
        await page.goto('/flight-bookings/create');

        // Select Client Type: Customer (default)
        await expect(page.locator('#client_customer')).toBeChecked();

        // Select Care of (Head) - Using Select2 logic
        // We'll click the select2 container and then the option
        await page.locator('.select2-selection--single').first().click();
        await page.locator('.select2-results__option').first().click();

        // In-House is checked by default
        await expect(page.locator('#is_inhouse')).toBeChecked();

        // Fill locations
        await page.fill('input[name="from_location"]', 'Bahrain');
        await page.fill('input[name="to_location"]', 'London');

        // Select Payment Method: Cash
        await page.selectOption('#payment_method', 'cash');

        // Fill Passenger Info
        await page.fill('input[name="passengers[0][passenger_name]"]', 'John Doe');
        await page.fill('input[name="passengers[0][amount]"]', '150.000');

        // Save
        await page.click('button[type="submit"]:has-text("Save Booking")');

        // Verify redirect and success message
        await expect(page).toHaveURL(/.*\/flight-bookings/);
        await expect(page.locator('.alert-success')).toBeVisible();
    });

    test('should create a flight booking with Wallet payment', async ({ page }) => {
        await page.goto('/flight-bookings/create');

        // Select Care of (Head)
        await page.locator('.select2-selection--single').first().click();
        await page.locator('.select2-results__option').first().click();

        // Select Payment Method: Wallet
        await page.selectOption('#payment_method', 'wallet');

        // Verify wallet hint appears
        await expect(page.locator('#wallet_hint')).toBeVisible();

        // Fill locations
        await page.fill('input[name="from_location"]', 'Dubai');
        await page.fill('input[name="to_location"]', 'New York');

        // Fill Passenger Info
        await page.fill('input[name="passengers[0][passenger_name]"]', 'Jane Smith');
        await page.fill('input[name="passengers[0][amount]"]', '200.000');

        // Save
        await page.click('button[type="submit"]:has-text("Save Booking")');

        // Verify redirect
        await expect(page).toHaveURL(/.*\/flight-bookings/);
    });

    test('should show validation errors for missing departure/destination', async ({ page }) => {
        await page.goto('/flight-bookings/create');
        
        // Fill passenger but leave locations empty
        await page.fill('input[name="passengers[0][passenger_name]"]', 'Empty Tester');
        await page.fill('input[name="passengers[0][amount]"]', '10.000');

        await page.click('button[type="submit"]:has-text("Save Booking")');

        // Check for 'was-validated' class or feedback visibility
        const fromInput = page.locator('input[name="from_location"]');
        await expect(page.locator('#flightForm')).toHaveClass(/was-validated/);
    });
});
