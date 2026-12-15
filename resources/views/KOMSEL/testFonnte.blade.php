<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8">
    
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uji Coba Fonnte WhatsApp</title>
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4">
                <div class="card-body p-4 text-center">
                    <div class="mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle p-3" style="width: 80px; height: 80px;">
                            <i class="bi bi-whatsapp display-4"></i>
                        </div>
                    </div>
                    
                    <h4 class="fw-bold mb-1">Uji Coba Fonnte</h4>
                    <p class="text-secondary small mb-4">
                        Kirim pesan notifikasi WhatsApp uji coba ke 2 nomor target secara langsung.
                    </p>

                    @if(session('success'))
                        <div class="alert alert-success text-start small mb-4 rounded-3 border-0 shadow-sm" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger text-start small mb-4 rounded-3 border-0 shadow-sm" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                        </div>
                    @endif

                    <form action="{{ route('test.fonnte.send') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success btn-lg fw-bold px-4 py-3 rounded-pill shadow-sm w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-send-fill fs-5"></i>
                            <span>Sent / Kirim Pesan Tes</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>