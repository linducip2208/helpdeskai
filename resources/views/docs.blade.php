<x-app-layout>
    <x-slot name="header">
        <div class="docs-page-heading">
            <div>
                <p class="docs-kicker">PANDUAN HELPDESK AI</p>
                <h1 class="page-title mb-0">Tutorial &amp; dokumentasi</h1>
            </div>
            <a href="{{ route('login') }}" class="btn btn-primary">Masuk ke aplikasi</a>
        </div>
    </x-slot>

    <main class="docs-page" aria-labelledby="docs-title">
        <section class="docs-hero">
            <div class="docs-hero-main">
                <p class="docs-eyebrow">PANDUAN PENGGUNA</p>
                <h2 id="docs-title">Dari tiket masuk sampai masalah selesai.</h2>
                <p class="docs-hero-copy">
                    Ikuti alur utama HelpDesk AI: masuk sesuai peran, kirim permintaan bantuan, tangani tiket dari inbox tim,
                    lalu aktifkan AI jika workspace Anda membutuhkannya.
                </p>
                <div class="docs-hero-actions">
                    <a href="#masuk" class="btn btn-primary">Mulai tutorial</a>
                    <a href="{{ route('knowledge-base.index') }}" class="btn docs-button-secondary">Buka Knowledge Base</a>
                </div>
                <div class="docs-hero-foot">
                    <span class="docs-status-mark" aria-hidden="true"></span>
                    <span>5 langkah praktis <span aria-hidden="true">·</span> sekitar 10 menit</span>
                </div>
            </div>

            <div class="docs-hero-route" aria-label="Ringkasan alur tutorial">
                <div class="docs-route-step">
                    <span>01</span>
                    <div><strong>Masuk</strong><small>Pilih akun dan peran</small></div>
                </div>
                <div class="docs-route-step">
                    <span>02</span>
                    <div><strong>Kirim tiket</strong><small>Jelaskan kebutuhan</small></div>
                </div>
                <div class="docs-route-step">
                    <span>03</span>
                    <div><strong>Tangani</strong><small>Balas dan perbarui status</small></div>
                </div>
                <div class="docs-route-step">
                    <span>04</span>
                    <div><strong>Otomatiskan</strong><small>Konfigurasi AI opsional</small></div>
                </div>
            </div>
        </section>

        <aside class="docs-notice" role="note">
            <span class="docs-notice-mark" aria-hidden="true">i</span>
            <p>
                <strong>Tentang akun demo.</strong>
                Pemilih akun demo hanya muncul di instalasi lokal dengan <code>APP_ENV=local</code> dan <code>APP_DEBUG=true</code>. Di domain produksi,
                masuk menggunakan akun yang diberikan administrator. Screenshot di halaman ini memakai data contoh;
                isi dan angka di workspace Anda bisa berbeda.
            </p>
        </aside>

        <div class="docs-layout">
            <aside class="docs-sidebar">
                <nav class="docs-toc" aria-label="Daftar isi tutorial">
                    <p class="docs-toc-title">DI HALAMAN INI</p>
                    <a href="#masuk"><span>01</span> Masuk &amp; pilih peran</a>
                    <a href="#buat-tiket"><span>02</span> Buat tiket</a>
                    <a href="#tangani-tiket"><span>03</span> Tangani tiket</a>
                    <a href="#atur-ai"><span>04</span> Atur fitur AI</a>
                    <a href="#bantuan"><span>05</span> Tips &amp; bantuan</a>
                </nav>
                <div class="docs-sidebar-help">
                    <span class="docs-sidebar-label">Butuh bantuan?</span>
                    <p>Telusuri artikel bantuan atau hubungi tim support.</p>
                    <a href="{{ route('contact') }}">Hubungi kami <span aria-hidden="true">→</span></a>
                </div>
            </aside>

            <div class="docs-content">
                <section id="masuk" class="docs-section" aria-labelledby="masuk-title">
                    <div class="docs-section-heading">
                        <span class="docs-step-index">01</span>
                        <div>
                            <p class="docs-section-kicker">AKSES WORKSPACE</p>
                            <h2 id="masuk-title">Masuk dengan peran yang tepat</h2>
                            <p>Peran menentukan menu dan tindakan yang tersedia. Customer mengirim serta melacak tiket; staff mengelola antrian dan balasan.</p>
                        </div>
                    </div>

                    <figure class="docs-shot">
                        <img src="{{ asset('images/docs/01-login.png') }}" alt="Halaman login HelpDesk AI dengan pilihan akun demo lokal untuk administrator, agent, dan customer." width="1600" height="1000" loading="eager" decoding="async">
                        <figcaption><span>GAMBAR 1</span> Halaman login. Pilihan demo hanya tersedia pada instalasi lokal yang memenuhi syarat.</figcaption>
                    </figure>

                    <ol class="docs-steps">
                        <li>Buka <code>/login</code> pada domain HelpDesk AI Anda.</li>
                        <li>Masukkan email dan kata sandi akun kerja, lalu pilih <strong>Log in</strong>.</li>
                        <li>Untuk mencoba instalasi lokal, klik kartu peran demo yang tersedia. Kartu hanya mengisi form; klik <strong>Log in</strong> untuk melanjutkan.</li>
                        <li>Gunakan akun <strong>Customer</strong> untuk mencoba portal pelanggan. Gunakan akun <strong>Agent</strong> atau <strong>Admin</strong> untuk alur kerja staff.</li>
                    </ol>
                    <p class="docs-inline-note">Jangan gunakan akun atau kata sandi demo pada instalasi produksi. Minta akses dari administrator workspace Anda.</p>
                </section>

                <section id="buat-tiket" class="docs-section" aria-labelledby="buat-tiket-title">
                    <div class="docs-section-heading">
                        <span class="docs-step-index">02</span>
                        <div>
                            <p class="docs-section-kicker">ALUR CUSTOMER</p>
                            <h2 id="buat-tiket-title">Buat tiket yang mudah ditindaklanjuti</h2>
                            <p>Berikan konteks yang cukup sejak awal agar tim support dapat memahami masalah dan menentukan langkah berikutnya.</p>
                        </div>
                    </div>

                    <figure class="docs-shot">
                        <img src="{{ asset('images/docs/06-customer-dashboard.png') }}" alt="Dashboard customer menampilkan ringkasan tiket dan daftar tiket terbaru." width="1600" height="1000" loading="lazy" decoding="async">
                        <figcaption><span>GAMBAR 2</span> Dashboard customer berisi ringkasan dan tiket terbaru.</figcaption>
                    </figure>

                    <ol class="docs-steps">
                        <li>Setelah masuk sebagai customer, buka <strong>Dashboard</strong> lalu pilih <strong>New Ticket</strong>. Anda juga dapat membuka menu tiket dan memilih tombol yang sama.</li>
                        <li>Isi <strong>Subject</strong> dengan ringkasan singkat, misalnya “Tidak dapat mengatur ulang kata sandi”.</li>
                        <li>Di <strong>Description</strong>, jelaskan apa yang terjadi, langkah sebelum masalah muncul, hasil yang diharapkan, dan pesan error jika ada.</li>
                        <li>Pilih <strong>Department</strong> yang paling sesuai. Tentukan <strong>Priority</strong> berdasarkan dampak nyata; gunakan Urgent hanya jika layanan atau pekerjaan penting benar-benar terhenti.</li>
                        <li>Isi custom field bila ditampilkan. Jangan sertakan kata sandi, token, atau data rahasia. Jika perlu mengirim berkas pendukung, gunakan lampiran saat membalas dari halaman detail tiket setelah tiket dibuat.</li>
                        <li>Pilih <strong>Submit Ticket</strong>. Simpan nomor tiket dan gunakan halaman <a href="{{ route('user.tickets.index') }}">My Tickets</a> untuk melihat status serta balasan.</li>
                    </ol>

                    <figure class="docs-shot">
                        <img src="{{ asset('images/docs/07-create-ticket.png') }}" alt="Form pembuatan tiket dengan kolom subject, description, department, priority, dan tombol Submit Ticket." width="1600" height="1000" loading="lazy" decoding="async">
                        <figcaption><span>GAMBAR 3</span> Form tiket baru. Field yang tersedia dapat berbeda sesuai konfigurasi workspace.</figcaption>
                    </figure>

                    <div class="docs-callout">
                        <strong>Menindaklanjuti tiket</strong>
                        <p>Buka tiket dari <strong>My Tickets</strong> untuk membaca balasan dan membalas tim. Lampiran dapat ditambahkan dari form balasan (maksimal 5 file, 10 MB per file). Tiket berstatus Closed tidak menerima balasan baru; tiket yang selesai juga dapat diberi rating jika opsi tersebut tersedia.</p>
                    </div>

                    <div class="docs-callout">
                        <strong>Contoh deskripsi yang membantu</strong>
                        <p>“Saat memilih Reset Password, email belum diterima setelah 10 menit. Saya sudah memeriksa folder spam dan menggunakan alamat email akun yang benar. Saya menggunakan browser Chrome di Windows.”</p>
                    </div>
                </section>

                <section id="tangani-tiket" class="docs-section" aria-labelledby="tangani-tiket-title">
                    <div class="docs-section-heading">
                        <span class="docs-step-index">03</span>
                        <div>
                            <p class="docs-section-kicker">ALUR STAFF</p>
                            <h2 id="tangani-tiket-title">Triage, balas, dan selesaikan tiket</h2>
                            <p>Gunakan dashboard untuk memantau beban kerja, lalu buka Support Inbox untuk memproses tiket berdasarkan urgensi dan SLA.</p>
                        </div>
                    </div>

                    <ol class="docs-steps">
                        <li>Masuk dengan akun staff, lalu buka <strong>Support Inbox</strong> dari navigasi admin.</li>
                        <li>Pilih antrian yang sesuai: <strong>Open</strong> untuk tiket aktif, <strong>Unassigned</strong> untuk tiket tanpa agent, <strong>Urgent</strong> untuk prioritas tertinggi, atau <strong>SLA risk</strong> untuk tiket yang perlu perhatian waktu.</li>
                        <li>Gunakan pencarian dan filter status, prioritas, atau department untuk mempersempit daftar. Pilih pengurutan <strong>Priority</strong> atau <strong>SLA</strong> bila perlu mendahulukan tiket berisiko.</li>
                        <li>Pilih subjek tiket untuk melihat preview, kemudian pilih <strong>Open full ticket</strong> untuk membuka percakapan dan kontrol lengkap.</li>
                    </ol>

                    <figure class="docs-shot">
                        <img src="{{ asset('images/docs/03-support-inbox.png') }}" alt="Support Inbox staff dengan daftar antrian, filter, tiket, dan panel preview." width="1600" height="1000" loading="lazy" decoding="async">
                        <figcaption><span>GAMBAR 4</span> Support Inbox dengan antrian, pencarian, filter, daftar tiket, dan preview.</figcaption>
                    </figure>

                    <ol class="docs-steps docs-steps-continuation" start="5">
                        <li>Di halaman tiket, periksa pesan dan riwayat. Atur <strong>Assignment</strong>, <strong>Priority</strong>, dan <strong>Status</strong> dari panel detail sesuai kewenangan Anda.</li>
                        <li>Tulis jawaban yang akan dibaca customer, lalu pilih <strong>Send Reply</strong>. Jika catatan hanya untuk tim, centang <strong>Internal note (hidden from customer)</strong> sebelum mengirim.</li>
                        <li>Perbarui status saat pekerjaan berubah. Gunakan <strong>Waiting</strong> saat menunggu informasi customer dan <strong>Resolved</strong> setelah solusi dikonfirmasi atau pekerjaan selesai.</li>
                    </ol>

                    <figure class="docs-shot">
                        <img src="{{ asset('images/docs/04-ticket-detail.png') }}" alt="Detail tiket staff menampilkan percakapan, kolom balasan, status, prioritas, dan assignment." width="1600" height="1000" loading="lazy" decoding="async">
                        <figcaption><span>GAMBAR 5</span> Detail tiket. Catatan internal ditandai khusus dan tidak ditampilkan kepada customer.</figcaption>
                    </figure>

                    <div class="docs-callout docs-callout-warning">
                        <strong>Periksa sebelum mengirim</strong>
                        <p>Pastikan balasan ditujukan untuk customer. Catatan internal hanya untuk koordinasi tim dan tidak boleh berisi informasi yang perlu dilihat pelanggan.</p>
                    </div>
                </section>

                <section id="atur-ai" class="docs-section" aria-labelledby="atur-ai-title">
                    <div class="docs-section-heading">
                        <span class="docs-step-index">04</span>
                        <div>
                            <p class="docs-section-kicker">OPSIONAL · KONFIGURASI ADMIN</p>
                            <h2 id="atur-ai-title">Hubungkan provider AI Anda</h2>
                            <p>Fitur AI bersifat opsional dan menggunakan provider serta API key milik organisasi Anda sendiri (BYOK).</p>
                        </div>
                    </div>

                    <figure class="docs-shot">
                        <img src="{{ asset('images/docs/05-ai-provider-setup.png') }}" alt="Daftar preset konfigurasi provider AI untuk mengisi parameter koneksi awal." width="1600" height="1000" loading="lazy" decoding="async">
                        <figcaption><span>GAMBAR 6</span> Preset provider AI membantu mengisi parameter koneksi awal, bukan menyediakan API key.</figcaption>
                    </figure>

                    <ol class="docs-steps">
                        <li>Dengan akun yang memiliki izin konfigurasi AI, buka <code>/admin/ai-providers/create</code>.</li>
                        <li>Pilih preset jika tersedia, lalu periksa kembali <strong>Provider Name</strong>, <strong>API Format</strong>, <strong>Base URL</strong>, dan <strong>Default Models</strong>. Semua nilai masih dapat disesuaikan.</li>
                        <li>Masukkan API key yang dibuat melalui akun resmi provider Anda. Jangan menaruh key di artikel, tiket, screenshot, atau repository. Aplikasi mengenkripsi key saat disimpan.</li>
                        <li>Simpan provider. Lalu buka <code>/admin/ai-features</code>, edit fitur yang ingin digunakan, pilih provider dan model, aktifkan <strong>Enabled</strong>, kemudian simpan konfigurasi.</li>
                        <li>Coba fitur pada tiket. Tinjau hasil AI sebelum mengirim balasan; saran AI adalah draft dan tetap perlu diperiksa staff.</li>
                    </ol>

                    <figure class="docs-shot">
                        <img src="{{ asset('images/docs/08-ai-provider-form.png') }}" alt="Bagian form konfigurasi provider AI dengan Base URL, API Key kosong, dan daftar model." width="1600" height="1000" loading="lazy" decoding="async">
                        <figcaption><span>GAMBAR 7</span> Field koneksi provider. API key pada contoh sengaja dibiarkan kosong.</figcaption>
                    </figure>

                    <p class="docs-inline-note">Tidak perlu mengatur AI untuk membuat tiket, membalas customer secara manual, atau memakai Knowledge Base.</p>
                </section>

                <section id="bantuan" class="docs-section docs-section-last" aria-labelledby="bantuan-title">
                    <div class="docs-section-heading">
                        <span class="docs-step-index">05</span>
                        <div>
                            <p class="docs-section-kicker">TIPS &amp; PEMECAHAN MASALAH</p>
                            <h2 id="bantuan-title">Jika ada yang tidak sesuai</h2>
                            <p>Beberapa hal yang paling sering ditanyakan saat mulai menggunakan workspace.</p>
                        </div>
                    </div>

                    <div class="docs-faq-list">
                        <details>
                            <summary>Saya tidak melihat pilihan akun demo di halaman login.</summary>
                            <p>Pemilih demo hanya tersedia saat <code>APP_ENV=local</code> dan <code>APP_DEBUG=true</code>, serta hanya menampilkan akun seed yang aktif dan cocok dengan perannya. Di domain produksi, gunakan akun yang diberikan administrator.</p>
                        </details>
                        <details>
                            <summary>Menu atau tombol yang disebut di tutorial tidak tersedia.</summary>
                            <p>Akses bergantung pada role dan permission akun. Hubungi administrator untuk meminta role atau izin yang sesuai; jangan mencoba menggunakan akun staff milik orang lain.</p>
                        </details>
                        <details>
                            <summary>Saran AI tidak muncul atau gagal dibuat.</summary>
                            <p>Pastikan provider aktif, API key dan model benar, serta fitur terkait sudah diaktifkan di AI Features. Jika integrasi belum disiapkan, proses tiket tetap dapat dilakukan secara manual.</p>
                        </details>
                        <details>
                            <summary>Di mana saya bisa mencari informasi lanjutan?</summary>
                            <p>Buka <a href="{{ route('knowledge-base.index') }}">Knowledge Base</a> untuk artikel bantuan, atau <a href="{{ route('contact') }}">hubungi tim support</a> jika pertanyaan Anda belum terjawab.</p>
                        </details>
                    </div>

                    <div class="docs-next-step">
                        <div>
                            <p class="docs-section-kicker">LANGKAH BERIKUTNYA</p>
                            <h3>Siap mulai bekerja?</h3>
                            <p>Masuk ke workspace untuk membuat tiket atau melanjutkan pekerjaan tim.</p>
                        </div>
                        <a href="{{ route('login') }}" class="btn btn-primary">Masuk ke HelpDesk AI <span aria-hidden="true">→</span></a>
                    </div>
                </section>
            </div>
        </div>
    </main>
</x-app-layout>
