import type { BunPlugin } from 'bun';
import { compileAsync } from 'sass';

export const sassPlugin: BunPlugin = {
  name: 'sass',
  setup(builder) {
    builder.onLoad({ filter: /\.scss$/ }, async ({ path }) => ({
      contents: (
        await compileAsync(path, {
          loadPaths: ['node_modules'],
          style: 'compressed',
          sourceMap: false,
        })
      ).css,
      loader: 'css',
      resolveDir: process.cwd(),
    }));
  },
};
