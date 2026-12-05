import { SveltePlugin } from 'bun-plugin-svelte';
import { sassPlugin } from './sass-plugin';
import { basename } from 'node:path';
import { cp, mkdir } from 'node:fs/promises';

export async function build() {
  await mkdir('public/vendor/leaflet', { recursive: true });
  await cp(
    'node_modules/leaflet/dist/leaflet.css',
    'public/vendor/leaflet/leaflet.css',
  );
  await cp('node_modules/leaflet/dist/images', 'public/vendor/leaflet/images', {
    recursive: true,
  });
  const result = await Bun.build({
    entrypoints: ['src/frontend/app.ts', 'src/frontend/styles/app.scss'],
    outdir: 'public/assets',
    target: 'browser',
    format: 'esm',
    minify: true,
    naming: { entry: '[name]-[hash].[ext]', asset: '[name]-[hash].[ext]' },
    define: { 'process.env.NODE_ENV': '"production"' },
    plugins: [SveltePlugin({ forceSide: 'client' }), sassPlugin],
  });
  if (!result.success)
    throw new Error(result.logs.map((log) => log.message).join('\n'));
  const js = result.outputs.find(
    (output) => output.kind === 'entry-point' && output.path.endsWith('.js'),
  );
  const css = result.outputs.find((output) => output.path.endsWith('.css'));
  if (!js || !css) throw new Error('Missing JavaScript or CSS output.');
  await Bun.write(
    'public/assets/manifest.json',
    JSON.stringify({
      js: `/assets/${basename(js.path)}`,
      css: `/assets/${basename(css.path)}`,
    }),
  );
  console.log(`Built ${result.outputs.length} assets.`);
}

if (import.meta.main) await build();
