import { test as setup, expect } from '@playwright/test';
import path from 'path';

const authDir = path.join(__dirname, '../../storage/playwright/auth');

setup('authenticate as Salesman', async ({ page }) => {
  await page.goto('/login');
  await page.fill('input[name="email"]', 'sales@test.com');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await expect(page).toHaveURL(/.*dashboard/);
  await page.context().storageState({ path: path.join(authDir, 'salesman.json') });
});

setup('authenticate as Accountant', async ({ page }) => {
  const accountsUrl = process.env.ACCOUNTS_PORTAL_URL || 'http://localhost:8001';
  await page.goto(`${accountsUrl}/login`);
  await page.fill('#tx-email', 'accounts@test.com');
  await page.fill('#tx-password', 'password');
  await page.click('.tx-btn');
  await expect(page).toHaveURL(/.*dashboard/);
  await page.context().storageState({ path: path.join(authDir, 'accountant.json') });
});

setup('authenticate as Operator', async ({ page }) => {
  const opsUrl = process.env.OPERATIONS_PORTAL_URL || 'http://localhost:8005';
  await page.goto(`${opsUrl}/login`);
  await page.fill('#email', 'admin@test.com');
  await page.fill('#password', 'password');
  await page.click('#loginButton');
  await expect(page).toHaveURL(/.*dashboard/);
  await page.context().storageState({ path: path.join(authDir, 'operator.json') });
});
