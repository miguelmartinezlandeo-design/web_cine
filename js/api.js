// >>> Token y envío comunes para las interacciones públicas.
export async function post(url, data) {
    const token = document.querySelector('meta[name="csrf-interacciones"]')?.content || '';
    const body = data instanceof FormData ? data : new URLSearchParams(data);
    body.set('csrf', token);
    const response = await fetch(url, { method: 'POST', body });
    return await response.json();
}
