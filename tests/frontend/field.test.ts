import { afterEach, expect, test } from 'bun:test';
import { cleanup, fireEvent, render } from '@testing-library/svelte';
import Field from '../../src/frontend/components/Field.svelte';
import Errors from '../../src/frontend/components/Errors.svelte';

afterEach(cleanup);

test('password eye preserves the value and exposes its state', async () => {
  const result = render(Field, {
    name: 'password',
    label: 'Password',
    type: 'password',
    revealable: true,
    value: 'StrongPass1!',
    hint: '8+ characters, number and symbol',
  });
  const input = result.getByLabelText('Password') as HTMLInputElement;
  expect(input.getAttribute('aria-describedby')).toBe('password-hint');
  await fireEvent.click(result.getByRole('button', { name: 'Show password' }));
  expect(input.type).toBe('text');
  expect(input.value).toBe('StrongPass1!');
  const toggle = result.getByRole('button', { name: 'Hide password' });
  expect(toggle.getAttribute('aria-pressed')).toBe('true');
  await fireEvent.click(toggle);
  expect(input.type).toBe('password');
});

test('fields expose labels, validation errors and editable values', async () => {
  const result = render(Field, {
    name: 'email',
    label: 'Email',
    type: 'email',
    error: 'Enter a valid email.',
  });
  const input = result.getByLabelText('Email') as HTMLInputElement;
  expect(input.getAttribute('aria-describedby')).toBe('email-error');
  expect(input.getAttribute('aria-invalid')).toBe('true');
  expect(result.getByText('Enter a valid email.')).toBeTruthy();
  await fireEvent.input(input, { target: { value: 'owner@example.test' } });
  expect(input.value).toBe('owner@example.test');
});

test('server errors render as an accessible alert without parsing HTML', () => {
  const result = render(Errors, {
    errors: { email: '<script>unsafe</script>' },
  });
  expect(result.getByRole('alert').textContent).toContain(
    '<script>unsafe</script>',
  );
  expect(result.container.querySelector('script')).toBeNull();
});
