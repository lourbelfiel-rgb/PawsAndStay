<script lang="ts">
  let {
    file = $bindable(null),
    disabled = false,
  }: { file: File | null; disabled?: boolean } = $props();
  let picker: HTMLInputElement;
  let notice = $state('');
  const MAX = 5 * 1024 * 1024;
  function pick(event: Event) {
    const chosen = (event.currentTarget as HTMLInputElement).files?.[0] ?? null;
    notice = '';
    if (chosen && chosen.size > MAX) {
      notice = 'File is over 5 MB.';
      picker.value = '';
      return;
    }
    file = chosen;
  }
  $effect(() => {
    if (!file && picker) picker.value = '';
  });
</script>

<input
  bind:this={picker}
  class="visually-hidden sr-only"
  type="file"
  tabindex="-1"
  aria-label="Attachment"
  accept="image/png,image/jpeg,image/webp,application/pdf"
  onchange={pick}
/>
<button
  class="chat-attach"
  type="button"
  aria-label="Attach a file"
  title="Attach a file"
  {disabled}
  onclick={() => picker.click()}
  ><svg
    aria-hidden="true"
    viewBox="0 0 24 24"
    width="20"
    height="20"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    ><path
      d="m21 11-8.500 8.500a5 5 0 0 1-7-7L14 4a3.500 3.500 0 0 1 5 5l-8.500 8.500a2 2 0 0 1-3-3L15 6"
    /></svg
  ></button
>
{#if file}<span class="chat-picked"
    ><span>{file.name}</span><button
      type="button"
      aria-label="Remove attachment"
      onclick={() => (file = null)}>×</button
    ></span
  >{/if}
{#if notice}<span class="field-error" role="alert">{notice}</span>{/if}
