<script lang="ts">
  import { Link, router, useForm } from '@inertiajs/svelte';
  import Field from '../components/Field.svelte';
  import Errors from '../components/Errors.svelte';

  let { mode }: { mode: 'login' | 'register' | 'admin' } = $props();
  const title = $derived(
    mode === 'register'
      ? 'Sign up'
      : mode === 'admin'
        ? 'Staff login'
        : 'Log in',
  );
  const form = useForm({
    first_name: '',
    last_name: '',
    phone: '',
    email: '',
    password: '',
    password_confirmation: '',
    remember: false,
  });
  let requestError = $state('');
  const fieldNames = [
    'first_name',
    'last_name',
    'phone',
    'email',
    'password',
    'password_confirmation',
  ];
  const generalErrors = $derived({
    ...Object.fromEntries(
      Object.entries(form.errors).filter(
        ([name]) => !fieldNames.includes(name),
      ),
    ),
    ...(requestError ? { request: requestError } : {}),
  });
  function submit(event: SubmitEvent) {
    event.preventDefault();
    requestError = '';
    form.clearErrors();
    form.post(mode === 'admin' ? '/admin/login' : `/${mode}`, {
      preserveState: 'errors',
      replace: true,
      onSuccess: () => router.flushAll(),
      onHttpException: (response) => {
        if (response.status === 429) {
          const minutes = Math.max(
            1,
            Math.ceil(Number(response.headers['retry-after'] || 60) / 60),
          );
          requestError = `Too many attempts. Try again in ${minutes} ${minutes === 1 ? 'minute' : 'minutes'}.`;
        } else if (response.status === 419) {
          requestError = 'Your session expired. Refresh and try again.';
        } else {
          requestError = 'We couldn’t complete that request. Try again.';
        }
        requestAnimationFrame(() =>
          document.querySelector<HTMLElement>('.form-errors')?.focus(),
        );
        return false;
      },
      onNetworkError: () => {
        requestError = 'Connection lost. Try again.';
        return false;
      },
      onFinish: () => form.reset('password', 'password_confirmation'),
      onError: () =>
        requestAnimationFrame(() => {
          const target =
            document.querySelector<HTMLElement>(
              '.auth-fields [aria-invalid="true"]',
            ) ?? document.querySelector<HTMLElement>('.form-errors');
          target?.focus();
        }),
    });
  }
</script>

<svelte:head
  ><title
    >{mode === 'register'
      ? 'Sign up'
      : mode === 'admin'
        ? 'Staff login'
        : 'Log in'} | Paws &amp; Stay</title
  ></svelte:head
>
<a class="skip-link" href="#main">Skip to content</a>
<main id="main" class="login-page" tabindex="-1" aria-labelledby="login-title">
  <div class="login-story">
    <img
      src={mode === 'register'
        ? '/images/auth-signup.jpg'
        : '/images/auth-companion.jpg'}
      alt={mode === 'register'
        ? 'A kitten raising a paw against a pale blue background'
        : 'A black pug wrapped in a knitted blanket'}
      width="736"
      height="1104"
    />
  </div>
  <div class="login-content">
    <header class="login-header">
      <Link class="brand" href="/" aria-label="Paws & Stay home"
        ><img src="/Logo.webp" alt="" /><span>Paws &amp; Stay</span></Link
      >
      {#if mode !== 'admin'}<Link
          class="auth-mode-link"
          href={mode === 'register' ? '/login' : '/register'}
          >{mode === 'register' ? 'Log in' : 'Sign up'}</Link
        >{/if}
    </header>
    <form class="login-form" onsubmit={submit} aria-busy={form.processing}>
      <div class="auth-scroll" data-lenis-prevent>
        <h1 id="login-title">{title}</h1>
        <Errors errors={generalErrors} />
        <div class="auth-fields">
          {#if mode === 'register'}
            <div class="field-pair">
              <Field
                name="first_name"
                label="First name"
                autocomplete="given-name"
                bind:value={form.first_name}
                error={form.errors.first_name}
              /><Field
                name="last_name"
                label="Last name"
                autocomplete="family-name"
                bind:value={form.last_name}
                error={form.errors.last_name}
              />
            </div>
            <Field
              name="phone"
              label="Phone"
              type="tel"
              autocomplete="tel"
              pattern={'[0-9]{11}'}
              inputmode="numeric"
              maxlength={11}
              bind:value={form.phone}
              error={form.errors.phone}
            />
          {/if}
          <Field
            name="email"
            label="Email"
            type="email"
            autocomplete="email"
            bind:value={form.email}
            error={form.errors.email}
          />
          <div class:field-pair={mode === 'register'} class="password-fields">
            <Field
              name="password"
              label="Password"
              type="password"
              revealable
              hint={mode === 'register'
                ? '8+ characters, number and symbol'
                : undefined}
              autocomplete={mode === 'register'
                ? 'new-password'
                : 'current-password'}
              maxlength={72}
              bind:value={form.password}
              error={form.errors.password}
            />
            {#if mode === 'register'}<Field
                name="password_confirmation"
                label="Confirm password"
                type="password"
                revealable
                autocomplete="new-password"
                bind:value={form.password_confirmation}
                error={form.errors.password_confirmation}
              />
            {/if}
          </div>
          {#if mode !== 'register'}<label class="check-label"
              ><input type="checkbox" bind:checked={form.remember} /> Remember me</label
            >{/if}
        </div>
      </div>
      <div class="auth-submit">
        <button class="btn" disabled={form.processing}
          >{form.processing
            ? 'Saving…'
            : mode === 'register'
              ? 'Sign up'
              : 'Log in'}</button
        >
      </div>
    </form>
  </div>
</main>
