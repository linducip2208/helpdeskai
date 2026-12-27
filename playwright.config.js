import { defineConfig } from '@playwright/test';
import { randomUUID } from 'node:crypto';
import { resolve } from 'node:path';

const databasePath = resolve('storage/framework/testing', `e2e-${randomUUID()}.sqlite`);
const appKey = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';
process.env.PLAYWRIGHT_E2E_DATABASE = databasePath;
const appEnv = {
    APP_ENV: 'testing',
    APP_KEY: appKey,
    APP_DEBUG: 'false',
    APP_URL: 'http://127.0.0.1:8123',
    APP_LOCALE: 'en',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: databasePath,
    CACHE_STORE: 'array',
    SESSION_DRIVER: 'database',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array',
    BROADCAST_CONNECTION: 'log',
    HELPDESK_AI_ENABLED: 'false',
    LICENSE_DEV_BYPASS: 'false',
};

export default defineConfig({
    testDir: './tests/E2E',
    fullyParallel: false,
    workers: 1,
    retries: process.env.CI ? 1 : 0,
    reporter: 'list',
    globalTeardown: './tests/E2E/global-teardown.js',
    use: {
        baseURL: 'http://127.0.0.1:8123',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    webServer: {
        command: 'node tests/E2E/start-server.js',
        url: 'http://127.0.0.1:8123/health',
        reuseExistingServer: false,
        timeout: 120_000,
        env: {
            ...appEnv,
            DB_DATABASE: databasePath,
        },
    },
});
