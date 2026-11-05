<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Surat Barang Masuk #{{ $incomingGood->id }} - {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; color: #111827; font: 13px/1.5 'Segoe UI', Arial, sans-serif; }
        .toolbar { display: flex; gap: 8px; justify-content: center; padding: 12px; }
        .toolbar button { border: 0; border-radius: 6px; padding: 8px 16px; cursor: pointer; font: inherit; }
        .toolbar .primary { background: #357ca5; color: #fff; }
        .page { width: 210mm; min-height: 297mm; margin: 0 auto 24px; padding: 18mm 18mm 20mm; background: #fff; box-shadow: 0 1px 6px rgba(0, 0, 0, .15); }
        .letterhead { display: flex; align-items: center; gap: 14px; padding-bottom: 10px; border-bottom: 3px double #111827; }
        .letterhead svg { width: 64px; height: 32px; }
        .letterhead h1 { margin: 0; font-size: 20px; letter-spacing: .5px; }
        .letterhead p { margin: 0; color: #4b5563; font-size: 12px; }
        h2 { margin: 22px 0 2px; text-align: center; font-size: 16px; text-decoration: underline; letter-spacing: 1px; }
        .number { text-align: center; margin: 0 0 18px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta td:first-child { width: 150px; }
        .meta td:nth-child(2) { width: 14px; }
        .items { width: 100%; border-collapse: collapse; }
        .items th, .items td { border: 1px solid #6b7280; padding: 6px 8px; }
        .items th { background: #f3f4f6; font-size: 12px; text-transform: uppercase; }
        .right { text-align: right; }
        .center { text-align: center; }
        .signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 48px; text-align: center; }
        .signatures .space { height: 72px; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .badge.verified { background: #dcfce7; color: #166534; }
        .badge.pending { background: #f3f4f6; color: #374151; }
        @page { size: A4; margin: 0; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .page { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="primary" onclick="window.print()">Cetak</button>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>

    <main class="page">
        <header class="letterhead">
            <svg viewBox="0 0 48 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M3 17C6 5 10 5 12 12C14 19 18 19 21 9C24 -1 27 9 28.5 13C30 17 33 19 36 14" stroke="#111827" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M36 14C38.5 10 41.5 8.5 45 9" stroke="#F59E0B" stroke-width="3.5" stroke-linecap="round"/>
            </svg>
            <div>
                <h1>PT JMC Indonesia</h1>
                <p>Aplikasi Pengelolaan Barang</p>
            </div>
        </header>

        <h2>SURAT BARANG MASUK</h2>
        <p class="number">Nomor: {{ $incomingGood->letter_number ?: 'BM/'.str_pad((string) $incomingGood->id, 5, '0', STR_PAD_LEFT).'/'.$incomingGood->created_at?->format('Y') }}</p>

        <table class="meta">
            <tr><td>Tanggal Masuk</td><td>:</td><td>{{ $incomingGood->created_at?->locale('id')->translatedFormat('l, d F Y H:i') }}</td></tr>
            <tr><td>Asal Barang</td><td>:</td><td>{{ $incomingGood->origin }}</td></tr>
            <tr><td>Penerima (Operator)</td><td>:</td><td>{{ $incomingGood->operator->name }}</td></tr>
            <tr><td>Kategori</td><td>:</td><td>{{ $incomingGood->subCategory->category->name }} / {{ $incomingGood->subCategory->name }}</td></tr>
            <tr><td>Lampiran</td><td>:</td><td>{{ $incomingGood->attachment_name ?? '-' }}</td></tr>
            <tr>
                <td>Status</td><td>:</td>
                <td>
                    @if ($incomingGood->is_verified)
                        <span class="badge verified">Terverifikasi</span>
                    @else
                        <span class="badge pending">Belum Diverifikasi</span>
                    @endif
                </td>
            </tr>
        </table>

        <p>Dengan ini menerangkan bahwa barang-barang berikut telah diterima dengan rincian:</p>

        <table class="items">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Harga (Rp)</th>
                    <th>Jumlah</th>
                    <th>Total (Rp)</th>
                    <th>Tgl. Expired</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($incomingGood->items as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>{{ $item->code }}</td>
                        <td>{{ $item->name }}</td>
                        <td class="right">{{ number_format($item->price, 0, ',', '.') }}</td>
                        <td class="center">{{ $item->quantity }} {{ $item->unit }}</td>
                        <td class="right">{{ number_format($item->total, 0, ',', '.') }}</td>
                        <td class="center">{{ $item->expired_at?->format('d/m/Y') ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="right">Total Keseluruhan</th>
                    <th class="right">{{ number_format($grandTotal, 0, ',', '.') }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        <section class="signatures">
            <div>
                <div>Pengirim</div>
                <div class="space"></div>
                <div>( ........................ )</div>
            </div>
            <div>
                <div>Penerima</div>
                <div class="space"></div>
                <div>( {{ $incomingGood->operator->name }} )</div>
            </div>
            <div>
                <div>Mengetahui</div>
                <div class="space"></div>
                <div>( ........................ )</div>
            </div>
        </section>
    </main>

    <script>
        window.addEventListener('load', () => window.print());
    </script>
</body>
</html>
