<script lang="ts">
  import { onMount, tick } from 'svelte';
  import { api } from '../../api';
  import { clientName, when } from '../../admin';
  import type { ChatThread, ChatMessage } from '../../types';
  import Attachment from '../Attachment.svelte';
  import AttachButton from '../AttachButton.svelte';

  let {
    threads,
    refresh,
  }: { threads: ChatThread[]; refresh: () => Promise<void> } = $props();
  let selected = $state<number | null>(null);
  let messages = $state<ChatMessage[]>([]);
  let reply = $state('');
  let file = $state<File | null>(null);
  let sending = $state(false);
  let log = $state<HTMLDivElement>();
  const current = $derived(threads.find((t) => t.id === selected) ?? null);
  const name = (t: ChatThread) => clientName(t as never);

  async function load(reset = false) {
    if (selected === null || document.hidden) return;
    const after = reset ? 0 : (messages.at(-1)?.id ?? 0);
    const data = await api<{ messages: ChatMessage[] }>(
      `/admin/chats/${selected}?after=${after}`,
      'GET',
    );
    if (reset) messages = data.messages;
    else if (data.messages.length) messages = [...messages, ...data.messages];
    if (data.messages.length)
      tick().then(() => log && (log.scrollTop = log.scrollHeight));
  }
  async function pick(id: number) {
    selected = id;
    messages = [];
    await load(true);
    await refresh();
  }
  async function send(event: SubmitEvent) {
    event.preventDefault();
    if ((!reply.trim() && !file) || selected === null || sending) return;
    sending = true;
    try {
      const body = new FormData();
      body.set('message', reply.trim());
      if (file) body.set('attachment', file);
      await api(`/admin/chats/${selected}`, 'POST', body);
      reply = '';
      file = null;
      await load();
      await refresh();
    } finally {
      sending = false;
    }
  }
  async function closeChat() {
    if (
      selected === null ||
      !confirm('Close this chat? The client can start a new one.')
    )
      return;
    await api(`/admin/chats/${selected}/close`, 'POST');
    selected = null;
    messages = [];
    await refresh();
  }
  onMount(() => {
    const timer = setInterval(() => load().catch(() => {}), 3000);
    return () => clearInterval(timer);
  });
</script>

<div class="support">
  <div class="support-list">
    <ul>
      {#each threads as t (t.id)}
        <li>
          <button
            type="button"
            class="support-item"
            aria-current={t.id === selected}
            onclick={() => pick(t.id)}
          >
            <strong
              >{name(t)}{#if t.staff_unread}<b
                  class="badge"
                  aria-label="Needs a reply">New</b
                >{/if}</strong
            >
            <span>{t.preview}</span>
            <small class="muted"
              >{t.mode === 'human' ? 'With support' : 'Automated'} · {when(
                t.last_message_at,
              )}</small
            >
          </button>
        </li>
      {:else}<li class="empty" style="padding: 1.5rem">
          No open chats.
        </li>{/each}
    </ul>
  </div>
  {#if current}
    <div class="support-pane">
      <div class="support-head">
        <p>
          <strong>{name(current)}</strong><br /><span class="muted"
            >{current.email}{current.phone ? ` · ${current.phone}` : ''}</span
          >
        </p>
        <button class="quiet-button" type="button" onclick={closeChat}
          >Close chat</button
        >
      </div>
      <div class="support-log" bind:this={log} role="log" aria-live="polite">
        {#each messages as m (m.id)}
          <p
            class:from-staff={m.sender === 'staff'}
            class:from-bot={m.sender === 'bot'}
          >
            <span class="sr-only"
              >{m.sender === 'staff'
                ? 'You'
                : m.sender === 'bot'
                  ? 'Assistant'
                  : 'Client'}:
            </span>{m.body}{#if m.attachment}<Attachment
              file={m.attachment}
            />{/if}<time>{when(m.created_at)}</time>
          </p>
        {/each}
      </div>
      <form class="support-reply" onsubmit={send}>
        <label class="sr-only" for="support-reply">Reply</label>
        <input
          id="support-reply"
          bind:value={reply}
          maxlength={1000}
          autocomplete="off"
          placeholder="Reply to client…"
        />
        <AttachButton bind:file disabled={sending} />
        <button class="btn" disabled={(!reply.trim() && !file) || sending}
          >Send</button
        >
      </form>
    </div>
  {:else}
    <div class="support-empty"><p>Select a chat to read and reply.</p></div>
  {/if}
</div>
