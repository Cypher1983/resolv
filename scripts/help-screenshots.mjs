#!/usr/bin/env node
/**
 * Captures the screenshots used by the in-app help page.
 *
 *   node scripts/help-screenshots.mjs
 *
 * It never touches your normal database: it rebuilds a separate demo database
 * (HELP_DB, default "resolv_demo") from HelpDemoSeeder, which holds only fictional data,
 * serves the app from it on HELP_PORT (default 8123) and saves PNGs to public/images/help/.
 * Mail is logged rather than sent. Run `npm run build` first so the built assets are current.
 */
import { spawn, spawnSync } from 'node:child_process';
import { existsSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const outDir = join(root, 'public', 'images', 'help');
const database = process.env.HELP_DB ?? 'resolv_demo';
const port = Number(process.env.HELP_PORT ?? 8123);
const baseUrl = `http://127.0.0.1:${port}`;
const password = 'password';

// The database is wiped below, so refuse anything that does not look like a throwaway demo database.
if (!/^[a-z0-9_]*demo[a-z0-9_]*$/.test(database)) {
    fail(`HELP_DB must be a lowercase name containing "demo" (got "${database}").`);
}

if (existsSync(join(root, 'public', 'hot'))) {
    fail('public/hot exists: stop the Vite dev server (npm run dev) and run `npm run build` first.');
}

const env = {
    ...process.env,
    DB_DATABASE: database,
    APP_URL: baseUrl,
    MAIL_MAILER: 'log',
    QUEUE_CONNECTION: 'sync',
};

function fail(message) {
    console.error(`help-screenshots: ${message}`);
    process.exit(1);
}

function artisan(args, { quiet = false } = {}) {
    const result = spawnSync('php', ['artisan', ...args], { cwd: root, env, encoding: 'utf8' });
    if (result.status !== 0) {
        fail(`php artisan ${args.join(' ')} failed:\n${result.stdout}${result.stderr}`);
    }
    if (!quiet) process.stdout.write(result.stdout);
    return result.stdout.trim();
}

function tinker(code) {
    return artisan(['tinker', '--execute', code], { quiet: true });
}

// 1. Create the demo database, then prove we are connected to it before wiping anything.
tinker(`config(['database.connections.mysql.database' => null]); DB::purge('mysql'); DB::statement('CREATE DATABASE IF NOT EXISTS \`${database}\`');`);

const connected = tinker('echo DB::connection()->getDatabaseName();');
if (connected !== database) {
    fail(`expected to be connected to "${database}" but got "${connected}". Nothing was changed.`);
}

console.log(`Rebuilding "${database}" from HelpDemoSeeder...`);
artisan(['migrate:fresh', '--seed', '--seeder=Database\\Seeders\\HelpDemoSeeder', '--force']);

// 2. Look up the records the shots need.
const ids = JSON.parse(tinker(`
    $t = App\\Models\\Ticket::where('subject', 'like', 'Trucks not showing%')->sole();
    echo json_encode([
        'ticket' => $t->id,
        'trackUrl' => URL::signedRoute('tickets.track.show', $t),
    ]);
`));

// 3. Serve the app from the demo database.
// `artisan serve` runs PHP's built-in server as a child process, so stopping only `artisan`
// would leave the server running. Give it its own process group and stop the whole tree.
const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
    cwd: root,
    env,
    stdio: 'ignore',
    detached: process.platform !== 'win32',
});

function stopServer() {
    if (server.exitCode !== null || server.signalCode !== null) return;

    if (process.platform === 'win32') {
        spawnSync('taskkill', ['/pid', String(server.pid), '/T', '/F'], { stdio: 'ignore' });
    } else {
        try {
            process.kill(-server.pid);
        } catch {
            // Already stopped.
        }
    }
}

process.on('exit', stopServer);

async function waitForServer() {
    for (let i = 0; i < 50; i++) {
        try {
            await fetch(baseUrl);
            return;
        } catch {
            await new Promise((r) => setTimeout(r, 200));
        }
    }
    fail(`the app did not start on ${baseUrl}.`);
}

// Who signs in for each group of shots (null = signed out).
const logins = {
    guest: null,
    customer: 'thandi@kestrel.example',
    agent: 'sarah@resolv.example',
    admin: 'admin@resolv.example',
};

const shots = {
    guest: [
        ['guest-welcome', '/'],
        ['guest-track', '/track'],
        ['guest-track-ticket', ids.trackUrl],
        ['login', '/login'],
    ],
    customer: [
        ['customer-dashboard', '/dashboard'],
        ['customer-tickets', '/tickets'],
        ['customer-new-ticket', '/tickets/create'],
        ['customer-ticket', `/tickets/${ids.ticket}`],
        ['profile', '/profile'],
    ],
    agent: [
        ['agent-dashboard', '/dashboard'],
        ['agent-tickets', '/tickets'],
        ['agent-ticket', `/tickets/${ids.ticket}`],
    ],
    admin: [
        ['admin-dashboard', '/dashboard'],
        ['reports', '/reports'],
        ['admin-users', '/admin/users'],
        ['admin-teams', '/admin/teams'],
        ['admin-categories', '/admin/categories'],
        ['admin-priorities', '/admin/priorities'],
        ['admin-sla', '/admin/sla-settings'],
        ['admin-customers', '/admin/customers'],
        ['admin-systems', '/admin/applications'],
        ['admin-api-keys', '/admin/api-keys'],
        ['admin-roles', '/admin/roles'],
    ],
};

await waitForServer();
mkdirSync(outDir, { recursive: true });

const browser = await chromium.launch();
try {
    for (const [role, email] of Object.entries(logins)) {
        const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
        const page = await context.newPage();

        if (email) {
            await page.goto(`${baseUrl}/login`);
            await page.fill('#email', email);
            await page.fill('#password', password);
            await Promise.all([page.waitForURL('**/dashboard'), page.click('button[type="submit"]')]);
        }

        for (const [name, path] of shots[role]) {
            await page.goto(path.startsWith('http') ? path : `${baseUrl}${path}`);
            await page.waitForLoadState('networkidle');
            await page.screenshot({ path: join(outDir, `${name}.png`) });
            console.log(`  saved ${name}.png`);
        }

        await context.close();
    }
} finally {
    await browser.close();
    stopServer();
}

console.log(`Done: screenshots are in ${outDir}`);
