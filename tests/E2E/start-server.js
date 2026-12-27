import { spawn, spawnSync, execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, writeFileSync, unlinkSync } from 'node:fs';
import { basename, dirname, isAbsolute, resolve } from 'node:path';

const databasePath = process.env.DB_DATABASE;
const testingDirectory = resolve('storage/framework/testing');

if (
    typeof databasePath !== 'string'
    || !isAbsolute(databasePath)
    || dirname(resolve(databasePath)) !== testingDirectory
    || !/^e2e-[a-f0-9-]+\.sqlite$/i.test(basename(databasePath))
) {
    throw new Error('Playwright must provide a unique SQLite file under storage/framework/testing.');
}

const env = {
    ...process.env,
    APP_ENV: 'testing',
    APP_KEY: 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    APP_DEBUG: 'false',
    APP_URL: 'http://127.0.0.1:8123',
    APP_LOCALE: 'en',
    DB_CONNECTION: 'sqlite',
    CACHE_STORE: 'array',
    SESSION_DRIVER: 'database',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'array',
    BROADCAST_CONNECTION: 'log',
    HELPDESK_AI_ENABLED: 'false',
    LICENSE_DEV_BYPASS: 'false',
    DB_DATABASE: resolve(databasePath),
};
const ownerPath = `${env.DB_DATABASE}.owner`;

if (existsSync(env.DB_DATABASE) || existsSync(ownerPath)) {
    throw new Error(
        `Refusing to overwrite existing E2E database: ${env.DB_DATABASE}.`,
    );
}

mkdirSync(testingDirectory, { recursive: true });
writeFileSync(ownerPath, JSON.stringify({ runnerPid: process.pid, serverPid: null }));
writeFileSync(env.DB_DATABASE, '');

let server;
let shuttingDown = false;
let ownsDatabase = true;

function cleanup() {
    if (ownsDatabase) {
        for (const file of [env.DB_DATABASE, ownerPath]) {
            if (existsSync(file)) {
                unlinkSync(file);
            }
        }
    }

    ownsDatabase = false;
}

function stopServer() {
    if (shuttingDown) {
        return;
    }

    shuttingDown = true;
    if (server && server.exitCode === null) {
        if (process.platform === 'win32' && server.pid) {
            spawnSync('taskkill', ['/PID', String(server.pid), '/T', '/F'], { stdio: 'ignore' });
        } else {
            server.kill('SIGTERM');
        }
    } else {
        cleanup();
    }
}

process.on('SIGINT', stopServer);
process.on('SIGTERM', stopServer);
process.on('exit', cleanup);

try {
    execFileSync('php', ['artisan', 'migrate:fresh', '--seed', '--force'], {
        cwd: resolve('.'),
        env,
        stdio: 'inherit',
    });

    server = spawn('php', [
        '-S',
        '127.0.0.1:8123',
        '-t',
        resolve('public'),
        resolve('tests/E2E/router.php'),
    ], {
        cwd: resolve('.'),
        env,
        stdio: 'inherit',
    });

    writeFileSync(ownerPath, JSON.stringify({ runnerPid: process.pid, serverPid: server.pid }));

    server.on('error', (error) => {
        cleanup();
        console.error('Unable to start the Laravel E2E server:', error);
        process.exitCode = 1;
    });

    server.on('exit', (code) => {
        cleanup();
        process.exitCode = code ?? 0;
    });
} catch (error) {
    cleanup();
    throw error;
}
