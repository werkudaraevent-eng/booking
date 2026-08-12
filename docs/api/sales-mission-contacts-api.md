# Sales Mission Contacts API - Developer Guide

## Tujuan

API ini menyediakan data kontak perusahaan yang pernah dicatat melalui modul Sales Mission. Endpoint ini ditujukan untuk integrasi server-to-server, misalnya untuk mengisi contact directory, CRM internal, atau aplikasi follow-up sales.

Sumber data saat ini adalah riwayat `sales_mission_details`. Satu kontak dibentuk dari kombinasi nama perusahaan dan nama PIC yang sudah dinormalisasi. Jika orang yang sama dikunjungi beberapa kali, API mengirim satu kontak dengan informasi kunjungan paling baru dan jumlah seluruh kunjungannya.

## Endpoint

```text
GET https://booking.werkudaragroup.com/api/v1/sales-mission/contacts
```

Gunakan header berikut pada setiap request:

```http
Accept: application/json
Authorization: Bearer <YOUR_TOKEN>
```

Token merupakan rahasia sistem. Simpan di secret manager atau environment variable backend. Jangan memasukkan token ke source code frontend, query string, screenshot, atau log aplikasi.

## Query Parameter

| Parameter | Tipe | Default | Keterangan |
| --- | --- | --- | --- |
| `search` | string | kosong | Mencari perusahaan, PIC, jabatan, telepon, email, kota, atau provinsi. Maksimal 100 karakter. |
| `city` | string | kosong | Filter kota secara tepat. |
| `province` | string | kosong | Filter provinsi secara tepat. |
| `updated_since` | ISO 8601 datetime | kosong | Hanya mengirim kontak yang berubah sejak waktu tersebut. |
| `page` | integer | `1` | Nomor halaman. |
| `per_page` | integer | `50` | Jumlah data per halaman, minimal 1 dan maksimal 100. |

Contoh:

```text
/api/v1/sales-mission/contacts?search=Bussan&city=Jakarta%20Selatan&per_page=25
```

## Contoh Request

### cURL

```bash
curl --request GET \
  --url "https://booking.werkudaragroup.com/api/v1/sales-mission/contacts?per_page=50" \
  --header "Accept: application/json" \
  --header "Authorization: Bearer $SALES_CONTACTS_API_TOKEN"
```

### PHP

```php
use Illuminate\Support\Facades\Http;

$response = Http::withToken(env('SALES_CONTACTS_API_TOKEN'))
    ->acceptJson()
    ->get('https://booking.werkudaragroup.com/api/v1/sales-mission/contacts', [
        'per_page' => 50,
        'updated_since' => $lastSuccessfulSync,
    ])
    ->throw()
    ->json();
```

### JavaScript (Node.js)

```js
const url = new URL(
  'https://booking.werkudaragroup.com/api/v1/sales-mission/contacts'
);
url.searchParams.set('per_page', '50');

const response = await fetch(url, {
  headers: {
    Accept: 'application/json',
    Authorization: `Bearer ${process.env.SALES_CONTACTS_API_TOKEN}`,
  },
});

if (!response.ok) {
  throw new Error(`Sales contacts API failed: ${response.status}`);
}

const payload = await response.json();
```

## Contoh Response

Data di bawah hanya contoh dan bukan data produksi.

```json
{
  "api_version": "v1",
  "data": [
    {
      "id": "8a8843f53c...",
      "name": "Nindy Amalia",
      "position": "Procurement Manager",
      "phone": "081200000001",
      "email": "nindy@example.test",
      "company": {
        "name": "Bussan Auto Finance",
        "address": "Jl. TB Simatupang No. 1",
        "city": "Jakarta Selatan",
        "province": "DKI Jakarta"
      },
      "sales_mission": {
        "sales_name": "Follow Up BAF",
        "assigned_teams": ["KBN"],
        "total_visits": 2,
        "first_visit_at": "2026-06-10T09:00:00+07:00",
        "last_visit_at": "2026-07-08T13:00:00+07:00"
      },
      "source": {
        "latest_sales_mission_detail_id": 11,
        "updated_at": "2026-07-08T14:00:00+07:00"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 5,
    "per_page": 50,
    "to": 50,
    "total": 210
  },
  "links": {
    "first": "https://booking.werkudaragroup.com/api/v1/sales-mission/contacts?page=1",
    "last": "https://booking.werkudaragroup.com/api/v1/sales-mission/contacts?page=5",
    "prev": null,
    "next": "https://booking.werkudaragroup.com/api/v1/sales-mission/contacts?page=2"
  }
}
```

## Arti Field Penting

| Field | Keterangan |
| --- | --- |
| `id` | ID stabil berbentuk SHA-256 dari kombinasi nama perusahaan dan PIC. Gunakan untuk upsert pada sistem tujuan. |
| `sales_mission.sales_name` | Nama kegiatan Sales Mission paling baru untuk kontak tersebut. |
| `assigned_teams` | Tim yang ditugaskan pada kegiatan paling baru. |
| `total_visits` | Jumlah catatan kunjungan untuk kombinasi perusahaan dan PIC. |
| `source.updated_at` | Waktu perubahan terakhir yang dipakai untuk incremental sync. |

Jika nama perusahaan atau nama PIC dikoreksi, nilai `id` dapat berubah karena identitas kontak saat ini dibentuk dari kedua nama tersebut. Sistem tujuan sebaiknya menyimpan juga email dan telepon untuk membantu rekonsiliasi manual.

## Pola Sinkronisasi yang Disarankan

1. Jalankan full sync pertama tanpa `updated_since`.
2. Baca seluruh halaman sampai `links.next` bernilai `null`.
3. Upsert data berdasarkan `id`; jangan hanya menambahkan baris baru.
4. Simpan nilai `source.updated_at` terbesar hanya setelah seluruh halaman berhasil diproses.
5. Pada proses berikutnya, kirim nilai tersebut melalui `updated_since`.
6. Beri overlap kecil, misalnya lima menit, untuk mengantisipasi perbedaan jam antarserver. Upsert membuat data overlap tetap aman.

Contoh incremental sync:

```text
GET /api/v1/sales-mission/contacts?updated_since=2026-07-08T06%3A55%3A00Z&per_page=100
```

API versi ini belum mengirim tombstone untuk data yang dihapus. Jika sistem tujuan harus sama persis, jadwalkan full reconciliation secara berkala, misalnya satu kali setiap malam.

## Error Response

| HTTP | Code | Arti |
| --- | --- | --- |
| `401` | `UNAUTHENTICATED` | Token tidak ada atau tidak valid. |
| `422` | `VALIDATION_ERROR` | Query parameter tidak sesuai format atau batas. |
| `429` | `Too Many Requests` | Batas request terlampaui. Default 60 request per menit per token. |
| `503` | `API_NOT_CONFIGURED` | Hash token belum dipasang pada server. |

Contoh error:

```json
{
  "error": {
    "code": "UNAUTHENTICATED",
    "message": "A valid Bearer token is required."
  }
}
```

## Keamanan dan Operasional

- Panggil endpoint hanya melalui HTTPS.
- Token hanya boleh berada di backend atau integration worker.
- Jangan tampilkan data kontak ini pada halaman publik.
- Batasi akses log karena response berisi data pribadi seperti telepon dan email.
- Saat token dicurigai bocor, buat token baru, ubah hash pada server, lalu perbarui secret milik integrator.
- Retry hanya untuk error jaringan, `429`, dan `5xx`. Gunakan exponential backoff dan hormati header `Retry-After` jika tersedia.

## Checklist Integrasi

- Endpoint dapat diakses dari server aplikasi tujuan.
- Token disimpan sebagai secret, bukan source code.
- Pagination diproses sampai selesai.
- Upsert menggunakan `id`.
- Timestamp sync baru disimpan setelah job sukses penuh.
- Log tidak mencetak token atau seluruh payload kontak.
- Ada monitoring untuk response non-2xx dan data sync terakhir.
