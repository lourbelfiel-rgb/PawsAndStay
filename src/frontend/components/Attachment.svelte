<script lang="ts">
  let {
    file,
  }: { file: { url: string; name: string; image: boolean } } = $props();
</script>

{#if file.image}
  <a class="chat-file-image" href={file.url} target="_blank" rel="noopener"
    ><img src={file.url} alt={file.name} loading="lazy" /></a
  >
{:else}
  <a class="chat-file-link" href={file.url} download={file.name}
    ><svg
      aria-hidden="true"
      viewBox="0 0 24 24"
      width="16"
      height="16"
      fill="none"
      stroke="currentColor"
      stroke-width="1.7"
      stroke-linecap="round"
      stroke-linejoin="round"
      ><path d="M14 3H6v18h12V7zM14 3v4h4" /></svg
    >{file.name}</a
  >
{/if}
