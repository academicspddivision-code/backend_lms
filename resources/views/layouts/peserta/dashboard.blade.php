@extends('layouts.peserta.template')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card" style="background: url('{{ asset('assets/img/illustrations/Header.png') }}') center/cover no-repeat;">
                <div class="d-flex align-items-end row">
                    <div class="col-sm-7">
                        <div class="card-body">
                            <h3 class="card-title text-primary"><b>Halo, Selamat Datang! &#128516; &#10024;</b></h3>
                            <p class="mb-4">
                                Anda telah menjadi, <span class="fw-bold">Peserta.</span>
                                <br>sekarang anda bisa
                                <br>mengakses modul yang ada
                                <br>dalam website
                            </p>
                        </div>
                    </div>
                    <div class="col-sm-5 text-center text-sm-left">
                        <div class="card-body pb-0 px-0 px-md-4">
                            <img src="{{ asset('assets/img/illustrations/man-with-laptop-light.png') }}" height="140"
                                alt="View Badge User"
                                data-app-dark-img="{{ asset('assets/img/illustrations/man-with-laptop-dark.png') }}"
                                data-app-light-img="{{ asset('assets/img/illustrations/man-with-laptop-light.png') }}" />
                        </div>                        
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="card text-center shadow-lg p-2"
                style="border-radius: 10px; background: linear-gradient(135deg, #667eea, #24a0e7); color: #ffffff;">
                <div class="card-body">
                    <h5 class="card-title" style="color: #ffffff;">Waktu Saat Ini</h5>
                    <h2 id="clock" class="fw-bold" style="font-size: 48px; letter-spacing: 2px; color: #ffffff;">
                    </h2>
                    <p id="date" style="font-size: 16px; color: #ffffff;"></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Action: Pengingat Tugas -->
    @if($courses->isNotEmpty())
    <div class="row mt-4">
        <div class="col-lg-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-header bg-white d-flex align-items-center justify-content-between" style="border-radius: 12px 12px 0 0;">
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0 me-3">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="bx bx-task fs-3"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Quick Action: Tugas</h5>
                            <small class="text-muted">Tugas yang harus Anda kumpulkan. Klik "Kumpulkan Tugas" untuk mengirim.</small>
                        </div>
                    </div>
                    <a href="{{ route('peserta.kursus.materi-tugas', 'assignments') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bx bx-right-arrow-alt me-1"></i>Lihat Semua
                    </a>
                </div>
                <div class="card-body">
                    @foreach ($courses as $course)
                    <div class="mb-4 {{ !$loop->last ? 'pb-4 border-bottom' : '' }}">
                        <h6 class="fw-semibold text-primary mb-3">
                            <i class="bi bi-book-fill me-2"></i>{{ $course->nama_kelas }}
                        </h6>
                        @include('peserta.kursus.partials.content-assignments')
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Scratch Credentials Card -->
    @if($scratchCredentials)
    <div class="row mt-4">
        <div class="col-lg-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px;">
                <div class="card-body">
                    <!-- Header Section -->
                    <div class="d-flex align-items-center mb-4">
                        <div class="avatar flex-shrink-0 me-3">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="bx bx-user-pin fs-3"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Informasi Akun Scratch Murid</h5>
                            <small class="text-muted">Gunakan akun berikut untuk masuk ke aplikasi Scratch dan mulai belajar.</small>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Left Column: Petunjuk -->
                        <div class="col-md-6 border-end">
                            <h6 class="fw-bold text-primary mb-4">Petunjuk Login Scratch</h6>
                            
                            <!-- Step 1 -->
                            <div class="d-flex mb-2">
                                <div class="flex-shrink-0 me-2">
                                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 25px; height: 25px;">1</span>
                                </div>
                                <div>
                                    <p class="mb-1">Buka aplikasi <a href="https://scratch.mit.edu/" target="_blank" class="fw-bold text-primary text-decoration-none">Scratch</a>.</p>
                                    <div class="mb-2">
                                        <!-- Scratch Logo Image -->
                                        <div class="position-relative d-inline-block">
                                            <a href="https://scratch.mit.edu/" target="_blank">
                                                <img src="{{ asset('assets/img/scratch/scratch-logo-scaled.webp') }}" alt="Scratch Logo" class="img-fluid" style="max-height: 80px; cursor: pointer;">
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2 -->
                            <div class="d-flex mb-2">
                                <div class="flex-shrink-0 me-2">
                                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 25px; height: 25px;">2</span>
                                </div>
                                <div>
                                    <p class="mb-0">Klik tombol <span class="fw-bold text-primary">Sign In / Masuk</span>.</p>
                                </div>
                            </div>

                            <!-- Step 3 -->
                            <div class="d-flex mb-2">
                                <div class="flex-shrink-0 me-2">
                                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 25px; height: 25px;">3</span>
                                </div>
                                <div>
                                    <p class="mb-0">Masukkan username dan password sesuai akun di samping.</p>
                                </div>
                            </div>

                            <!-- Step 4 -->
                            <div class="d-flex mb-0">
                                <div class="flex-shrink-0 me-2">
                                    <span class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 25px; height: 25px;">4</span>
                                </div>
                                <div>
                                    <p class="mb-0">Klik <span class="fw-bold text-primary">Login</span>, lalu mulai belajar dan membuat project.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column: Detail Akun -->
                        <div class="col-md-6 ps-md-4 mt-4 mt-md-0">
                            <h6 class="fw-bold text-primary mb-4">Detail Akun</h6>
                            <div class="p-3" style="background-color: #fcfdff; border: 1px solid #eef2ff; border-radius: 12px;">
                                <!-- Username Row -->
                                <div class="d-flex align-items-center mb-4">
                                    <div class="flex-grow-1">
                                        <span class="fw-bold text-dark">Username</span>
                                    </div>
                                    <div class="text-end">
                                        <span class="fw-bold text-primary fs-5" style="word-break: break-all;">{{ $scratchCredentials->scratch_username ?? '-' }}</span>
                                    </div>
                                </div>
                                <!-- Password Row -->
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <span class="fw-bold text-dark">Password</span>
                                    </div>
                                    <div class="text-end d-flex align-items-center justify-content-end">
                                        <span id="passwordDisplay" class="fw-bold text-primary fs-5 me-2" style="display: none; word-break: break-all;">{{ $scratchCredentials->scratch_password ?? '-' }}</span>
                                        <span id="passwordMasked" class="fw-bold text-primary fs-5 me-2">••••••••</span>
                                        <button type="button" class="btn btn-icon btn-sm p-0" onclick="togglePassword()" style="border:none; background:transparent;">
                                            <i id="toggleIcon" class="bx bx-show text-primary fs-4"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <script>
        function togglePassword() {
            const passwordDisplay = document.getElementById('passwordDisplay');
            const passwordMasked = document.getElementById('passwordMasked');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordDisplay.style.display === 'none') {
                passwordDisplay.style.display = 'inline';
                passwordMasked.style.display = 'none';
                toggleIcon.classList.replace('bx-show', 'bx-hide');
            } else {
                passwordDisplay.style.display = 'none';
                passwordMasked.style.display = 'inline';
                toggleIcon.classList.replace('bx-hide', 'bx-show');
            }
        }

        function updateClock() {
            var now = new Date();
            var hours = now.getHours().toString().padStart(2, '0');
            var minutes = now.getMinutes().toString().padStart(2, '0');
            var seconds = now.getSeconds().toString().padStart(2, '0');
            var timeString = hours + ':' + minutes + ':' + seconds;

            var days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October',
                'November', 'December'
            ];
            var day = days[now.getDay()];
            var month = months[now.getMonth()];
            var date = now.getDate().toString().padStart(2, '0');
            var fullDate = day + ', ' + date + ' ' + month + ' ' + now.getFullYear();

            document.getElementById('clock').textContent = timeString;
            document.getElementById('date').textContent = fullDate;
        }

        // Update clock every second
        setInterval(updateClock, 1000);
        updateClock(); // Run once immediately to display the time right away
    </script>
@endsection
