export type JsonResult<T> = {
    ok: boolean;
    status: number;
    data: T | null;
    message: string | null;
};

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : null;
}

/**
 * Same-origin JSON request with Laravel's CSRF header. Never throws: network and
 * server failures come back as a result with a user-friendly message.
 */
export async function requestJson<T>(
    method: 'POST' | 'PUT' | 'DELETE',
    url: string,
    body?: unknown,
): Promise<JsonResult<T>> {
    const token = xsrfToken();

    try {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(token ? { 'X-XSRF-TOKEN': token } : {}),
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });

        const data = (await response.json().catch(() => null)) as
            | (T & { message?: string; errors?: Record<string, string[]> })
            | null;
        const firstError = data?.errors
            ? Object.values(data.errors)[0]?.[0]
            : undefined;

        return {
            ok: response.ok,
            status: response.status,
            data: response.ok ? data : null,
            message: response.ok
                ? null
                : (firstError ??
                  data?.message ??
                  'Something went wrong. Please try again.'),
        };
    } catch {
        return {
            ok: false,
            status: 0,
            data: null,
            message: 'Network error. Check your connection and try again.',
        };
    }
}
