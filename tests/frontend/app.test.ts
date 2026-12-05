import { afterEach, expect, test } from 'bun:test';
import { cleanup, render, fireEvent } from '@testing-library/svelte';
import { App, type ResolvedComponent } from '@inertiajs/svelte';
import Home from '../../src/frontend/pages/Home.svelte';
import Layout from '../../src/frontend/components/Layout.svelte';

afterEach(cleanup);

test('the Inertia application mounts services, navigation and the assistant', async () => {
  const component: ResolvedComponent = {
    default: Home as ResolvedComponent['default'],
    layout: Layout,
  };
  const result = render(App, {
    initialComponent: component,
    initialPage: {
      component: 'Home',
      url: '/',
      version: null,
      clearHistory: false,
      encryptHistory: false,
      rescuedProps: [],
      flash: {},
      rememberedState: {},
      props: {
        errors: {},
        auth: { user: null, admin: false },
        flash: null,
        services: [
          {
            id: 4,
            name: 'In-Home Pet Sitting',
            price: 600,
            descr: 'Feeding, walks, and playtime at home.',
            art: 'sitting',
          },
        ],
      },
    },
    resolveComponent: () => component,
  });
  expect(result.getByRole('heading', { level: 1 }).textContent).toContain(
    'A little care.',
  );
  expect(
    result.getByRole('navigation', { name: 'Homepage chapters' }),
  ).toBeTruthy();
  expect(
    result.getAllByRole('link', { name: /In-Home Pet Sitting/ }),
  ).toHaveLength(2);
  expect(
    result.getAllByRole('link', { name: 'Book' })[0].getAttribute('href'),
  ).toBe('http://localhost/services');
  expect(
    result.getByRole('navigation', { name: 'Main navigation' }),
  ).toBeTruthy();
  expect(result.queryByRole('link', { name: 'Staff login' })).toBeNull();
  expect(result.getByRole('link', { name: 'Account' })).toBeTruthy();
  expect(result.getByRole('heading', { name: 'Services.' })).toBeTruthy();
  expect(result.queryByRole('button', { name: 'Open support' })).toBeNull();
});

test('signed-in clients get the support chat and guests do not', async () => {
  const sent: string[] = [];
  globalThis.fetch = (async (_url: string, init?: RequestInit) => {
    if (init?.method === 'POST') sent.push(String(init.body));
    return new Response(
      JSON.stringify({
        thread: 1,
        mode: 'bot',
        status: 'open',
        unread: false,
        reset: true,
        messages: [
          {
            id: 1,
            sender: 'bot',
            body: 'Hi! Ask about rates.',
            created_at: '2026-10-14 00:00:00',
          },
        ],
      }),
      { status: 200 },
    );
  }) as typeof fetch;
  const component: ResolvedComponent = {
    default: Home as ResolvedComponent['default'],
    layout: Layout,
  };
  const result = render(App, {
    initialComponent: component,
    initialPage: {
      component: 'Home',
      url: '/',
      version: null,
      clearHistory: false,
      encryptHistory: false,
      rescuedProps: [],
      flash: {},
      rememberedState: {},
      props: {
        errors: {},
        auth: {
          user: {
            id: 1,
            first_name: 'A',
            last_name: 'B',
            email: 'a@b.test',
            phone: '',
            address: '',
          },
          admin: false,
        },
        flash: null,
        services: [],
      },
    },
    resolveComponent: () => component,
  });
  await fireEvent.click(result.getByRole('button', { name: 'Open support' }));
  await fireEvent.click(
    result.getByRole('button', { name: 'Get me through support' }),
  );
  expect(sent.join()).toContain('Get me through support');
  await fireEvent.click(result.getByRole('button', { name: 'Close chat' }));
  expect(
    result
      .getByRole('button', { name: 'Open support' })
      .getAttribute('aria-expanded'),
  ).toBe('false');
});
