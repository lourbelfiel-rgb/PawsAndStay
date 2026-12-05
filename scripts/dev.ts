import { watch, unlinkSync } from 'node:fs';
import { build } from './build';

const host = '127.0.0.1';
const port = Number(process.env.LIVERELOAD_PORT || 35729);
await build();
const sockets = new Set<Bun.ServerWebSocket<undefined>>();
const server = Bun.serve<undefined>({
  hostname: host,
  port,
  fetch(request, server) {
    const path = new URL(request.url).pathname;
    if (path === '/events' && server.upgrade(request)) return;
    if (path === '/livereload.js')
      return new Response(
        `const socket = new WebSocket('ws://${host}:${port}/events'); socket.onmessage = () => location.reload();`,
        {
          headers: {
            'Content-Type': 'text/javascript',
            'Cache-Control': 'no-store',
          },
        },
      );
    return new Response('Not found', { status: 404 });
  },
  websocket: {
    open(socket) {
      sockets.add(socket);
    },
    close(socket) {
      sockets.delete(socket);
    },
    message() {},
  },
});
await Bun.write('public/hot', `http://${host}:${port}`);
const php = Bun.spawn(['php', 'artisan', 'serve', '--host=127.0.0.1'], {
  stdout: 'inherit',
  stderr: 'inherit',
});
let running = false;
let pending = false;
let timer: ReturnType<typeof setTimeout>;
async function rebuild() {
  if (running) {
    pending = true;
    return;
  }
  running = true;
  try {
    await build();
    for (const socket of sockets) socket.send('reload');
  } catch (error) {
    console.error(error);
  } finally {
    running = false;
    if (pending) {
      pending = false;
      await rebuild();
    }
  }
}
const watchers = ['src', 'bootstrap'].map((path) =>
  watch(path, { recursive: true }, () => {
    clearTimeout(timer);
    timer = setTimeout(rebuild, 150);
  }),
);
function stop() {
  clearTimeout(timer);
  for (const watcher of watchers) watcher.close();
  php.kill();
  server.stop(true);
  unlinkSync('public/hot');
  process.exit();
}
process.on('SIGINT', stop);
process.on('SIGTERM', stop);
php.exited.then(stop);
console.log('Laravel: http://127.0.0.1:8000');
