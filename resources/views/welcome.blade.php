@extends('layouts.template')
@section('content')
    <style>
        /* ===== Gaya Umum ===== */
        .hero-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #f8f9ff 0%, #e9efff 100%);
            padding: 2rem 0;
            position: relative;
            overflow: hidden;
        }

        /* Dekorasi latar belakang (opsional) */
        .hero-section::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(69, 107, 220, 0.08) 0%, transparent 70%);
            border-radius: 50%;
            z-index: 0;
        }

        .hero-content {
            position: relative;
            z-index: 1;
        }

        /* ===== Tipografi ===== */
        .hero-badge {
            font-family: 'Volkhov', 'DM Serif Display', serif;
            font-size: 1.1rem;
            font-weight: 600;
            color: #456bdc;
            background: rgba(69, 107, 220, 0.12);
            display: inline-block;
            padding: 0.4rem 1.4rem;
            border-radius: 50px;
            letter-spacing: 1px;
            margin-bottom: 0.8rem;
            backdrop-filter: blur(4px);
        }

        .hero-title {
            font-family: 'Volkhov', 'DM Serif Display', serif;
            font-size: 4.5rem;  /* 72px */
            font-weight: 700;
            color: #1a2b5e;
            line-height: 1.1;
            margin-bottom: 1.2rem;
        }
        .hero-title span {
            color: #456bdc;
        }

        .hero-desc {
            font-family: 'DM Serif Display', serif;
            font-size: 1.2rem;
            color: #3d4a6b;
            line-height: 1.8;
            max-width: 90%;
        }

        .hero-desc strong {
            color: #1a2b5e;
        }

        /* ===== Tombol CTA ===== */
        .btn-hero {
            background: #456bdc;
            color: #fff;
            border: none;
            padding: 0.8rem 2.2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(69, 107, 220, 0.35);
            margin-top: 0.5rem;
        }
        .btn-hero:hover {
            background: #2f4fb0;
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(69, 107, 220, 0.45);
            color: #fff;
        }

        /* ===== Gambar ===== */
        .hero-img-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .hero-img {
            max-width: 100%;
            height: auto;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.06);
            transition: transform 0.4s ease;
        }
        .hero-img:hover {
            transform: scale(1.02);
        }

        /* ===== Animasi Fade-in ===== */
        .fade-in {
            animation: fadeUp 1s ease forwards;
            opacity: 0;
        }
        .fade-in-delay-1 { animation-delay: 0.2s; }
        .fade-in-delay-2 { animation-delay: 0.4s; }
        .fade-in-delay-3 { animation-delay: 0.6s; }

        @keyframes fadeUp {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* ===== Responsif ===== */
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.8rem;
            }
            .hero-desc {
                font-size: 1rem;
                max-width: 100%;
            }
            .hero-section {
                min-height: auto;
                padding: 3rem 0;
            }
            .hero-img {
                max-width: 80%;
                margin-top: 1.5rem;
            }
        }
    </style>

    <main class="main" id="top">
        <section class="hero-section">
            <div class="container">
                <div class="row align-items-center g-5">
                    <!-- Kolom Kiri: Gambar (di mobile menjadi di atas) -->
                    <div class="col-md-5 col-lg-6 order-1 order-md-2 text-center text-md-end">
                        <div class="hero-img-wrapper fade-in fade-in-delay-1">
                            <img class="hero-img" src="{{ asset('asset/img/hero/hero-img.png') }}" alt="Hero Illustration" />
                        </div>
                    </div>

                    <!-- Kolom Kanan: Teks -->
                    <div class="col-md-7 col-lg-6 order-2 order-md-1 text-center text-md-start">
                        <div class="hero-content">
                            <div class="hero-badge fade-in fade-in-delay-1">
                                <i class="fas fa-graduation-cap me-2"></i> Learning Management System
                            </div>
                            <h1 class="hero-title fade-in fade-in-delay-2">
                                Ruang <span>Anagata</span>
                            </h1>
                            <p class="hero-desc fade-in fade-in-delay-3">
                                <strong>Dokumentasi berbagai keperluan pembelajaran!</strong><br>
                                Modul, Pembelajaran, dan berbagai fungsi untuk kebutuhan pembelajaran.
                            </p>
                            <div class="fade-in fade-in-delay-3">
                                <a href="#" class="btn btn-hero">
                                    Jelajahi Sekarang <i class="fas fa-arrow-right ms-2"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection