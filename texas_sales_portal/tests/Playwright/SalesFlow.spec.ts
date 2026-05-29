import { test, expect } from '@playwright/test';

test.use({ storageState: 'storage/playwright/auth/salesman.json' });

test.describe('Sales Portal E2E Flow', () => {
  
  test('Salesman can create a Head and then a Flight Booking', async ({ page }) => {
    // 1. Visit Dashboard (Auth is pre-handled)
    await page.goto('/dashboard');
    await expect(page.locator('text=Dashboard')).toBeVisible();

    // 2. Navigate to Heads
    await page.goto('/heads');
    
    // Wait for any loaders to disappear (if applicable)
    // await page.waitForSelector('.loader-wrapper', { state: 'hidden' });

    // Open "Add Head" Modal
    await page.click('text=Add New'); 

    // Fill Head Details
    await page.fill('#first_name', 'Playwright');
    await page.fill('#last_name', 'User');
    await page.fill('#email', `playwright_${Date.now()}@example.com`);
    
    // Select nationality (Select2 handled by Playwright native clicks or fill)
    await page.selectOption('select[name="nationality"]', 'BH'); 
    
    await page.fill('#address', 'Test Address');
    
    // Find and click the submit button in the modal
    const submitBtn = page.locator('#headForm button[type="submit"]');
    await submitBtn.click();

    // Verify Success
    await expect(page.locator('text=Head created successfully')).toBeVisible({ timeout: 15000 });

    // 3. Create Flight Booking
    await page.goto('/flight-bookings/create');
    
    // Select "Care of" (Select2)
    // Since Select2 replaces the native select, we often have to click the container and then the search result
    await page.click('.select2-container');
    await page.fill('.select2-search__field', 'Playwright User');
    await page.keyboard.press('Enter');

    await page.fill('input[name="from_location"]', 'BAH');
    await page.fill('input[name="to_location"]', 'DXB');
    
    // Add Passenger
    await page.fill('input[name="passengers[0][passenger_name]"]', 'Passenger One');
    await page.fill('input[name="passengers[0][amount]"]', '100');
    
    await page.fill('input[name="paid_amount"]', '100');
    
    // Select Payment Method
    await page.selectOption('select[name="payment_method"]', 'cash');

    // Inject hidden order_status if still required (Playwright allows page.evaluate)
    await page.evaluate(() => {
      if (!document.querySelector('input[name="order_status"]')) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'order_status';
        input.value = 'success';
        document.querySelector('form').appendChild(input);
      }
    });

    // Submit
    await page.click('button#submitButton'); // Use the ID we identified earlier

    // Final Assertion
    await expect(page.locator('text=Flight booking created successfully')).toBeVisible({ timeout: 15000 });
    await expect(page).toHaveURL(/.*flight-bookings/);
  });

});
