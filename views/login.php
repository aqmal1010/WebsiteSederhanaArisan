<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem Arisan</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">

    <style>
    @keyframes gradientBG {
        0% {
            background-position: 0% 50%;
        }

        50% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0% 50%;
        }
    }

    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);
        background-size: 400% 400%;
        animation: gradientBG 15s ease infinite;
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    @keyframes zoomIn {
        from {
            opacity: 0;
            transform: scale(0.9);
        }

        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    .login-card {
        animation: zoomIn 0.6s ease-out;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
        overflow: hidden;
        width: 100%;
        max-width: 900px;
        display: flex;
        min-height: 550px;
        position: relative;
    }

    .image-side {
        width: 50%;
        background: url('uang_arisan.png') no-repeat center center;
        background-size: cover;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .image-side::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.85), rgba(118, 75, 162, 0.85));
        z-index: 1;
    }

    .circle-decoration {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        z-index: 2;
        animation: floatBubble 8s infinite ease-in-out;
    }

    .c1 {
        width: 100px;
        height: 100px;
        top: 10%;
        left: 10%;
        animation-delay: 0s;
    }

    .c2 {
        width: 150px;
        height: 150px;
        bottom: 20%;
        right: 10%;
        animation-delay: 2s;
    }

    .c3 {
        width: 50px;
        height: 50px;
        top: 40%;
        right: 30%;
        animation-delay: 4s;
    }

    @keyframes floatBubble {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-20px);
        }
    }

    .image-text {
        position: relative;
        z-index: 3;
        color: white;
        text-align: center;
        padding: 40px;
    }

    .image-text h2 {
        font-weight: 700;
        font-size: 2.5rem;
        margin-bottom: 10px;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    .form-side {
        width: 50%;
        padding: 50px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
    }

    .login-header {
        margin-bottom: 30px;
        text-align: center;
    }

    .login-header h3 {
        color: #333;
        font-weight: 700;
        letter-spacing: 1px;
    }

    .form-control,
    .form-select {
        height: 50px;
        padding-left: 50px;
        border-radius: 30px;
        background-color: #f0f2f5;
        border: 2px solid transparent;
        transition: all 0.3s ease;
        font-size: 14px;
    }

    .form-control:focus,
    .form-select:focus {
        box-shadow: 0 5px 15px rgba(118, 75, 162, 0.1);
        border-color: #764ba2;
        background-color: #fff;
        transform: translateY(-2px);
    }

    .input-icon-wrapper {
        position: relative;
        margin-bottom: 20px;
    }

    .input-icon-wrapper i {
        position: absolute;
        left: 20px;
        top: 50%;
        transform: translateY(-50%);
        color: #a0a0a0;
        font-size: 18px;
        transition: 0.3s ease;
        pointer-events: none;
    }

    .input-icon-wrapper:focus-within i {
        color: #764ba2;
        transform: translateY(-50%) scale(1.2);
    }

    .btn-custom {
        height: 50px;
        border-radius: 30px;
        font-weight: 700;
        font-size: 16px;
        transition: 0.4s;
        width: 100%;
        margin-bottom: 10px;
        letter-spacing: 1px;
        text-transform: uppercase;
    }

    .btn-primary-custom {
        background: linear-gradient(to right, #667eea, #764ba2);
        background-size: 200% auto;
        border: none;
        color: white;
        box-shadow: 0 5px 15px rgba(118, 75, 162, 0.3);
    }

    .btn-primary-custom:hover {
        background-position: right center;
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(118, 75, 162, 0.5);
    }

    .btn-outline-custom {
        border: 2px solid #764ba2;
        color: #764ba2;
        background: transparent;
    }

    .btn-outline-custom:hover {
        background: #764ba2;
        color: white;
        transform: translateY(-2px);
    }

    .text-secondary i {
        transition: transform 0.3s;
    }

    .text-secondary:hover i {
        transform: translateX(3px);
        color: #e73c7e;
    }

    @media (max-width: 768px) {
        .login-card {
            flex-direction: column;
            max-width: 400px;
            margin: 20px;
            min-height: auto;
        }

        .image-side {
            display: none;
        }

        .form-side {
            width: 100%;
            padding: 30px;
        }
    }
    </style>
</head>

<body>

    <div class="login-card">
        <div class="image-side">
            <div class="circle-decoration c1"></div>
            <div class="circle-decoration c2"></div>
            <div class="circle-decoration c3"></div>

            <div class="image-text">
                <h2>Selamat Datang!</h2>
                <p class="lead">Sistem Manajemen Arisan <br> Desa Kaduagung.</p>
            </div>
        </div>

        <div class="form-side">
            <div class="login-header">
                <h3>Login Akun</h3>
                <p class="text-muted">Silakan masuk untuk melanjutkan.</p>
            </div>

            <form action="proses_login.php" method="POST">

                <div class="input-icon-wrapper">
                    <i class="fas fa-user"></i>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Username"
                        required>
                </div>

                <div class="input-icon-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password"
                        required>
                </div>

                <div class="input-icon-wrapper">
                    <i class="fas fa-users-cog"></i>
                    <select class="form-select" id="role" name="role" required>
                        <option value="" selected disabled>Pilih Peran Anda</option>
                        <option value="Ketua">Ketua</option>
                        <option value="Bendahara">Bendahara</option>
                        <option value="Anggota">Anggota</option>
                    </select>
                </div>

                <button type="submit" id="btnLogin" class="btn btn-custom btn-primary-custom">
                    MASUK
                </button>

                <div class="text-center mt-3 text-muted" style="font-size: 0.9rem;">atau</div>

                <button type="button" id="btnRegister" class="btn btn-custom btn-outline-custom mt-3"
                    onclick="window.location.href='registrasi.php';">
                    Daftar Akun Baru
                </button>

                <div class="text-center mt-4">
                    <a href="#" onclick="window.close();" class="text-secondary text-decoration-none fw-bold"
                        style="font-size: 0.9rem;">
                        <i class="fas fa-sign-out-alt me-1"></i> Keluar Aplikasi
                    </a>
                </div>

            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>