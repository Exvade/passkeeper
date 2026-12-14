<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kebijakan Privasi - PassKeeper</title>
    @vite('resources/css/app.css')
</head>

<body class="bg-slate-50 font-sans antialiased text-slate-600">
    <main class="max-w-2xl mx-auto px-6 py-12">
        <a href="{{ route('login') }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali</a>

        <h1 class="text-3xl font-bold text-slate-900 mt-6">Kebijakan Privasi</h1>
        <p class="text-sm text-slate-400 mt-2">Berlaku sejak 14 Desember 2026</p>

        <div
            class="mt-8 space-y-4 leading-relaxed [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:pt-5 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2">
            <p>PassKeeper adalah aplikasi untuk menyimpan password. Halaman ini menjelaskan data apa yang kami simpan,
                untuk apa, dan apa saja yang bisa Anda lakukan terhadapnya.</p>

            <h2>Data yang kami simpan</h2>
            <ul>
                <li><strong>Akun:</strong> nama, alamat email, dan ID akun Google yang Anda pakai untuk masuk. Kami
                    tidak menerima password Google Anda.</li>
                <li><strong>Isi brankas:</strong> nama aplikasi, username, URL, kategori, dan password yang Anda simpan.
                </li>
                <li><strong>Data orang lain:</strong> nama dan password orang yang Anda tambahkan sendiri, misalnya
                    keluarga. Pastikan Anda sudah mendapat izin mereka.</li>
                <li><strong>PIN:</strong> disimpan dalam bentuk hash, bukan PIN aslinya.</li>
                <li><strong>Sesi:</strong> alamat IP, jenis browser, dan waktu aktivitas terakhir, supaya Anda tetap
                    masuk.</li>
                <li><strong>Log error:</strong> catatan teknis saat terjadi gangguan.</li>
            </ul>

            <h2>Cara kami melindungi password</h2>
            <p>Password di dalam brankas dienkripsi dengan AES-256 sebelum disimpan. Nama aplikasi, username, URL, dan
                kategori tidak dienkripsi.</p>
            <p><strong>Yang perlu Anda ketahui:</strong> kunci enkripsi disimpan di server kami, bukan di perangkat
                Anda. Artinya, pengelola server secara teknis dapat membuka password yang tersimpan. Pertimbangkan hal
                ini sebelum menyimpan password yang sangat penting.</p>

            <h2>Penggunaan data</h2>
            <p>Data hanya dipakai untuk menjalankan PassKeeper. Kami tidak menjual data Anda dan tidak memakainya untuk
                iklan.</p>

            <h2>Pihak lain yang terlibat</h2>
            <ul>
                <li><strong>Google Sign-In</strong> untuk proses masuk.</li>
                <li><strong>Google Favicon</strong> untuk menampilkan ikon situs. Kalau Anda mengisi URL, browser Anda
                    mengirim nama domainnya ke Google. Kosongkan URL kalau tidak menginginkannya.</li>
                <li><strong>Google Fonts</strong> untuk huruf di beberapa halaman.</li>
                <li><strong>Hostinger</strong> sebagai penyedia server tempat data disimpan.</li>
            </ul>

            <h2>Cookie</h2>
            <p>Kami hanya memakai cookie yang diperlukan untuk masuk dan keamanan. Tidak ada cookie iklan atau pelacak
                dari kami.</p>

            <h2>Hak Anda</h2>
            <ul>
                <li><strong>Mengambil data:</strong> lewat tombol Export CSV di dashboard.</li>
                <li><strong>Memperbaiki data:</strong> lewat tombol edit di setiap password.</li>
                <li><strong>Menghapus akun:</strong> lewat Settings &rarr; Hapus Akun. Data langsung dihapus dari
                    database. Salinan di backup server dapat tersisa sampai backup tersebut terhapus.</li>
            </ul>
            <p>Anda juga bisa mencabut akses PassKeeper dari halaman keamanan akun Google Anda.</p>

            <h2>Perubahan dan kontak</h2>
            <p>Kalau kebijakan ini berubah, versi terbarunya akan ditampilkan di halaman ini.</p>
            @if (config('app.privacy_contact'))
                <p>Pertanyaan tentang data Anda bisa dikirim ke
                    <a class="text-indigo-600 hover:underline"
                        href="mailto:{{ config('app.privacy_contact') }}">{{ config('app.privacy_contact') }}</a>.
                </p>
            @endif
        </div>
    </main>
</body>

</html>
