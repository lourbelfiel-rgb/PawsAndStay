<script lang="ts">
  let { errors }: { errors: Record<string, string> } = $props();
</script>

{#if Object.keys(errors).length}
  <div class="form-errors" role="alert" tabindex="-1">
    {#each Object.values(errors) as error}<p>{error}</p>{/each}
  </div>
{/if}
