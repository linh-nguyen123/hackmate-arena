import { spawn } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootDir = path.resolve(__dirname, '..');
const cmd = process.argv[2] ?? '';
const isWindows = process.platform === 'win32';

const windowsScripts = {
  dev: ['scripts/dev.ps1'],
  'db:start': ['scripts/mysql.ps1', 'start'],
  'db:stop': ['scripts/mysql.ps1', 'stop'],
  'db:status': ['scripts/mysql.ps1', 'status'],
};

const unixScripts = {
  dev: ['scripts/dev.sh'],
  'db:start': ['scripts/mysql.sh', 'start'],
  'db:stop': ['scripts/mysql.sh', 'stop'],
  'db:status': ['scripts/mysql.sh', 'status'],
};

const table = isWindows ? windowsScripts : unixScripts;
const target = table[cmd];

if (!target) {
  console.error(`Unknown command "${cmd}". Valid commands: ${Object.keys(table).join(', ')}`);
  process.exit(1);
}

const [scriptRelPath, ...scriptArgs] = target;
const scriptPath = path.join(rootDir, scriptRelPath);

const runner = isWindows ? 'powershell' : 'bash';
const runnerArgs = isWindows
  ? ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', scriptPath, ...scriptArgs]
  : [scriptPath, ...scriptArgs];

const child = spawn(runner, runnerArgs, {
  cwd: rootDir,
  stdio: 'inherit',
});

child.on('exit', (code, signal) => {
  if (signal) {
    process.kill(process.pid, signal);
    return;
  }
  process.exit(code ?? 0);
});

child.on('error', (err) => {
  console.error(`Failed to run ${runner}: ${err.message}`);
  process.exit(1);
});
