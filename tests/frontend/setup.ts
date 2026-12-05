import { GlobalRegistrator } from '@happy-dom/global-registrator';
import { plugin } from 'bun';
import { SveltePlugin } from 'bun-plugin-svelte';

GlobalRegistrator.register({ url: 'http://localhost' });
plugin(SveltePlugin({ forceSide: 'client' }));
