<script lang="ts">
  import type { HTMLInputAttributes } from 'svelte/elements';
  let {
    name,
    label,
    value = $bindable(''),
    type = 'text',
    autocomplete,
    error,
    required = true,
    maxlength,
    min,
    pattern,
    inputmode,
    revealable = false,
    hint,
  }: {
    name: string;
    label: string;
    value?: string;
    type?: string;
    autocomplete?: HTMLInputAttributes['autocomplete'];
    error?: string;
    required?: boolean;
    maxlength?: number;
    min?: HTMLInputAttributes['min'];
    pattern?: string;
    inputmode?: HTMLInputAttributes['inputmode'];
    revealable?: boolean;
    hint?: string;
  } = $props();
  let revealed = $state(false);
</script>

<div class="field">
  <label for={name}>{label}</label>
  <div class="field-control" class:has-reveal={revealable}>
    <input
      id={name}
      {name}
      type={revealable && revealed ? 'text' : type}
      {autocomplete}
      {required}
      {maxlength}
      {min}
      {pattern}
      {inputmode}
      bind:value
      aria-invalid={!!error}
      aria-describedby={[
        hint ? `${name}-hint` : '',
        error ? `${name}-error` : '',
      ]
        .filter(Boolean)
        .join(' ') || undefined}
    />
    {#if revealable}
      <button
        class="password-toggle"
        type="button"
        onclick={() => (revealed = !revealed)}
        aria-label={`${revealed ? 'Hide' : 'Show'} ${label.toLowerCase()}`}
        title={revealed ? 'Hide password' : 'Show password'}
        aria-pressed={revealed}
      >
        <svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          width="20"
          height="20"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          stroke-linecap="round"
          stroke-linejoin="round"
          ><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" /><circle
            cx="12"
            cy="12"
            r="3"
          />{#if revealed}<path d="m3 3 18 18" />{/if}</svg
        >
      </button>
    {/if}
  </div>
  {#if hint}<p class="field-hint" id={`${name}-hint`}>{hint}</p>{/if}
  {#if error}<p id={`${name}-error`} class="field-error">{error}</p>{/if}
</div>
