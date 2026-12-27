import { expect, test } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

const expectedVersion = readFileSync(resolve('VERSION'), 'utf8').trim();

async function signInAsAdmin(page) {
    await page.goto('/login');
    await page.locator('#email').fill('admin@helpdesk.test');
    await page.locator('#password').fill('password');
    await page.getByRole('button', { name: /log in/i }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

test('public landing page and knowledge base load', async ({ page }) => {
    const healthResponse = await page.request.get('/health');
    expect(healthResponse.ok()).toBeTruthy();
    expect((await healthResponse.json()).version).toBe(expectedVersion);

    await page.goto('/');
    await expect(page.locator('body')).toContainText('HelpDesk');

    await page.goto('/knowledge-base');
    await expect(page.locator('body')).toContainText(/knowledge base|pusat bantuan/i);
});

test('administrator can sign in and open the support inbox', async ({ page }) => {
    await signInAsAdmin(page);

    await page.goto('/admin/analytics');
    await expect(page.locator('#chart-analytics-trends')).toHaveAttribute('data-rendered', 'true');

    await page.goto('/admin/support/inbox');
    await expect(page.locator('input[name="q"]')).toBeVisible();
    await expect(page.locator('table')).toBeVisible();
});

test('administrator can create a ticket for a customer', async ({ page }) => {
    await signInAsAdmin(page);
    await page.goto('/admin/tickets/create');

    const subject = `E2E ticket ${Date.now()}`;
    await page.locator('#subject').fill(subject);
    await page.locator('#user_id').selectOption({ index: 1 });
    await page.locator('#description').fill('Ticket created by the browser smoke test.');
    await page.locator('#department_id').selectOption({ index: 1 });
    await page.locator('#category_id').selectOption({ index: 1 });
    await page.locator('#priority').selectOption('high');
    await page.getByRole('button', { name: 'Create Ticket' }).click();

    await expect(page).toHaveURL(/\/admin\/tickets\/\d+$/);
    await expect(page.locator('body')).toContainText(subject);
    await expect(page.locator('body')).toContainText('Ticket created by the browser smoke test.');
});
