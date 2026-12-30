/*
 * S-LINTAS 22 / FR-AUTH-01 #5: sesi berakhir (401) mengarahkan ke login
 * dengan membawa halaman saat ini sebagai return URL. Server hanya
 * menampilkan tautan kembali bila URL itu aman (path relatif / host sendiri).
 */
export function arahkanKeLogin(urlLogin = '/login') {
    const dasar = urlLogin || '/login';
    const kembali = window.location.pathname + window.location.search;
    const pemisah = dasar.includes('?') ? '&' : '?';

    window.location.assign(`${dasar}${pemisah}redirect=${encodeURIComponent(kembali)}`);
}
