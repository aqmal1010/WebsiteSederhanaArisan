<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Anggota Baru</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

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
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translate3d(0, 40px, 0);
        }

        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    .register-card {
        animation: fadeInUp 0.8s ease-out;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        width: 100%;
        max-width: 500px;
        padding: 40px;
        position: relative;
        overflow: hidden;
    }

    .register-card::before {
        content: "";
        position: absolute;
        top: -60px;
        right: -60px;
        width: 150px;
        height: 150px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        border-radius: 50%;
        opacity: 0.4;
        animation: floatBubble 6s ease-in-out infinite;
    }

    @keyframes floatBubble {

        0%,
        100% {
            transform: translateY(0) scale(1);
        }

        50% {
            transform: translateY(10px) scale(1.1);
        }
    }

    .register-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .register-header h3 {
        font-weight: 700;
        color: #333;
    }

    .input-icon-wrapper {
        position: relative;
        margin-bottom: 20px;
    }

    .input-label {
        font-size: 0.85rem;
        font-weight: 600;
        color: #555;
        display: block;
        margin-bottom: 5px;
        margin-left: 10px;
    }


    .input-icon-wrapper i {
        position: absolute;
        left: 20px;
        bottom: 15px;
        color: #a0a0a0;
        font-size: 18px;
        transition: 0.3s ease;
        pointer-events: none;
        z-index: 2;
    }


    .input-icon-wrapper.textarea-wrapper i {
        top: 42px;
        bottom: auto;
    }

    .form-control,
    .form-select {
        height: 50px;
        padding-left: 50px;
        border-radius: 25px;
        background-color: #f0f2f5;
        border: 2px solid transparent;
        font-size: 14px;
        transition: all 0.3s ease;
    }

    textarea.form-control {
        height: auto;
        min-height: 100px;
        padding-top: 15px;
    }

    .form-control:focus,
    .form-select:focus {
        background-color: #fff;
        border-color: #764ba2;
        box-shadow: 0 5px 15px rgba(118, 75, 162, 0.1);
        transform: translateY(-2px);
    }

    .input-icon-wrapper:focus-within i {
        color: #764ba2;
        transform: scale(1.2);

    }

    .btn-register {
        width: 100%;
        height: 55px;
        border-radius: 30px;
        background: linear-gradient(to right, #667eea, #764ba2);
        background-size: 200% auto;
        border: none;
        color: white;
        font-weight: 700;
        letter-spacing: 1px;
        box-shadow: 0 10px 20px rgba(118, 75, 162, 0.3);
        transition: 0.5s;
        margin-top: 10px;
        text-transform: uppercase;
    }

    .btn-register:hover {
        background-position: right center;
        transform: translateY(-3px);
        box-shadow: 0 15px 25px rgba(118, 75, 162, 0.4);
    }

    .login-link {
        text-align: center;
        margin-top: 25px;
        font-size: 0.9rem;
    }

    .login-link a {
        color: #764ba2;
        text-decoration: none;
        font-weight: 700;
        position: relative;
    }

    .login-link a::after {
        content: '';
        position: absolute;
        width: 0;
        height: 2px;
        bottom: -2px;
        left: 0;
        background-color: #764ba2;
        transition: width 0.3s;
    }

    .login-link a:hover::after {
        width: 100%;
    }
    </style>
</head>

<body>
    <div class="register-card">
        <div class="register-header">
            <h3>Daftar Akun</h3>
            <p class="text-muted">Bergabung dengan Arisan Desa Kaduagung</p>
        </div>

        <form action="proses_registrasi.php" method="POST">

            <div class="input-icon-wrapper">
                <label for="nama" class="input-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama" name="nama" placeholder="Masukkan nama lengkap Anda"
                    required>
                <i class="fas fa-id-card"></i>
            </div>

            <div class="input-icon-wrapper">
                <label for="no_hp" class="input-label">No. HP</label>
                <input type="tel" class="form-control" id="no_hp" name="no_hp" placeholder="08xxxxxxxxxx" required>
                <i class="fas fa-phone"></i>
            </div>

            <div class="input-icon-wrapper textarea-wrapper">
                <label for="alamat" class="input-label">Alamat</label>
                <textarea class="form-control" id="alamat" name="alamat" placeholder="Masukkan alamat Anda" rows="2"
                    required></textarea>
                <i class="fas fa-map-marker-alt"></i>
            </div>

            <div class="input-icon-wrapper">
                <label for="username" class="input-label">Username</label>
                <input type="text" class="form-control" id="username" name="username" placeholder="Buat username unik"
                    required>
                <i class="fas fa-user"></i>
            </div>

            <div class="input-icon-wrapper">
                <label for="password" class="input-label">Password</label>
                <input type="password" class="form-control" id="password" name="password"
                    placeholder="Buat kata sandi (min 6 karakter)" required>
                <i class="fas fa-lock"></i>
            </div>

            <div class="input-icon-wrapper">
                <label for="role" class="input-label">Peran</label>
                <select class="form-select" id="role" name="role" required>
                    <option value="" disabled selected>Pilih Peran...</option>
                    <option value="Anggota">Anggota</option>
                    <option value="Ketua">Ketua</option>
                    <option value="Bendahara">Bendahara</option>
                </select>
                <i class="fas fa-users-cog"></i>
            </div>

            <button type="submit" class="btn btn-register">Daftar Sekarang</button>

            <div class="login-link">
                Sudah punya akun? <a href="login.php">Masuk di sini</a>
            </div>
        </form>
    </div>
</body>

</html>