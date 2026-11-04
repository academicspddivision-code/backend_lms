<!DOCTYPE html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Pelatihan Guru Koding & KA Jenjang PAUD – Anagata Academy (CodingMu)</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="{{ asset('koding_ka25/style.css') }}" />
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"
      rel="stylesheet"
    />
    <style>
      body {
        padding-top: 80px;
        font-family: Arial, sans-serif;
      }
      .navbar-brand img {
        height: 70px;
        transition: transform 0.3s ease-in-out;
      }
      .navbar-brand img:hover {
        transform: scale(1.05);
      }
      .nav-link:hover {
        color: #ff9900 !important;
      }
      .btn-orange {
        background: linear-gradient(135deg, #ff9900, #ff6600);
        border: none;
        transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
      }
      .btn-orange:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 10px rgba(255, 102, 0, 0.4);
      }
      .card-transition:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1) !important;
      }
      .section-heading span {
        color: #002b5b;
      }
      .text-orange {
        color: #ff9900 !important;
      }
      .footer-bg {
        background: linear-gradient(135deg, #0d1b2a, #1b263b);
      }
      .list-unstyled li a {
        color: rgba(255, 255, 255, 0.7);
        text-decoration: none;
        transition: color 0.3s;
      }
      .list-unstyled li a:hover {
        color: #fff;
      }
      /* Style khusus untuk tabel di bagian "Skema Pelatihan" */
      #skemaPelatihanTable {
        width: 100%;
        max-width: 900px;
        margin: 0 auto;
        border-collapse: separate;
        border-spacing: 0;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        border-radius: 10px;
        overflow: hidden; /* Ensures rounded corners are visible */
      }

      #skemaPelatihanTable th, 
      #skemaPelatihanTable td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #ddd;
      }
      
      #skemaPelatihanTable th {
        background-color: #002b5b; /* Dark blue from section heading */
        color: white;
        font-weight: bold;
        text-align: center;
      }
      
      #skemaPelatihanTable tr:last-child td {
        border-bottom: none;
      }
      
      #skemaPelatihanTable tbody tr:hover {
        background-color: #f5f5f5;
      }
      
      #skemaPelatihanTable .section-header {
        background-color: #ff9900; /* Orange color */
        color: white;
        font-weight: bold;
      }
      
      #skemaPelatihanTable .section-header td {
        padding: 12px 15px;
      }
      
      #skemaPelatihanTable .total-row {
        background-color: #fffaf3; /* Light background for total row */
        font-weight: bold;
      }
      
      #skemaPelatihanTable .total-row td {
        text-align: right;
      }
      
      #skemaPelatihanTable .total-row td:first-child {
        text-align: left;
      }
      
      #skemaPelatihanTable .total-row td:last-child {
        text-align: center;
      }
      
      /* Alignment for the 'No' column */
      #skemaPelatihanTable td:first-child {
        text-align: center;
      }
    </style>
  </head>
  <body>
    <nav class="navbar navbar-expand-lg bg-white border-bottom fixed-top">
      <div
        class="container-fluid d-flex justify-content-between align-items-center mx-lg-5"
      >
        <a class="navbar-brand d-flex align-items-center" href="#">
          <img
            src="{{ asset('koding_ka25/logo_all.png') }}"
            alt="Anagata Academy Logo"
          />
        </a>

        <div class="d-none d-lg-flex mx-auto">
          <ul class="navbar-nav gap-4">
            <li class="nav-item">
              <a class="nav-link fw-semibold text-dark" href="#">Beranda</a>
            </li>
            <li class="nav-item">
              <a
                class="nav-link fw-semibold text-dark"
                href="https://ruanganagata.id/faq"
                >FAQ</a
              >
            </li>
            <li class="nav-item">
              <a
                class="nav-link fw-semibold text-dark"
                href="https://ruanganagata.id"
                >LMS-RuangAnagata</a
              >
            </li>
            <li class="nav-item">
              <a class="nav-link fw-semibold text-dark" href="/kka-paud/cek-pendaftaran"
                >Cek Status Pendaftaran</a
              >
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <section
      class="position-relative overflow-hidden py-5"
      style="background: linear-gradient(to bottom right, #fffaf3, #fff0e1)"
    >
      <div class="container py-5 position-relative z-2">
        <div class="row align-items-center">
          <div class="col-lg-6 mb-5 mb-lg-0">
            <h1 class="fw-bold display-4 mb-3">
              Anagata Academy <strong class="text-orange">(CodingMu)</strong>
            </h1>
            <p class="fs-5 text-muted">
              Anagata Academy adalah Lembaga Kursus dan Pelatihan (LKP) berizin
              resmi yang memberikan pelatihan digital dan pengembangan bakat
              serta kemampuan sumber daya manusia Indonesia.
            </p>
            <a
              href="https://forms.gle/MSKYr4U81Janjt887"
              class="btn btn-lg mt-3 px-4 py-2 rounded-pill text-white shadow btn-orange"
            >
              Daftarkan Guru Anda Sekarang
            </a>
          </div>

          <div class="col-lg-6 position-relative">
            <div class="position-relative">
              <img
                src="/koding_ka25/section.jpg"
                alt="Pelatihan Guru"
                class="img-fluid rounded-4 shadow-lg"
                style="
                  max-height: 500px;
                  object-fit: cover;
                  position: relative;
                  z-index: 2;
                "
              />
              <div
                class="position-absolute top-50 start-50 translate-middle z-1"
                style="
                  width: 120%;
                  height: 120%;
                  background: radial-gradient(
                    circle,
                    #ffe7cc 20%,
                    transparent 70%
                  );
                  border-radius: 50%;
                "
              ></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="container py-5 mt-4">
      <div class="text-center mb-5">
        <h2 class="fw-bold section-heading">
          Program Berdasarkan <span>Jenjang Pendidikan</span>
        </h2>
        <p class="text-muted">
          Materi dirancang sesuai tingkat dan kebutuhan peserta didik dari
          jenjang PAUD
        </p>
      </div>

      <div class="row g-4 justify-content-center">
        <div class="col-md-8">
          <div
            class="p-4 h-100 rounded-4 border shadow-sm bg-white card-transition"
          >
            <h4 class="fw-bold text-orange mb-3">
              Pendidikan Anak Usia Dini (PAUD)
            </h4>
            <ul class="ps-3 text-muted">
              <li>Pengenalan perangkat teknologi & fungsi sehari-hari</li>
              <li>Literasi digital & etika dunia maya</li>
              <li>Berpikir komputasional dasar (pola, dekomposisi, algoritma)</li>
              <li>Konsep dasar AI & contoh nyata (mis: rekomendasi film)</li>
              <li>Memahami dampak AI dengan cara sederhana</li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <section class="py-5" style="background-color: #f7fafd">
      <div class="container">
        <h2 class="text-center fw-bold mb-5 section-heading">
          Skema <span>Pelatihan</span>
        </h2>
        <section class="py-5" style="background-color: #f7fafd">
            <div class="table-responsive mx-auto" style="max-width: 900px;">
              <table class="table" id="skemaPelatihanTable">
                <thead>
                  <tr>
                    <th rowspan="2">No</th>
                    <th rowspan="2">Materi</th>
                    <th rowspan="2">JP</th>
                  </tr>
                </thead>
                <tbody>
                  <tr class="section-header">
                    <td>A</td>
                    <td colspan="2">Materi Pokok</td>
                  </tr>
                  <tr>
                    <td>1</td>
                    <td>Materi Pembelajaran mendalam dan pengantar pembelajaran koding PAUD</td>
                    <td>1 JP</td>
                  </tr>
                  <tr>
                    <td>2</td>
                    <td>Konsep dan prinsip berpikir komputasional pada anak usia dini</td>
                    <td>2 JP</td>
                  </tr>
                  <tr>
                    <td>3</td>
                    <td>Pembelajaran koding plugged pada PAUD</td>
                    <td>2 JP</td>
                  </tr>
                  <tr>
                    <td>4</td>
                    <td>Praktek pembelajaran koding plugged pada PAUD</td>
                    <td>3 JP</td>
                  </tr>
                  <tr>
                    <td>5</td>
                    <td>Simulasi praktek pembelajaran koding pada PAUD</td>
                    <td>3 JP</td>
                  </tr>
                  <tr>
                    <td>6</td>
                    <td>Pengantar pemanfaatan KA dan etika penggunaan perangkat digital di satuan PAUD</td>
                    <td>2 JP</td>
                  </tr>
                  <tr class="section-header">
                    <td>B</td>
                    <td colspan="2">Rencana Tindak Lanjut (RTL)</td>
                  </tr>
                  <tr>
                    <td>1</td>
                    <td>Peserta melakukan pembelajaran KKA kepada Peserta Didik dan mendokumentasikan dalam bentuk video dengan durasi maksimal 15 menit</td>
                    <td>1 JP</td>
                  </tr>
                  <tr>
                    <td>2</td>
                    <td>Fasilitator/Pengajar menilai video pembelajaran dengan metode sampling</td>
                    <td>1 JP</td>
                  </tr>
                  <tr>
                    <td>3</td>
                    <td>Diskusi Terpumpun melalui Daring</td>
                    <td>1 JP</td>
                  </tr>
                  <tr class="section-header">
                    <td>C</td>
                    <td colspan="2">Penunjang</td>
                  </tr>
                  <tr>
                    <td>1</td>
                    <td>Pre-Test</td>
                    <td></td>
                  </tr>
                  <tr>
                    <td>2</td>
                    <td>Post-Test</td>
                    <td></td>
                  </tr>
                  <tr class="total-row">
                    <td colspan="2">Total</td>
                    <td>16 JP</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
        </div>
    </section>

    <section class="py-5" style="background-color: #f8fafc">
      <div class="container">
        <h2 class="text-center fw-bold mb-5 section-heading">
          Fasilitas <span>Program</span> Kami
        </h2>

        <div class="row g-4">
          <div class="col-md-4">
            <div
              class="p-4 bg-white rounded-4 border shadow-sm h-100 card-transition"
            >
              <div class="mb-3 text-primary fs-1">
                <i class="bi bi-book-half"></i>
              </div>
              <h5 class="fw-semibold">Materi Terstruktur & Siap Pakai</h5>
              <p class="mb-0 text-muted">
                Modul belajar lengkap dan tersusun sistematis sesuai kebutuhan
                kurikulum digital masa kini.
              </p>
            </div>
          </div>

          <div class="col-md-4">
            <div
              class="p-4 bg-white rounded-4 border shadow-sm h-100 card-transition"
            >
              <div class="mb-3 text-warning fs-1">
                <i class="bi bi-display"></i>
              </div>
              <h5 class="fw-semibold">Platform Akses Belajar Online</h5>
              <p class="mb-0 text-muted">
                Sistem pembelajaran daring fleksibel yang dapat diakses di
                berbagai perangkat kapan saja.
              </p>
            </div>
          </div>

          <div class="col-md-4">
            <div
              class="p-4 bg-white rounded-4 border shadow-sm h-100 card-transition"
            >
              <div class="mb-3 text-success fs-1">
                <i class="bi bi-award"></i>
              </div>
              <h5 class="fw-semibold">Sertifikasi Resmi Digital</h5>
              <p class="mb-0 text-muted">
                Peserta mendapatkan sertifikat digital sebagai bukti kompetensi
                di bidang teknologi dan edukasi.
              </p>
            </div>
          </div>

          <div class="col-md-4">
            <div
              class="p-4 bg-white rounded-4 border shadow-sm h-100 card-transition"
            >
              <div class="mb-3 text-danger fs-1">
                <i class="bi bi-person-video3"></i>
              </div>
              <h5 class="fw-semibold">Pendampingan Belajar Langsung</h5>
              <p class="mb-0 text-muted">
                Dapatkan bimbingan intensif dari fasilitator profesional
                sepanjang pelaksanaan program.
              </p>
            </div>
          </div>

          <div class="col-md-4">
            <div
              class="p-4 bg-white rounded-4 border shadow-sm h-100 card-transition"
            >
              <div class="mb-3 text-info fs-1">
                <i class="bi bi-chat-dots"></i>
              </div>
              <h5 class="fw-semibold">Forum & Komunitas Diskusi</h5>
              <p class="mb-0 text-muted">
                Wadah kolaborasi peserta untuk berbagi pengalaman, bertanya, dan
                saling mendukung secara aktif.
              </p>
            </div>
          </div>

          <div class="col-md-4">
            <div
              class="p-4 bg-white rounded-4 border shadow-sm h-100 card-transition"
            >
              <div class="mb-3 text-secondary fs-1">
                <i class="bi bi-lightbulb"></i>
              </div>
              <h5 class="fw-semibold">Studi Kasus & Proyek Nyata</h5>
              <p class="mb-0 text-muted">
                Peserta akan menyelesaikan tugas berbasis proyek yang
                merefleksikan permasalahan dunia nyata.
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section
      class="py-5 text-white"
      style="background: linear-gradient(to bottom right, #0d1b2a, #1b263b)"
    >
      <div class="container">
        <div class="row align-items-center g-5">
          <div class="col-lg-6">
            <h2 class="fw-bold display-5 mb-4 section-heading">
              Kenapa <span class="text-orange">Anagata Academy?</span>
            </h2>
            <p class="fs-5 mb-3">
              Anagata Academy adalah <strong>Lembaga Kursus dan Pelatihan (LKP)</strong
              > resmi yang menyediakan program peningkatan skill digital bagi
              SDM Indonesia.
            </p>
            <div class="mt-4">
              <h1 class="display-4 fw-bold">1,200+</h1>
              <p class="fs-5">Kreator CodingMu di seluruh Indonesia</p>
            </div>
          </div>
          <div class="col-lg-6">
            <div class="ratio ratio-16x9 rounded-4 overflow-hidden shadow-lg">
              <iframe
                src="https://www.youtube.com/embed/EN2CaOJf1To?si=I3JIFY9ukNxpc48T&amp;controls=0"
                title="Yuk Ngulik Coding, Mulai dari Sejarahnya!"
                allowfullscreen
              ></iframe>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="bg-light py-5">
      <div class="container text-center">
        <h2 class="text-center fw-bold mb-5 section-heading">
          Kegiatan <span>Kami</span>
        </h2>
        <div class="row g-3">
          <div class="col-md-6">
            <img
              src="/koding_ka25/mengapa1.png"
              class="img-fluid rounded-4 w-100 h-100 object-fit-cover shadow-sm"
              alt="Pelatihan 1"
            />
          </div>
          <div class="col-md-6">
            <img
              src="/koding_ka25/mengapa2.JPG"
              class="img-fluid rounded-4 w-100 h-100 object-fit-cover shadow-sm"
              alt="Pelatihan 2"
            />
          </div>

          <div class="col-md-4">
            <img
              src="/koding_ka25/mengapa56.JPG"
              class="img-fluid rounded-4 w-100 h-100 object-fit-cover shadow-sm"
              alt="Pelatihan 3"
            />
          </div>
          <div class="col-md-4">
            <img
              src="/koding_ka25/mengapa4.jpg"
              class="img-fluid rounded-4 w-100 h-100 object-fit-cover shadow-sm"
              alt="Pelatihan 4"
            />
          </div>
          <div class="col-md-4">
            <img
              src="/koding_ka25/mengapa5.jpg"
              class="img-fluid rounded-4 w-100 h-100 object-fit-cover shadow-sm"
              alt="Pelatihan 5"
            />
          </div>
        </div>
      </div>
    </section>

    <section class="py-5 bg-white">
      <div class="container">
        <div class="row mb-4 text-center">
          <h2 class="fw-bold fs-1 text-orange">Fasilitator Kami</h2>
          <p class="fs-5 text-muted mt-3">
            Pelatihan ini didampingi oleh fasilitator profesional dari Anagata
            Academy (CodingMU), yang terdiri dari
            <strong>tim ahli di bidang teknologi, pendidikan, dan pengembangan
            kurikulum digital</strong>. Para fasilitator merupakan praktisi dan
            edukator yang telah berpengalaman luas dalam mengajar coding kepada
            berbagai jenjang pendidikan, mulai dari anak-anak hingga pendidik
            profesional. Dengan latar belakang sebagai pengembang, instruktur,
            dan perancang program pembelajaran interaktif, tim ini menggabungkan
            pendekatan pedagogis modern dengan penguasaan teknis untuk
            memastikan proses pelatihan berjalan efektif, aplikatif, dan
            menyenangkan.
          </p>
        </div>
      </div>
    </section>

    <section class="py-5 bg-light">
      <div class="container">
        <div class="row mb-4 text-center">
          <h2 class="fw-bold fs-1 text-orange">Lokasi Kegiatan</h2>
          <p class="fs-5 text-muted mt-3">
            Pelatihan didampingi oleh fasilitator profesional dari
            <strong>Anagata Academy (CodingMu)</strong> yang berpengalaman dalam
            dunia pendidikan dan teknologi.
          </p>
          <div class="table-container mt-4 mx-auto" style="max-width: 900px">
            <table class="table" id="provinsiTable">
              <thead class="table-primary">
                <tr>
                  <th colspan="6" class="text-center">Provinsi</th> </tr>
              </thead>
              <tbody>
                </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <footer class="footer-bg text-white py-5">
      <div class="container">
        <div class="row">
          <div class="col-md-4">
            <h5 class="fw-bold text-orange">Anagata Academy</h5>
            <p class="text-white-50">
              Lembaga Kursus dan Pelatihan (LKP) berizin resmi yang memberikan
              pelatihan digital.
            </p>
          </div>
          <div class="col-md-4">
            <h5 class="fw-bold">Tautan Cepat</h5>
            <ul class="list-unstyled">
              <li><a href="#">Beranda</a></li>
              <li><a href="https://ruanganagata.id/faq">FAQ</a></li>
              <li><a href="https://ruanganagata.id">LMS-RuangAnagata</a></li>
            </ul>
          </div>
          <div class="col-md-4">
            <h5 class="fw-bold">Hubungi Kami</h5>
            <p class="text-white-50 mb-1">
              Email: info@anagataacademy.com
            </p>
            <p class="text-white-50 mb-1">
              Telepon: +62 85111217896
            </p>
          </div>
        </div>
        <hr class="my-4" style="border-color: rgba(255, 255, 255, 0.2)" />
        <div class="text-center text-white-50">
          <p class="mb-0">
            © 2024 Anagata Academy. All rights reserved.
          </p>
        </div>
      </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
   <script>
    const provinsiData = [
      "Aceh", "Sumatera Utara", "Sumatera Barat", "Riau", "Kepulauan Riau", "Jambi",
      "Sumatera Selatan", "Bangka Belitung", "Bengkulu", "Lampung", "D.K.I Jakarta",
      "Jawa Barat", "Banten", "Jawa Tengah", "D.I Yogyakarta", "Jawa Timur", "Bali",
      "Nusa Tenggara Barat", "Nusa Tenggara Timur", "Kalimantan Barat", "Kalimantan Tengah",
      "Kalimantan Selatan", "Kalimantan Timur", "Kalimantan Utara", "Sulawesi Utara",
      "Gorontalo", "Sulawesi Tengah", "Sulawesi Barat", "Sulawesi Selatan",
      "Sulawesi Tenggara", "Maluku", "Maluku Utara", "Papua", "Papua Barat"
    ];

    const tbody = document.querySelector("#provinsiTable tbody");
    const maxColumns = 4; // Atur jumlah kolom di sini

    // Bersihkan tabel sebelum menambahkan data baru
    tbody.innerHTML = '';

    let currentRow;
    provinsiData.forEach((provinsi, index) => {
      // Buat baris baru setiap kali mencapai jumlah kolom yang diinginkan
      if (index % maxColumns === 0) {
        currentRow = document.createElement("tr");
        tbody.appendChild(currentRow);
      }

      // Buat sel dan tambahkan ke baris saat ini
      const cell = document.createElement("td");
      cell.className = "text-center"; // Tambahkan kelas untuk perataan teks
      cell.textContent = provinsi;
      currentRow.appendChild(cell);
    });
  </script>
  </body>
</html>