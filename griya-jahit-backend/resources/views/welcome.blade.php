@extends('layouts.app')

@section('content')
<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">
                    Solusi Jahit Pakaian Terpercaya
                </h1>
                <p class="lead mb-4">
                    Wujudkan pakaian impian Anda dengan kualitas terbaik dan pelayanan profesional.
                    Dari jahit biasa hingga custom design eksklusif.
                </p>
                <div class="d-flex gap-3">
                    <a href="#layanan" class="btn btn-light btn-lg">
                        <i class="fas fa-eye me-2"></i>
                        Lihat Layanan
                    </a>
                    <a href="#kontak" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-phone me-2"></i>
                        Hubungi Kami
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-image text-center">
                    <i class="fas fa-cut" style="font-size: 15rem; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="layanan" class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="fw-bold mb-3">Layanan Kami</h2>
                <p class="lead text-muted">Berbagai layanan jahit untuk memenuhi kebutuhan Anda</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="fas fa-tshirt"></i>
                        </div>
                        <h5 class="card-title">Jahit Baju</h5>
                        <p class="card-text">Baju casual, formal, atau custom design sesuai keinginan Anda.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <h5 class="card-title">Jahit Kemeja</h5>
                        <p class="card-text">Kemeja kantor, santai, atau formal dengan ukuran yang pas.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="fas fa-female"></i>
                        </div>
                        <h5 class="card-title">Jahit Dress</h5>
                        <p class="card-text">Dress untuk acara special, pesta, atau sehari-hari.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="fas fa-cut"></i>
                        </div>
                        <h5 class="card-title">Custom Design</h5>
                        <p class="card-text">Desain khusus sesuai kreativitas dan keinginan Anda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Process Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="fw-bold mb-3">Cara Kerja</h2>
                <p class="lead text-muted">Proses mudah dan transparan untuk jahit pakaian Anda</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-lg-3 col-md-6 text-center">
                <div class="process-step">
                    <div class="step-number">1</div>
                    <h5>Konsultasi</h5>
                    <p class="text-muted">Diskusi model, bahan, dan ukuran yang diinginkan</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 text-center">
                <div class="process-step">
                    <div class="step-number">2</div>
                    <h5>Pengukuran</h5>
                    <p class="text-muted">Mengambil ukuran detail untuk hasil yang sempurna</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 text-center">
                <div class="process-step">
                    <div class="step-number">3</div>
                    <h5>Proses Jahit</h5>
                    <p class="text-muted">Pengerjaan dengan ketelitian dan kualitas terbaik</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 text-center">
                <div class="process-step">
                    <div class="step-number">4</div>
                    <h5>Selesai</h5>
                    <p class="text-muted">Pakaian siap digunakan sesuai jadwal yang disepakati</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="tentang" class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h2 class="fw-bold mb-4">Tentang Griya Jahit</h2>
                <p class="mb-4">
                    Griya Jahit hadir sebagai solusi terpercaya untuk kebutuhan jahit pakaian Anda.
                    Dengan pengalaman bertahun-tahun dan didukung oleh tim profesional yang ahli di bidangnya.
                </p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Kualitas Terjamin</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Harga Terjangkau</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Tepat Waktu</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            <span>Pelayanan Ramah</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="about-stats">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="stat-card">
                                <h3 class="fw-bold text-primary">500+</h3>
                                <p class="mb-0">Pelanggan Puas</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card">
                                <h3 class="fw-bold text-primary">1000+</h3>
                                <p class="mb-0">Pakaian Selesai</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card">
                                <h3 class="fw-bold text-primary">5+</h3>
                                <p class="mb-0">Tahun Pengalaman</p>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card">
                                <h3 class="fw-bold text-primary">24/7</h3>
                                <p class="mb-0">Konsultasi</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact Section -->
<section id="kontak" class="py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center mb-5">
                <h2 class="fw-bold mb-3">Hubungi Kami</h2>
                <p class="lead text-muted">Siap membantu mewujudkan pakaian impian Anda</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <i class="fas fa-map-marker-alt fa-2x text-primary mb-3"></i>
                        <h5>Alamat</h5>
                        <p class="text-muted mb-0">
                            Jl. Contoh No. 123<br>
                            Kota, Provinsi 12345
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <i class="fas fa-phone fa-2x text-primary mb-3"></i>
                        <h5>Telepon</h5>
                        <p class="text-muted mb-0">
                            <a href="tel:+6281234567890" class="text-decoration-none">
                                +62 812-3456-7890
                            </a>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                        <i class="fas fa-envelope fa-2x text-primary mb-3"></i>
                        <h5>Email</h5>
                        <p class="text-muted mb-0">
                            <a href="mailto:info@griyajahit.com" class="text-decoration-none">
                                info@griyajahit.com
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-lg-8 mx-auto">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-center mb-4">Kirim Pesan</h5>
                        <form>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Nama</label>
                                    <input type="text" class="form-control" id="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" required>
                                </div>
                                <div class="col-12">
                                    <label for="subject" class="form-label">Subjek</label>
                                    <input type="text" class="form-control" id="subject" required>
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label">Pesan</label>
                                    <textarea class="form-control" id="message" rows="5" required></textarea>
                                </div>
                                <div class="col-12 text-center">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>
                                        Kirim Pesan
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('styles')
<style>
.process-step {
    padding: 2rem 1rem;
}

.step-number {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: bold;
    margin: 0 auto 1rem;
}

.stat-card {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    text-align: center;
}

.hero-image {
    animation: float 6s ease-in-out infinite;
}

@keyframes float {
    0% { transform: translateY(0px); }
    50% { transform: translateY(-20px); }
    100% { transform: translateY(0px); }
}

.about-stats .stat-card:hover {
    transform: translateY(-5px);
    transition: all 0.3s ease;
}
</style>
@endpush

@push('scripts')
<script>
// Smooth scrolling for navigation links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Contact form submission
document.querySelector('#kontak form').addEventListener('submit', function(e) {
    e.preventDefault();

    // Get form data
    const name = document.getElementById('name').value;
    const email = document.getElementById('email').value;
    const subject = document.getElementById('subject').value;
    const message = document.getElementById('message').value;

    // Simple validation
    if (!name || !email || !subject || !message) {
        alert('Mohon lengkapi semua field');
        return;
    }

    // Here you would normally send the data to your backend
    alert('Terima kasih! Pesan Anda akan segera kami proses.');

    // Reset form
    this.reset();
});

// Add animation on scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver(function(entries) {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe all cards and sections
document.querySelectorAll('.card, .process-step').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(30px)';
    el.style.transition = 'all 0.6s ease';
    observer.observe(el);
});
</script>
@endpush
