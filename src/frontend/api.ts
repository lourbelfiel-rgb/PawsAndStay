export class RequestError extends Error {
  constructor(
    message: string,
    public fields: Record<string, string> = {},
  ) {
    super(message);
  }
}

export async function api<T>(
  url: string,
  method: string,
  data?: unknown,
): Promise<T> {
  let response: Response;
  try {
    response = await fetch(url, {
      method,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        ...(data instanceof FormData
          ? {}
          : { 'Content-Type': 'application/json' }),
        'X-CSRF-TOKEN':
          document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? '',
      },
      body:
        data === undefined
          ? undefined
          : data instanceof FormData
            ? data
            : JSON.stringify(data),
    });
  } catch {
    throw new RequestError('Connection lost. Try again.');
  }
  if (response.status === 422) {
    const result = await response.json();
    throw new RequestError(
      'Check the highlighted fields.',
      Object.fromEntries(
        Object.entries(result.errors as Record<string, string[]>).map(
          ([key, value]) => [key, value[0]],
        ),
      ),
    );
  }
  if (!response.ok) {
    throw new RequestError(
      response.status === 419 || response.status === 401
        ? 'Your session expired. Refresh and try again.'
        : response.status === 429
          ? 'Too many requests. Try again shortly.'
          : 'Could not save this change. Try again.',
    );
  }
  return response.json();
}
