<script lang="ts">
  import { statusKey, statusLabel } from '../../admin';
  let { status }: { status: string } = $props();
</script>

<span class={`chip chip-${statusKey(status)}`}>{statusLabel(status)}</span>
