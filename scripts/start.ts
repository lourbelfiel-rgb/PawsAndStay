import { build } from './build';

await build();
const php = Bun.spawn(['php', 'artisan', 'serve', '--host=127.0.0.1'], {
  stdin: 'inherit',
  stdout: 'pipe',
  stderr: 'inherit',
});
process.on('SIGINT', () => php.kill('SIGINT'));
process.on('SIGTERM', () => php.kill('SIGTERM'));

let output = '';
let opened = false;
const reader = php.stdout.getReader();
while (true) {
  const { value: chunk, done } = await reader.read();
  if (done) break;
  process.stdout.write(chunk);
  if (opened) continue;
  output += new TextDecoder().decode(chunk);
  const url = output.match(/Server running on \[(https?:\/\/[^\]]+)\]/)?.[1];
  if (!url) continue;
  opened = true;
  const command =
    process.platform === 'win32'
      ? ['cmd', '/c', 'start', '', url]
      : process.platform === 'darwin'
        ? ['open', url]
        : ['xdg-open', url];
  try {
    const browser = Bun.spawn(command, { stdout: 'ignore', stderr: 'inherit' });
    if ((await browser.exited) !== 0)
      console.error(`Open ${url} in your browser.`);
  } catch (error) {
    console.error(`Could not open browser. Open ${url} manually.`, error);
  }
}
process.exitCode = await php.exited;
