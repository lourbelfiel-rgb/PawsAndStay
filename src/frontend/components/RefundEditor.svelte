<script lang="ts">
  import { useForm } from '@inertiajs/svelte';
  import { money, type Refund } from '../types';
  import Errors from './Errors.svelte';
  let { refund }: { refund: Refund } = $props();
  const transitions: Record<string, string[]> = {
    Pending: ['Accepted', 'Rejected', 'Cancelled'],
    Accepted: ['Processing'],
    Processing: ['Refunded'],
    Rejected: [],
    Cancelled: [],
    Refunded: [],
  };
  const form = useForm(() => ({
    status: refund.status,
    admin_note: refund.admin_note ?? '',
  }));
  function submit(event: SubmitEvent) {
    event.preventDefault();
    if (
      form.status === 'Refunded' &&
      refund.status !== 'Refunded' &&
      !confirm(
        'Confirm the refund has already been sent. This records the refund only.',
      )
    )
      return;
    form.patch(`/admin/refunds/${refund.id}`);
  }
</script>

<form class="refund-form" onsubmit={submit}>
  <h3>Refund {money(refund.refund_amount)}</h3>
  <p>{refund.reason}</p>
  {#if refund.client_message}<p>{refund.client_message}</p>{/if}
  <Errors errors={form.errors} />
  <div class="field">
    <label for={`refund-${refund.id}`}>Refund status</label><select
      id={`refund-${refund.id}`}
      bind:value={form.status}
      >{#each [refund.status, ...transitions[refund.status]] as status}<option
          >{status}</option
        >{/each}</select
    >
  </div>
  <div class="field">
    <label for={`note-${refund.id}`}>Staff note</label><textarea
      id={`note-${refund.id}`}
      maxlength={1000}
      bind:value={form.admin_note}></textarea>
  </div>
  <button class="btn" disabled={form.processing}>Save refund</button>
</form>
