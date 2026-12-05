<script lang="ts">
  import { onMount, tick } from 'svelte';
  import { api, RequestError } from '../api';
  import Attachment from './Attachment.svelte';
  import AttachButton from './AttachButton.svelte';

  interface ChatMessage {
    id: number;
    sender: 'user' | 'bot' | 'staff';
    body: string;
    created_at: string;
    attachment?: { url: string; name: string; image: boolean } | null;
  }
  interface ChatState {
    thread: number | null;
    mode: 'bot' | 'human';
    status: 'open' | 'closed';
    unread: boolean;
    messages: ChatMessage[];
    reset?: boolean;
  }
  let dialog: HTMLDialogElement;
  let launcher: HTMLButtonElement;
  let open = $state(false);
  let input: HTMLInputElement;
  let log: HTMLDivElement;
  let question = $state('');
  let file = $state<File | null>(null);
  let messages = $state<ChatMessage[]>([]);
  let mode = $state<'bot' | 'human'>('bot');
  let unread = $state(false);
  let thread = 0;
  let sending = $state(false);
  let error = $state('');
  const names = { user: 'You', bot: 'Assistant', staff: 'Support' };

  function apply(state: ChatState) {
    mode = state.mode;
    unread = open ? false : state.unread;
    const grew = state.messages.length > 0;
    if (state.reset) messages = state.messages;
    else if (grew) messages = [...messages, ...state.messages];
    thread = state.thread ?? 0;
    if (grew) tick().then(() => log && (log.scrollTop = log.scrollHeight));
  }
  const lastId = () => (thread ? (messages.at(-1)?.id ?? 0) : 0);
  async function refresh() {
    if (document.hidden) return;
    try {
      apply(
        await api<ChatState>(
          `/chat?after=${lastId()}&thread=${thread}${open ? '&open=1' : ''}`,
          'GET',
        ),
      );
    } catch {}
  }
  async function toggle() {
    if (open) return close();
    dialog.show();
    open = true;
    unread = false;
    await refresh();
    await tick();
    input.focus();
  }
  function close() {
    dialog.close();
    open = false;
    launcher.focus();
  }
  async function send(text = question) {
    const message = text.trim().slice(0, 500);
    if ((!message && !file) || sending) return;
    sending = true;
    error = '';
    try {
      let body: FormData | object = { message, after: lastId(), thread };
      if (file) {
        const form = new FormData();
        form.set('message', message);
        form.set('after', String(lastId()));
        form.set('thread', String(thread));
        form.set('attachment', file);
        body = form;
      }
      apply(await api<ChatState>('/chat', 'POST', body));
      question = '';
      file = null;
    } catch (e) {
      error =
        e instanceof RequestError ? e.message : 'Could not send. Try again.';
    }
    sending = false;
    await tick();
    input?.focus();
  }
  onMount(() => {
    refresh();
    let ticks = 0;
    const timer = setInterval(() => {
      if (open || ++ticks % 4 === 0) refresh();
    }, 5000);
    return () => clearInterval(timer);
  });
</script>

<svelte:window
  onkeydown={(event) => {
    if (open && event.key === 'Escape') {
      event.preventDefault();
      close();
    }
  }}
/>
<button
  bind:this={launcher}
  class="chat-launcher"
  type="button"
  onclick={toggle}
  aria-label={open ? 'Close support' : 'Open support'}
  title="Support"
  aria-expanded={open}
  aria-controls="support-chat"
  aria-haspopup="dialog"
  ><svg
    aria-hidden="true"
    viewBox="0 0 24 24"
    width="24"
    height="24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    ><path
      d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"
    /><path d="M8 11h8m-8 4h5" /></svg
  >{#if unread}<span class="chat-dot" aria-hidden="true"></span>{/if}</button
>
<dialog
  id="support-chat"
  class="chat-dialog"
  bind:this={dialog}
  aria-labelledby="chat-title"
  data-lenis-prevent
>
  <div class="chat-heading">
    <div>
      <h2 id="chat-title">Support</h2>
      <small>{mode === 'human' ? 'Support team' : 'Automated replies'}</small>
    </div>
    <button type="button" onclick={close} aria-label="Close chat"
      ><svg
        aria-hidden="true"
        viewBox="0 0 24 24"
        width="20"
        height="20"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"><path d="m6 6 12 12M6 18 18 6" /></svg
      ></button
    >
  </div>
  <div class="chat-log" bind:this={log} role="log" aria-live="polite">
    {#each messages as message (message.id)}<p
        class:chat-mine={message.sender === 'user'}
        class:chat-staff={message.sender === 'staff'}
      >
        <span class="visually-hidden"
          >{names[message.sender]}:
        </span>{message.body}{#if message.attachment}<Attachment
            file={message.attachment}
          />{/if}
      </p>{:else}<p>How can we help?</p>{/each}
  </div>
  <div class="chat-quick">
    {#each ['Services', 'Rates', 'Payments', 'Hours'] as topic}<button
        type="button"
        onclick={() => send(topic)}>{topic}</button
      >{/each}{#if mode === 'bot'}<button
        type="button"
        onclick={() => send('Get me through support')}
        >Get me through support</button
      >{/if}
  </div>
  {#if error}<p class="field-error" role="alert">{error}</p>{/if}
  <form
    onsubmit={(event) => {
      event.preventDefault();
      send();
    }}
  >
    <label class="visually-hidden" for="question">Message</label>
    <div class="chat-input">
      <input
        id="question"
        bind:this={input}
        bind:value={question}
        maxlength={500}
        autocomplete="off"
        placeholder="Message…"
      /><AttachButton bind:file disabled={sending} /><button
        class="btn"
        aria-label="Send message"
        disabled={(!question.trim() && !file) || sending}
        ><svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          width="20"
          height="20"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          stroke-linejoin="round"
          ><path d="m22 2-7 20-4-9-9-4L22 2ZM22 2 11 13" /></svg
        ></button
      >
    </div>
  </form>
</dialog>
