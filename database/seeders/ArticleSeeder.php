<?php

namespace Database\Seeders;

use App\Models\Article;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $articles = [
            [
                'slug' => 'catatan-perjalanan-umroh-dari-purwokerto',
                'category' => 'catatan',
                'is_featured' => true,
                'sort_order' => 1,
                'days_ago' => 2,
                'title' => [
                    'id' => 'Catatan Perjalanan Umroh dari Purwokerto: Rute, Persiapan, hingga Tanah Suci',
                    'en' => 'Umrah Travel Journal from Purwokerto: Route, Prep, and the Two Holy Cities',
                ],
                'excerpt' => [
                    'id' => 'Merunut ritme perjalanan jamaah dari Banyumas menuju bandara internasional, penerbangan sekitar 9 jam, hingga pengalaman spiritual di Madinah dan Makkah.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Memulai perjalanan umroh dari kota seperti Purwokerto (Banyumas) memiliki ritme tersendiri dibanding berangkat langsung dari Jakarta. Karena ada perpindahan darat terlebih dahulu sebelum terbang sekitar 9 jam ke Tanah Suci, persiapan yang rapi menjadi kunci agar energi tetap terjaga hingga tiba di hotel.</p>
<h2>1. Bereskan Tanggungan Sebelum Berangkat</h2>
<p>Agar hati tenang selama 9 hingga 12 hari di Tanah Suci, selesaikan urusan rumah dan pekerjaan sejak beberapa hari sebelumnya: delegasikan jadwal kerja, lunasi tagihan rutin, berpamitan kepada keluarga dan tetangga, serta sempatkan salat taubat memohon kelancaran perjalanan.</p>
<h2>2. Trik Koper dan Proposal Doa</h2>
<ul>
  <li><strong>Catat isi koper:</strong> Buat daftar tertulis barang di dalam koper untuk mencegah tercecer saat perpindahan hotel Madinah–Makkah atau pemeriksaan bandara.</li>
  <li><strong>Siapkan buku doa pribadi:</strong> Tuliskan doa pribadi, keluarga, dan titipan kerabat agar tetap fokus di tempat-tempat mustajab.</li>
  <li><strong>Camilan kabin:</strong> Selipkan roti, kurma, atau biskuit kecil di tas kabin untuk berjaga-jaga bila jadwal penerbangan tertunda.</li>
</ul>
<h2>3. Kebersamaan dari Perjalanan Darat</h2>
<p>Perjalanan rombongan menuju bandara menggunakan bus atau kereta justru menjadi waktu terbaik membangun keakraban. Saling membantu koper dan mendampingi jamaah lansia sejak awal membuat suasana umroh jauh lebih hangat dan penuh kekeluargaan.</p>
<div class="rihlah-callout"><strong>Tips Rihlah:</strong> Simpan paspor, kartu hotel, kontak Tour Leader, dan obat harian di satu tas selempang kecil yang selalu menempel di tubuh selama perjalanan darat maupun udara.</div>
HTML,
                ],
            ],
            [
                'slug' => 'faktor-cuaca-dan-kondisi-kenyamanan-umroh',
                'category' => 'musim-cuaca',
                'is_featured' => true,
                'sort_order' => 2,
                'days_ago' => 3,
                'title' => [
                    'id' => 'Faktor Cuaca dan Kondisi Lain yang Memengaruhi Kenyamanan Ibadah Umroh',
                    'en' => 'Weather & Key Conditions That Shape Your Umrah Comfort',
                ],
                'excerpt' => [
                    'id' => 'Kenali perbedaan suhu Makkah dan Madinah sepanjang tahun—dari sejuknya musim dingin 11°C hingga puncak panas di atas 45°C—serta dampaknya pada stamina.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Kenyamanan ibadah umroh tidak hanya ditentukan oleh niat yang tulus, tetapi juga kesiapan tubuh menghadapi iklim gurun Arab Saudi yang berbeda jauh dengan udara tropis Indonesia—khususnya tingkat kelembapan yang rendah.</p>
<h2>Gambaran Musim di Makkah dan Madinah</h2>
<table>
  <thead><tr><th>Musim &amp; Bulan</th><th>Suhu Siang Makkah</th><th>Suhu Malam Madinah</th><th>Kondisi Umum</th></tr></thead>
  <tbody>
    <tr><td>Musim Dingin (Des–Feb)</td><td>28°C – 31°C</td><td>11°C – 14°C</td><td>Paling sejuk &amp; nyaman untuk lansia dan keluarga</td></tr>
    <tr><td>Peralihan (Mar–Apr &amp; Okt)</td><td>32°C – 39°C</td><td>16°C – 23°C</td><td>Hangat bersahabat, malam tetap sejuk</td></tr>
    <tr><td>Musim Panas (Mei–Sep)</td><td>39°C – 46°C</td><td>23°C – 30°C</td><td>Puncak panas Juni–Agustus, perbanyak hidrasi</td></tr>
  </tbody>
</table>
<h2>Faktor Lain di Luar Suhu</h2>
<ul>
  <li><strong>Kelembapan rendah:</strong> Udara kering sering memicu bibir pecah, kulit kering, dan dehidrasi tanpa terasa berkeringat.</li>
  <li><strong>Kontras AC vs luar ruang:</strong> Bagian dalam Masjidil Haram dan Masjid Nabawi ber-AC sangat sejuk, sehingga membawa kardigan tipis sangat disarankan.</li>
  <li><strong>Kepadatan hari &amp; musim:</strong> Hari Jumat, akhir pekan Saudi (Kamis malam–Sabtu), dan Ramadhan selalu memiliki arus jamaah jauh lebih padat.</li>
</ul>
HTML,
                ],
            ],
            [
                'slug' => 'berapa-usia-ideal-menjalankan-umroh-2026',
                'category' => 'regulasi',
                'is_featured' => false,
                'sort_order' => 3,
                'days_ago' => 4,
                'title' => [
                    'id' => 'Berapa Usia Ideal Menjalankan Umroh? Ini Fakta & Aturan Resmi 2026',
                ],
                'excerpt' => [
                    'id' => 'Tidak ada batas usia maksimal resmi untuk umroh. Simak ketentuan terbaru untuk bayi, anak, dewasa, hingga lansia berdasarkan aturan 2026.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Tidak ada satu angka usia tertentu yang menjadi patokan mutlak sebagai waktu terbaik untuk umroh. Baik secara syariat maupun aturan resmi tahun 2026, ibadah umroh dapat dilaksanakan oleh segala usia selama memenuhi kesiapan kesehatan (<em>istitha'ah</em>) dan dokumen lengkap.</p>
<h2>Ringkasan Ketentuan Usia Umroh 2026</h2>
<ul>
  <li><strong>Bayi &amp; Balita (&lt;5 tahun):</strong> Diizinkan berangkat bersama orang tua/wali. Wajib memiliki <strong>paspor dan visa sendiri</strong> (tidak digabung paspor orang tua).</li>
  <li><strong>Anak &amp; Remaja (5–17 tahun):</strong> Wajib didampingi wali dan dokumen lengkap; sudah dapat didaftarkan izin area khusus tertentu melalui aplikasi Nusuk sesuai aturan berjalan.</li>
  <li><strong>Dewasa (18–64 tahun):</strong> Dapat berangkat mandiri atau bersama rombongan dengan melengkapi vaksin wajib.</li>
  <li><strong>Lansia (65+ tahun):</strong> <strong>Tidak ada batas usia maksimal resmi</strong> dari Arab Saudi untuk umroh. Disarankan cek kesehatan, membawa surat keterangan sehat, dan didampingi keluarga. Tersedia kursi roda maupun skuter listrik di masjid.</li>
</ul>
<div class="rihlah-callout"><strong>Catatan Beda dengan Haji:</strong> Berbeda dengan umroh yang fleksibel, untuk ibadah haji jamaah Indonesia berlaku batas usia minimal efektif <strong>13 tahun</strong> sesuai UU Nomor 14 Tahun 2025 (ketentuan Saudi minimal 12 tahun).</div>
HTML,
                ],
            ],
            [
                'slug' => 'memahami-biaya-tambahan-umroh-luar-paket',
                'category' => 'panduan',
                'is_featured' => false,
                'sort_order' => 4,
                'days_ago' => 5,
                'title' => [
                    'id' => 'Memahami Biaya Tambahan Umroh di Luar Harga Paket',
                ],
                'excerpt' => [
                    'id' => 'Kenali pos pengeluaran yang kerap tidak termasuk harga brosur agar anggaran umroh tetap aman tanpa kejutan saat keberangkatan.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Harga paket umroh di brosur bisa terlihat sangat berbeda antar biro travel. Penyebab utamanya sering kali bukan hanya jarak hotel atau maskapai, melainkan daftar fasilitas yang termasuk (<em>included</em>) dan belum termasuk (<em>excluded</em>).</p>
<h2>Pos Biaya yang Umum Ditanggung Jamaah</h2>
<ul>
  <li><strong>Dokumen &amp; kesehatan:</strong> Pembuatan/perpanjangan paspor, vaksinasi meningitis dan polio (bila tidak masuk paket), serta surat medis khusus.</li>
  <li><strong>Perjalanan &amp; bagasi:</strong> Transportasi dari kota asal ke bandara titik kumpul dan biaya kelebihan bagasi saat kepulangan.</li>
  <li><strong>Kebutuhan harian:</strong> Makan/minum di luar jadwal, laundry hotel, kartu SIM/paket data internasional, serta transportasi pribadi di luar agenda.</li>
  <li><strong>Permintaan khusus:</strong> Upgrade kamar Double/Single, layanan kursi roda tambahan, dan belanja oleh-oleh.</li>
</ul>
<p>Cara paling bijak adalah menyalin daftar <em>excluded</em> sejak awal pendaftaran, lalu memisahkan amplop dana cadangan darurat agar tidak terpakai untuk belanja oleh-oleh.</p>
HTML,
                ],
            ],
            [
                'slug' => 'mitos-dosa-dibalas-kontan-di-makkah',
                'category' => 'tips-ibadah',
                'is_featured' => true,
                'sort_order' => 5,
                'days_ago' => 7,
                'title' => [
                    'id' => 'Mitos Dosa Dibalas Kontan di Makkah: Fakta atau Ketakutan Semata?',
                ],
                'excerpt' => [
                    'id' => 'Membedah secara jernih berdasarkan QS. Al-Hajj: 25 dan penjelasan ulama agar rasa cemas berlebihan tidak menghalangi niat menuju Baitullah.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Banyak calon jamaah merasa gentar sebelum berangkat karena cerita bahwa setiap dosa akan langsung dibalas kontan secara fisik di Makkah. Kekhawatiran ini sering membuat orang menunda taubat dan menafsirkan setiap kejadian kecil—seperti sandal hilang atau tersesat—sebagai azab seketika.</p>
<h2>Penjelasan Al-Qur'an dan Ulama</h2>
<p>Benar bahwa Tanah Haram memiliki kemuliaan besar. Allah berfirman dalam <strong>QS. Al-Hajj: 25</strong> mengenai beratnya ancaman bagi siapa yang berniat melakukan kezaliman di sana. Namun para ulama, termasuk Ibnu Qayyim dalam <em>Zadul Ma'ad</em>, menjelaskan bahwa pelipatgandaan dosa di Tanah Haram terletak pada <strong>bobot dan kualitas keburukannya</strong> (<em>kaifiyah</em>), bukan otomatis memicu hukuman fisik instan pada setiap kekhilafan.</p>
<h2>Sikap Sehat Seorang Tamu Allah</h2>
<ul>
  <li><strong>Hindari su'udzon:</strong> Ujian teknis atau lelah fisik pernah dialami para Nabi dan generasi terbaik; jangan menilai buruk amal diri sendiri maupun orang lain hanya karena sebuah kendala.</li>
  <li><strong>Bawa harapan, bukan teror:</strong> Makkah adalah rumah rahmat dan ampunan. Justru karena merasa banyak kekurangan, datanglah dengan taubat nasuha dan doa.</li>
  <li><strong>Siapkan adab &amp; ilmu:</strong> Memahami fikih ihram dan larangan Tanah Haram sejak manasik akan menjaga hati tetap tenang.</li>
</ul>
HTML,
                ],
            ],
            [
                'slug' => 'jam-paling-sepi-tawaf-dan-adab-hajar-aswad',
                'category' => 'tips-ibadah',
                'is_featured' => false,
                'sort_order' => 6,
                'days_ago' => 11,
                'title' => [
                    'id' => 'Jam Paling Sepi Tawaf & Mencium Hajar Aswad Tanpa Desak-Desakan',
                ],
                'excerpt' => [
                    'id' => 'Pemetaan jam lengang di pelataran Mataf, strategi arus spiral yang aman, serta keutamaan istilam bila kondisi padat.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Kepadatan Masjidil Haram bersifat dinamis mengikuti musim dan jadwal salat fardu. Namun pada hari-hari reguler, ada tiga jendela waktu yang umumnya terasa jauh lebih lengang untuk bertawaf dengan khusyuk.</p>
<table>
  <thead><tr><th>Rentang Waktu (WAS)</th><th>Kepadatan</th><th>Suhu &amp; Saran Jamaah</th></tr></thead>
  <tbody>
    <tr><td>07.30 – 10.00 Pagi</td><td>Rendah – Sedang</td><td>Sejuk–hangat; sangat cocok untuk lansia, keluarga &amp; pemula</td></tr>
    <tr><td>13.00 – 15.00 Siang</td><td>Sangat Rendah</td><td>Panas terik; disarankan untuk fisik prima dengan hidrasi cukup</td></tr>
    <tr><td>00.00 – 02.30 Dini Hari</td><td>Rendah – Sedang</td><td>Sejuk &amp; tenang sebelum gelombang Tahajud dan Subuh</td></tr>
  </tbody>
</table>
<h2>Adab Mendekati Hajar Aswad</h2>
<ul>
  <li><strong>Arus spiral, jangan memotong:</strong> Mulai dari lingkar luar lalu geser perlahan ke dalam seiring putaran.</li>
  <li><strong>Utamakan <em>istilam</em> saat padat:</strong> Mencium Hajar Aswad hukumnya sunnah. Bila berisiko cedera, cukup menghadap ke arahnya, angkat tangan kanan, ucapkan <em>Bismillahi Allahu Akbar</em>, dan cium telapak tangan.</li>
  <li><strong>Hindari joki tidak resmi:</strong> Jasa tarikan berbayar ke Hajar Aswad dilarang otoritas dan berisiko tinggi menimbulkan cedera maupun penipuan.</li>
</ul>
<p>Sebagai catatan, hari Jumat serta akhir pekan di Saudi (Kamis malam dan Sabtu) cenderung jauh lebih padat dibanding hari kerja biasa.</p>
HTML,
                ],
            ],
            [
                'slug' => 'panduan-persiapan-fisik-dan-dokumen-umroh-pertama',
                'category' => 'panduan',
                'is_featured' => false,
                'sort_order' => 7,
                'days_ago' => 14,
                'title' => [
                    'id' => 'Panduan Lengkap Persiapan Fisik & Dokumen Umroh Pertama Kali',
                ],
                'excerpt' => [
                    'id' => 'Langkah praktis 60 hari sebelum berangkat bagi jamaah pemula—dari latihan jalan kaki bertahap hingga verifikasi vaksin dan visa.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Rangkaian tawaf dan sa'i menuntut tubuh berjalan beberapa kilometer dalam satu rangkaian ibadah, belum lagi jarak hotel ke masjid yang dilakukan berkali-kali sehari. Jamaah umroh pertama kali sangat terbantu jika menyiapkan fisik dan dokumen sejak 6–8 minggu sebelumnya.</p>
<h2>Latihan Fisik Bertahap</h2>
<ul>
  <li>Mulai jalan santai 20–30 menit setiap pagi atau sore, naikkan bertahap ke 5.000–8.000 langkah per hari.</li>
  <li>Biasakan memakai alas kaki yang benar-benar akan dipakai saat umroh agar kaki tidak lecet di hari pertama.</li>
  <li>Lakukan pemeriksaan kesehatan dasar bagi yang memiliki riwayat hipertensi, diabetes, atau nyeri lutut.</li>
</ul>
<h2>Checklist Dokumen Awal</h2>
<p>Pastikan paspor berlaku minimal 6 bulan sejak tanggal keberangkatan, sertifikat vaksin meningitis (minimal 10 hari sebelum tiba) dan polio IPV sesuai ketentuan terbaru siap dalam bentuk e-ICV resmi, serta ikuti sesi manasik sebelum berangkat.</p>
HTML,
                ],
            ],
            [
                'slug' => 'umroh-awal-tahun-syawal-atau-ramadhan',
                'category' => 'musim-cuaca',
                'is_featured' => false,
                'sort_order' => 8,
                'days_ago' => 16,
                'title' => [
                    'id' => 'Umroh Awal Tahun, Syawal, atau Ramadhan: Mana Paling Worth It?',
                ],
                'excerpt' => [
                    'id' => 'Perbandingan jujur soal cuaca, kepadatan masjid, biaya paket, dan nuansa spiritual untuk membantu menentukan bulan berangkat terbaik.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Setiap musim umroh memiliki kelebihan tersendiri. Pilihan paling <em>worth it</em> bergantung pada prioritas Anda: kenyamanan fisik, anggaran, atau atmosfer puncak spiritual.</p>
<table>
  <thead><tr><th>Periode</th><th>Kelebihan Utama</th><th>Hal yang Perlu Dipertimbangkan</th></tr></thead>
  <tbody>
    <tr><td>Awal Tahun (Jan–Feb)</td><td>Musim dingin sejuk (Makkah siang 28–31°C, malam Madinah 11–14°C)</td><td>Siapkan jaket untuk malam hari &amp; pelembap udara kering</td></tr>
    <tr><td>Syawal</td><td>Kepadatan jauh lebih longgar dibanding Ramadhan; harga lebih bersaing</td><td>Suhu mulai menghangat memasuki akhir musim semi</td></tr>
    <tr><td>Ramadhan</td><td>Keutamaan pahala besar &amp; atmosfer iftar/tarawih yang tak tergantikan</td><td>Harga puncak &amp; kepadatan masjid sangat tinggi</td></tr>
  </tbody>
</table>
<p>Untuk jamaah lansia, keluarga dengan anak kecil, atau umroh pertama kali, Januari–Februari dan Syawal biasanya memberi pengalaman yang paling seimbang dan nyaman.</p>
HTML,
                ],
            ],
            [
                'slug' => 'perlengkapan-umroh-musim-dingin',
                'category' => 'musim-cuaca',
                'is_featured' => false,
                'sort_order' => 9,
                'days_ago' => 18,
                'title' => [
                    'id' => 'Perlengkapan Umroh yang Harus Dibawa Saat Musim Dingin',
                ],
                'excerpt' => [
                    'id' => 'Jangan salah kostum saat suhu malam Madinah turun ke 11°C. Ini panduan packing pakaian berlapis dan barang tas harian.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Banyak jamaah Indonesia mengira Arab Saudi selalu panas menyengat, padahal pada Desember–Februari suhu malam di Madinah bisa turun hingga <strong>11°C–14°C</strong> ditambah hembusan angin gurun yang kering.</p>
<h2>Prinsip Pakaian Berlapis (Layering)</h2>
<ul>
  <li>Bawa pakaian ibadah yang mudah dilapis: manset/kaus dalam hangat, gamis atau baju utama, plus jaket atau kardigan yang mudah dilepas ketika matahari naik di siang hari.</li>
  <li>Kaus kaki tebal nyaman dan alas kaki anti-selip yang sudah biasa dipakai berjalan jauh.</li>
  <li>Pelembap kulit, lip balm, dan cairan pencuci mata/saline bila mata mudah kering.</li>
</ul>
<h2>Pisahkan Tas Harian dan Koper</h2>
<p>Di dalam tas harian kecil, selalu simpan salinan dokumen perjalanan, kartu hotel, kontak pembimbing, ponsel, pengisi daya + adaptor sesuai colokan Saudi, serta obat pribadi sesuai kebutuhan.</p>
HTML,
                ],
            ],
            [
                'slug' => 'syarat-umroh-ibu-hamil-maskapai',
                'category' => 'kesehatan',
                'is_featured' => false,
                'sort_order' => 10,
                'days_ago' => 20,
                'title' => [
                    'id' => 'Syarat Umroh Ibu Hamil: Usia Kandungan Aman & Surat Maskapai',
                ],
                'excerpt' => [
                    'id' => 'Kehamilan tidak otomatis melarang umroh, tetapi hitung usia kandungan saat tanggal pulang dan cek syarat medis tertulis maskapai.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Kehamilan tidak otomatis menghalangi seorang Muslimah menunaikan umroh, namun membutuhkan persetujuan dokter kandungan serta konfirmasi tertulis dari maskapai sebelum Anda melunasi paket.</p>
<h2>Contoh Ketentuan Maskapai Utama</h2>
<ul>
  <li><strong>SAUDIA:</strong> Ibu hamil diperbolehkan terbang hingga bulan ke-8 tanpa izin medis. Izin medis wajib apabila perkiraan lahir kurang dari 4 minggu, terdapat ketidakpastian tanggal persalinan, atau riwayat kehamilan ganda/komplikasi (surat medis diterbitkan dalam waktu 10 hari sebelum jadwal penerbangan).</li>
  <li><strong>Garuda Indonesia:</strong> Informasi publik membedakan kehamilan normal di bawah 32 minggu dengan usia 32–36 minggu yang wajib menyertakan surat medis/formulir MEDIF (periksa kembali kebijakan terbaru saat memesan karena aturan kehamilan tunggal/ganda &amp; urutan kehamilan dapat berlaku berbeda).</li>
</ul>
<div class="rihlah-callout"><strong>Penting:</strong> Jangan hanya menghitung usia kandungan di hari berangkat. Jika paket berlangsung 9–12 hari, usia kandungan saat <strong>penerbangan pulang</strong> bisa saja sudah melewati batas izin maskapai.</div>
HTML,
                ],
            ],
            [
                'slug' => 'panduan-kereta-cepat-haramain-aturan-bagasi',
                'category' => 'panduan',
                'is_featured' => true,
                'sort_order' => 11,
                'days_ago' => 22,
                'title' => [
                    'id' => 'Panduan Naik Kereta Cepat Haramain Makkah–Madinah & Aturan Tas Terbaru',
                ],
                'excerpt' => [
                    'id' => 'Pangkas 6 jam perjalanan bus jadi 2 jam lebih! Cek batas ketat dimensi koper 25 kg, kelas kursi, dan aturan miqat.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Kereta Cepat Haramain (Haramain High Speed Railway) menjadi favorit jamaah karena memangkas waktu tempuh Madinah–Makkah dari sekitar 6 jam naik bus menjadi hanya sekitar 2 jam lebih.</p>
<h2>Aturan Bagasi Resmi Haramain</h2>
<p>Perhatikan bahwa aturan bagasi kereta <strong>berbeda dengan pesawat</strong> dan diperiksa ketat sebelum naik:</p>
<ul>
  <li><strong>1 koper besar</strong> dengan berat maksimal <strong>25 kg</strong> dan dimensi maksimal <strong>65 × 55 × 35 cm</strong> (termasuk roda &amp; gagang).</li>
  <li><strong>1 tas tangan/kabin kecil</strong> (ransel, tas laptop, atau tas selempang).</li>
</ul>
<h2>Pilihan Kelas &amp; Tips Miqat</h2>
<table>
  <thead><tr><th>Kelas</th><th>Kursi &amp; Fasilitas</th><th>Kisaran Tarif Referensi</th></tr></thead>
  <tbody>
    <tr><td>Economy</td><td>Konfigurasi 2–2 nyaman, stopkontak, kafetaria berbayar</td><td>±150 – 320 SAR</td></tr>
    <tr><td>Business</td><td>Konfigurasi 2–1 lega, VIP Lounge stasiun, sajian makan</td><td>±280 – 580 SAR</td></tr>
  </tbody>
</table>
<p>Jika berangkat umroh dari Madinah menuju Makkah dengan kereta cepat, pastikan sudah mengenakan pakaian ihram dan berniat miqat sesuai arahan pembimbing sebelum melewati batas miqat, serta bawa jaket tipis karena suhu AC kabin cukup dingin.</p>
HTML,
                ],
            ],
            [
                'slug' => 'aturan-ketat-obat-obatan-arab-saudi-sfda',
                'category' => 'kesehatan',
                'is_featured' => false,
                'sort_order' => 12,
                'days_ago' => 25,
                'title' => [
                    'id' => 'Mengapa Arab Saudi Menerapkan Aturan Ketat terhadap Obat-Obatan?',
                ],
                'excerpt' => [
                    'id' => 'Cegah penyitaan di bandara! Pahami sistem izin elektronik CDS SFDA (maksimal 30 hari) untuk obat terkontrol sebelum berangkat.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Otoritas pangan dan obat Arab Saudi (SFDA) menerapkan pengawasan ketat demi mencegah peredaran zat narkotika dan psikotropika lintas batas. Jamaah yang rutin mengonsumsi obat resep khusus wajib mengecek zat aktifnya sejak jauh hari.</p>
<h2>Cara Ajukan Izin Obat Terkontrol (Platform CDS)</h2>
<p>Untuk obat yang masuk daftar terkontrol (mengandung narkotika atau psikotropika), pengajuan izin kini dilakukan secara daring melalui portal resmi SFDA: <strong>cds.sfda.gov.sa</strong>.</p>
<ul>
  <li><strong>Batas jumlah:</strong> Maksimal untuk kebutuhan <strong>30 hari</strong> atau selama masa tinggal di Arab Saudi (mana yang lebih singkat).</li>
  <li><strong>Dokumen wajib:</strong> Salinan paspor, resep/laporan medis masih berlaku (diterbitkan tidak lebih dari 6 bulan sebelumnya), foto obat dan kemasan luar, data perjalanan, serta pernyataan elektronik.</li>
  <li><strong>Obat rutin non-terkontrol:</strong> Tidak memerlukan CDS, tetapi tetap wajib disimpan dalam <strong>kemasan asli</strong> lengkap dengan label zat aktif dan resep dokter.</li>
</ul>
<div class="rihlah-callout"><strong>Larangan Praktis:</strong> Jangan memindahkan obat ke wadah tanpa nama/kantong plastik polos, dan jangan pernah menerima titipan obat orang lain yang kandungannya tidak Anda pahami.</div>
HTML,
                ],
            ],
            [
                'slug' => 'aturan-foto-dan-rekam-video-masjidil-haram',
                'category' => 'regulasi',
                'is_featured' => false,
                'sort_order' => 13,
                'days_ago' => 27,
                'title' => [
                    'id' => 'Aturan Foto & Rekam Video di Masjidil Haram agar Tidak Ditegur',
                ],
                'excerpt' => [
                    'id' => 'Hindari tripod, live streaming, dan kamera mengarah ke wajah jamaah lain atau petugas keamanan agar ibadah tetap tenang.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Kebijakan di Dua Masjid Suci sangat menekankan kekhusyukan, kelancaran arus jamaah, dan privasi. Sekalipun Anda melihat pengunjung lain mengambil foto singkat, anggap itu sebagai toleransi petugas—bukan izin bebas.</p>
<h2>Yang Jelas Dilarang atau Sangat Berisiko</h2>
<ul>
  <li><strong>Perlengkapan profesional:</strong> Tripod, gimbal besar, tongkat selfie (tongsis), dan kamera DSLR berlensa besar dilarang masuk.</li>
  <li><strong>Berhenti di arus ibadah:</strong> Berhenti mendadak di tengah jalur tawaf (Mataf), sa'i, atau pintu gerbang membahayakan jamaah di belakang Anda.</li>
  <li><strong>Melanggar privasi:</strong> Memotret wajah jamaah lain (terutama perempuan dan anak-anak) tanpa izin berisiko sanksi hukum privasi Arab Saudi, lebih berat jika diunggah daring.</li>
  <li><strong>Petugas &amp; pos keamanan:</strong> Jangan pernah mengarahkan lensa ke Askar/petugas keamanan atau titik pemeriksaan—perangkat dapat diperiksa dan diminta menghapus gambar.</li>
</ul>
<p>Selesaikan dahulu seluruh rangkaian umroh sebelum memikirkan dokumentasi. Kenangan terbaik juga bisa diabadikan lewat catatan doa harian dan foto rombongan di area luar hotel atau titik yang diizinkan.</p>
HTML,
                ],
            ],
            [
                'slug' => 'persiapan-umroh-diabetes-hipertensi-bawa-insulin',
                'category' => 'kesehatan',
                'is_featured' => false,
                'sort_order' => 14,
                'days_ago' => 29,
                'title' => [
                    'id' => 'Persiapan Umroh Penderita Diabetes & Hipertensi: Tips Aman Bawa Insulin',
                ],
                'excerpt' => [
                    'id' => 'Jangan pernah simpan insulin di bagasi pesawat! Ini cara menjaga kestabilan suhu, dokumen dokter, dan pemantauan gula darah selama umroh.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Diabetes maupun hipertensi bukan penghalang untuk menunaikan umroh selama kondisi terkontrol dan obat dipersiapkan secara disiplin—terutama pengaturan suhu insulin dan penyesuaian zona waktu.</p>
<h2>Aturan Emas Membawa Insulin</h2>
<ul>
  <li><strong>Wajib masuk tas kabin:</strong> Jangan pernah menaruh insulin di bagasi tercatat pesawat karena suhu ekstrem ketinggian bisa membekukan dan merusak struktur protein insulin.</li>
  <li><strong>Simpan sejuk, jangan beku:</strong> Gunakan tas pendingin khusus (cool pack) tanpa menempelkan pen insulin langsung ke es beku, dan jauhkan dari sinar matahari langsung.</li>
  <li><strong>Cek masa pakai:</strong> Insulin yang sudah dibuka umumnya bertahan sekitar 28 hari. Periksa tidak ada kristal, gumpalan, atau perubahan warna sebelum digunakan.</li>
  <li><strong>Bawa cadangan &amp; dokumen:</strong> Siapkan surat dokter (fit-to-travel &amp; daftar obat), glukometer + strip, jarum bersih, serta camilan sehat anti-hipoglikemia di tas harian.</li>
</ul>
<div class="rihlah-callout"><strong>Info 2026:</strong> Menurut panduan pasien SFDA, beberapa varian Penfill tertentu (Actrapid, Insulatard, Mixtard 30 Penfill) mengalami penghentian bertahap pada 2026 di Arab Saudi (tersedia dalam bentuk vial). Konsultasikan cadangan merek alternatif dengan dokter sebelum berangkat.</div>
HTML,
                ],
            ],
            [
                'slug' => 'legalitas-dan-cara-cek-izin-resmi-ppiu',
                'category' => 'regulasi',
                'is_featured' => false,
                'sort_order' => 15,
                'days_ago' => 31,
                'title' => [
                    'id' => 'Legalitas & Cara Cek Izin Resmi PPIU di Siskopatuh dan Satu Haji',
                ],
                'excerpt' => [
                    'id' => 'Sebelum transfer DP umroh, luangkan 2 menit memverifikasi nama PT dan status aktif travel lewat kanal resmi Kementerian Haji dan Umrah RI.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Langkah paling cerdas sebelum membandingkan harga paket atau fasilitas hotel adalah memastikan biro travel memiliki izin resmi Penyelenggara Perjalanan Ibadah Umrah (PPIU) yang masih berstatus <strong>AKTIF</strong>.</p>
<h2>2 Kanal Resmi Verifikasi (Update 2026)</h2>
<ol>
  <li><strong>Website Siskopatuh Kementerian Haji dan Umrah RI:</strong> Buka <em>siskopatuh.haji.go.id/web/publik/info_ppiu</em> tanpa login, pilih provinsi sesuai alamat izin travel, lalu ketik <strong>nama PT / badan usaha</strong> (bukan hanya nama merek dagang). Periksa nomor SK, tanggal SK, nilai akreditasi, dan status <strong>AKTIF</strong>.</li>
  <li><strong>Aplikasi Satu Haji (Google Play):</strong> Unduh aplikasi resmi pengembang Kementerian Haji dan Umrah RI, buka menu <em>Layanan → Umrah &amp; Haji Khusus → Penyelenggara Umrah (PPIU)</em>, lalu cocokkan datanya.</li>
</ol>
<h2>Cocokkan Sebelum Membayar</h2>
<p>Selalu pastikan nama PT, nomor SK, nama direktur, dan alamat di sistem cocok dengan perjanjian tertulis, kuitansi resmi, serta nama rekening tujuan pembayaran. Bila masih ragu, hubungi kanal resmi Kementerian Haji dan Umrah RI di <strong>021-3900021 / 021-3900020</strong>.</p>
HTML,
                ],
            ],
            [
                'slug' => 'perbedaan-tour-leader-vs-muthawwif-umroh',
                'category' => 'panduan',
                'is_featured' => false,
                'sort_order' => 16,
                'days_ago' => 34,
                'title' => [
                    'id' => 'Perbedaan Peran Tour Leader vs Muthawwif Selama Ibadah Umroh',
                ],
                'excerpt' => [
                    'id' => 'Supaya tidak salah bertanya saat di Tanah Suci, kenali pembagian tugas antara pengatur logistik perjalanan dan pembimbing ibadah.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Dalam rombongan umroh yang tertata rapi, jamaah akan didampingi dua peran yang saling melengkapi agar konsentrasi ibadah tidak terpecah oleh urusan teknis.</p>
<table>
  <thead><tr><th>Aspek</th><th>Tour Leader</th><th>Muthawwif / Pembimbing Ibadah</th></tr></thead>
  <tbody>
    <tr><td>Fokus Utama</td><td>Logistik, jadwal &amp; operasional perjalanan</td><td>Tuntunan syariat &amp; pelaksanaan ibadah</td></tr>
    <tr><td>Cakupan Tugas</td><td>Bandara, bagasi, kamar hotel, bus, titik kumpul &amp; kendala teknis</td><td>Ihram, tawaf, sa'i, tahallul, doa, ziarah &amp; konsultasi fikih</td></tr>
    <tr><td>Aktif Sejak</td><td>Titik kumpul bandara tanah air hingga pulang</td><td>Tiba di Makkah/Madinah (atau sejak manasik bila satu tim)</td></tr>
  </tbody>
</table>
<p>Aturan penyelenggaraan umroh di Indonesia mewajibkan bimbingan ibadah oleh pembimbing bersertifikat dengan rasio paling sedikit <strong>1 pembimbing untuk 45 jamaah</strong>. Pastikan susunan pendamping tertulis jelas dalam rincian paket Anda.</p>
HTML,
                ],
            ],
            [
                'slug' => '12-persiapan-umroh-agar-perjalanan-lancar',
                'category' => 'panduan',
                'is_featured' => false,
                'sort_order' => 17,
                'days_ago' => 37,
                'title' => [
                    'id' => '12 Persiapan Umroh Agar Perjalanan Ibadah Berjalan Lancar',
                ],
                'excerpt' => [
                    'id' => 'Daftar ringkas 12 langkah esensial mulai dari meluruskan niat, mengecek izin PPIU, hingga menata tas harian sebelum berangkat.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Checklist 12 langkah ini membantu Anda memastikan tidak ada satu pun hal kecil yang terlewat menjelang hari keberangkatan:</p>
<ol>
  <li>Luruskan niat ikhlas dan perbanyak istighfar serta taubat.</li>
  <li>Verifikasi izin resmi PPIU di Siskopatuh / aplikasi Satu Haji.</li>
  <li>Pastikan masa berlaku paspor minimal 6 bulan sejak berangkat.</li>
  <li>Lengkapi vaksin meningitis dan polio IPV sesuai ketentuan terbaru.</li>
  <li>Lakukan pemeriksaan kesehatan &amp; siapkan resep obat rutin dalam kemasan asli.</li>
  <li>Latih ketahanan jalan kaki ringan secara rutin.</li>
  <li>Ikuti seluruh sesi manasik teori dan praktik.</li>
  <li>Selesaikan urusan rumah, tagihan, dan delegasi kerja.</li>
  <li>Susun daftar doa pribadi dan keluarga.</li>
  <li>Kemas pakaian sesuai prediksi musim (panas atau dingin).</li>
  <li>Pisahkan dokumen, obat harian, dan charger di tas kabin kecil.</li>
  <li>Siapkan anggaran tambahan di luar paket serta pelajari etika foto di masjid.</li>
</ol>
HTML,
                ],
            ],
            [
                'slug' => 'persiapan-dokumen-umroh-wajib',
                'category' => 'regulasi',
                'is_featured' => false,
                'sort_order' => 18,
                'days_ago' => 40,
                'title' => [
                    'id' => 'Persiapan Dokumen Umroh yang Wajib Dilengkapi',
                ],
                'excerpt' => [
                    'id' => 'Ringkasan berkas administratif wajib beserta aturan masa berlaku paspor dan sertifikat vaksin e-ICV agar lolos imigrasi.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Administrasi yang tertib akan mencegah penundaan visa maupun penolakan check-in di bandara. Simpan semua berkas dalam dua versi: cetak fisik di map khusus dan salinan digital di ponsel/cloud.</p>
<ul>
  <li><strong>Paspor asli:</strong> Berlaku paling singkat 6 bulan sejak tanggal keberangkatan (berlaku pula bagi bayi dan anak, tidak ikut paspor orang tua).</li>
  <li><strong>Visa umrah &amp; tiket PP:</strong> Dengan tanggal berangkat dan pulang yang jelas.</li>
  <li><strong>Sertifikat vaksin internasional (e-ICV):</strong> Bukti vaksin meningitis dan polio IPV dari fasilitas kesehatan berizin resmi.</li>
  <li><strong>Surat keterangan sehat &amp; resep obat:</strong> Terutama bagi lansia, ibu hamil (batas maskapai), atau pengguna obat rutin.</li>
  <li><strong>Bukti akomodasi &amp; polis asuransi:</strong> Tertera jelas dari PPIU atau sistem resmi penyedia layanan.</li>
</ul>
HTML,
                ],
            ],
            [
                'slug' => 'umroh-mandiri-via-nusuk-vs-ppiu-2026',
                'category' => 'regulasi',
                'is_featured' => true,
                'sort_order' => 19,
                'days_ago' => 43,
                'title' => [
                    'id' => 'Umroh Mandiri via Nusuk vs Lewat PPIU: Hitung Risiko & Biaya (Update UU 14/2025)',
                ],
                'excerpt' => [
                    'id' => 'Sejak UU 14/2025 berlaku, umrah mandiri resmi diakui secara hukum. Bandingkan biaya riil, 5 syarat wajib, dan batas pidananya.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Melalui <strong>Undang-Undang Nomor 14 Tahun 2025</strong> (berlaku sejak 4 September 2025), pemerintah Indonesia secara resmi mengakui jalur <strong>umrah mandiri</strong> di samping PPIU dan Menteri (Pasal 86 ayat 1).</p>
<h2>5 Syarat Umrah Mandiri (Pasal 87A)</h2>
<ul>
  <li>Beragama Islam.</li>
  <li>Paspor berlaku paling singkat 6 bulan sejak tanggal keberangkatan.</li>
  <li>Tiket pesawat PP Arab Saudi dengan tanggal jelas.</li>
  <li>Surat keterangan sehat dari dokter.</li>
  <li>Visa dan bukti pembelian paket layanan melalui Sistem Informasi Kementerian.</li>
</ul>
<h2>Perbandingan Biaya &amp; Risiko</h2>
<table>
  <thead><tr><th>Aspek</th><th>Umroh Mandiri</th><th>Lewat PPIU Resmi</th></tr></thead>
  <tbody>
    <tr><td>Estimasi Biaya</td><td>±Rp28–32 juta (fluktuatif, belum selalu termasuk vaksin &amp; perlengkapan)</td><td>All-in mulai ±Rp26,5 juta (sesuai kelas hotel &amp; musim)</td></tr>
    <tr><td>Fleksibilitas</td><td>Sangat fleksibel memilih tanggal, maskapai &amp; hotel</td><td>Mengikuti jadwal rombongan yang sudah tertata</td></tr>
    <tr><td>Pendampingan</td><td>Urus sendiri jika terjadi kendala visa, hotel, atau kesehatan</td><td>Didampingi Tour Leader, Muthawwif &amp; proteksi ekosistem PPIU</td></tr>
  </tbody>
</table>
<div class="rihlah-callout"><strong>Peringatan Hukum:</strong> Umrah mandiri bersifat <strong>personal</strong>. Mengorganisasi dan memobilisasi orang lain/rombongan untuk berangkat bersama tanpa izin resmi PPIU dapat dikenai sanksi pidana.</div>
HTML,
                ],
            ],
            [
                'slug' => 'syarat-wajib-vaksin-meningitis-dan-polio-ipv-2026',
                'category' => 'kesehatan',
                'is_featured' => false,
                'sort_order' => 20,
                'days_ago' => 46,
                'title' => [
                    'id' => 'Syarat Wajib Vaksin Meningitis & Polio IPV Umroh 2026',
                ],
                'excerpt' => [
                    'id' => 'Jangan mepet hari berangkat! Cek batas minimal 10 hari meningitis, aturan 1 dosis polio IPV bagi jamaah Indonesia, dan dokumen e-ICV.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Sertifikat vaksin internasional (e-ICV) bukan sekadar formalitas kesehatan, melainkan gerbang administratif keberangkatan umroh ke Arab Saudi.</p>
<ul>
  <li><strong>Vaksin Meningitis Meningokokus:</strong> Wajib bagi seluruh jamaah umroh dan diberikan paling lambat <strong>10 hari sebelum tiba di Arab Saudi</strong> agar antibodi terbentuk optimal.</li>
  <li><strong>Vaksin Polio (IPV):</strong> Jamaah asal Indonesia wajib mendapatkan minimal 1 dosis Inactivated Polio Vaccine (IPV). Ketentuan merekomendasikan pemberian dalam 12 bulan terakhir dan minimal 4 minggu sebelum kedatangan.</li>
  <li><strong>Fasilitas resmi:</strong> Pastikan vaksin dilakukan di rumah sakit atau klinik berizin yang menerbitkan e-ICV resmi. Bagi wanita usia subur, fasilitas medis umumnya melakukan skrining kehamilan (tes Gravindex) terlebih dahulu.</li>
</ul>
HTML,
                ],
            ],
            [
                'slug' => 'etika-masuk-raudhah-dan-izin-tasreh-nusuk',
                'category' => 'tips-ibadah',
                'is_featured' => false,
                'sort_order' => 21,
                'days_ago' => 49,
                'title' => [
                    'id' => 'Adab & Persiapan Masuk Raudhah Menggunakan Izin Aplikasi Nusuk',
                ],
                'excerpt' => [
                    'id' => 'Waktu di Taman Surga sangat singkat—siapkan jadwal tasreh, simpan ponsel, dan jaga adab agar momen doa benar-benar berkesan.',
                ],
                'content' => [
                    'id' => <<<'HTML'
<p>Raudhah di Masjid Nabawi adalah salah satu tempat paling mustajab dan selalu ramai sepanjang hari. Karena durasi kunjungan dibatasi oleh petugas, persiapan mental dan kepatuhan pada jadwal menjadi penentu kekhusyukan.</p>
<ul>
  <li><strong>Gunakan izin resmi (<em>tasreh</em>):</strong> Jadwal kunjungan diatur melalui aplikasi Nusuk (untuk rombongan PPIU biasanya dikoordinasikan tim pendamping). Catatan penting: izin area khusus tertentu di Nusuk belum berlaku bagi balita.</li>
  <li><strong>Datang lebih awal &amp; simpan ponsel:</strong> Antrean membutuhkan ketenangan. Matikan suara ponsel dan hindari merekam video selama di dalam Raudhah agar tidak mengganggu sesama jamaah.</li>
  <li><strong>Fokus doa inti:</strong> Karena waktu singkat, hafalkan atau tulis sebelumnya 3–5 doa paling utama agar tidak habis hanya untuk berpikir saat giliran tiba.</li>
</ul>
HTML,
                ],
            ],
        ];

        foreach ($articles as $data) {
            $daysAgo = $data['days_ago'] ?? 1;
            unset($data['days_ago']);

            Article::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'author_name' => 'Tim Redaksi Rihlah',
                    'reading_minutes' => Article::estimateReadingMinutes($data['content']['id']),
                    'status' => 'published',
                    'published_at' => now()->subDays($daysAgo)->setTime(8, 0),
                ])
            );
        }
    }
}