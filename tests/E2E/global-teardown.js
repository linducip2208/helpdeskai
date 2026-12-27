import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync, unlinkSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';

export default async function globalTeardown() {
    const databasePath = process.env.PLAYWRIGHT_E2E_DATABASE;

    if (
        typeof databasePath !== 'string'
        || dirname(resolve(databasePath)) !== resolve('storage/framework/testing')
        || !/^e2e-[a-f0-9-]+\.sqlite$/i.test(databasePath.split(/[\\/]/).at(-1) ?? '')
    ) {
        return;
    }

    const ownerPath = `${databasePath}.owner`;
    if (!existsSync(ownerPath)) {
        return;
    }

    let serverPid;
    try {
        serverPid = JSON.parse(readFileSync(ownerPath, 'utf8')).serverPid;
    } catch {
        serverPid = null;
    }

    if (Number.isSafeInteger(serverPid) && serverPid > 0) {
        if (process.platform === 'win32') {
            spawnSync('taskkill', ['/PID', String(serverPid), '/T', '/F'], { stdio: 'ignore' });
        } else {
            try {
                process.kill(serverPid, 'SIGTERM');
            } catch {
                // The web server may already have exited during Playwright teardown.
            }
        }
    }

    for (let attempt = 0; attempt < 10; attempt += 1) {
        try {
            if (existsSync(databasePath)) {
                unlinkSync(databasePath);
            }
            break;
        } catch (error) {
            if (attempt === 9) {
                throw error;
            }
            await delay(100);
        }
    }

    if (existsSync(ownerPath)) {
        unlinkSync(ownerPath);
    }
}
