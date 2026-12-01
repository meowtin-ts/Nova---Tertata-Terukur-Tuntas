<!DOCTYPE html>
<html lang="id">

<head>
    @include('layouts.head', ['title' => 'Register'])
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }

        .register-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }

        /* Animated background shapes */
        .bg-shape {
            position: absolute;
            opacity: 0.1;
            animation: rotate 30s infinite linear;
        }

        .bg-shape:nth-child(1) {
            width: 250px;
            height: 250px;
            background: white;
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
            top: 15%;
            left: 15%;
            animation-delay: 0s;
        }

        .bg-shape:nth-child(2) {
            width: 180px;
            height: 180px;
            background: white;
            border-radius: 70% 30% 30% 70% / 70% 70% 30% 30%;
            bottom: 25%;
            right: 20%;
            animation-delay: 10s;
        }

        .bg-shape:nth-child(3) {
            width: 200px;
            height: 200px;
            background: white;
            border-radius: 50% 50% 30% 70% / 50% 30% 70% 50%;
            top: 60%;
            left: 25%;
            animation-delay: 20s;
        }

        @keyframes rotate {
            0% {
                transform: rotate(0deg) scale(1);
            }
            50% {
                transform: rotate(180deg) scale(1.1);
            }
            100% {
                transform: rotate(360deg) scale(1);
            }
        }

        .register-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 1000px;
            width: 100%;
            display: grid;
            grid-template-columns: 55% 45%;
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .register-form-section {
            padding: 50px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-header {
            margin-bottom: 35px;
        }

        .form-header h1 {
            font-size: 32px;
            color: #333;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .form-header p {
            color: #666;
            font-size: 15px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 14px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-input:focus {
            outline: none;
            border-color: #f093fb;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(240, 147, 251, 0.1);
        }

        .error-message {
            color: #e74c3c;
            font-size: 13px;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-register {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 15px;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(240, 147, 251, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .login-link {
            margin-top: 25px;
            text-align: center;
            color: #666;
            font-size: 14px;
        }

        .login-link a {
            color: #f5576c;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: #f093fb;
            text-decoration: underline;
        }

        .register-image-section {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }

        .register-image-section::before {
            content: '';
            position: absolute;
            width: 150%;
            height: 150%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse-bg 4s infinite ease-in-out;
        }

        @keyframes pulse-bg {
            0%, 100% {
                transform: scale(1);
                opacity: 0.5;
            }
            50% {
                transform: scale(1.2);
                opacity: 0.8;
            }
        }

        .image-content {
            text-align: center;
            color: white;
            z-index: 1;
        }

        .image-content img {
            width: 180px;
            height: 180px;
            object-fit: contain;
            margin-bottom: 25px;
            filter: drop-shadow(0 10px 20px rgba(0, 0, 0, 0.2));
            animation: float-gentle 3s infinite ease-in-out;
        }

        @keyframes float-gentle {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-15px);
            }
        }

        .image-content h2 {
            font-size: 28px;
            margin-bottom: 12px;
            font-weight: 700;
        }

        .image-content p {
            font-size: 16px;
            opacity: 0.95;
            line-height: 1.5;
        }

        .feature-list {
            margin-top: 30px;
            text-align: left;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
            font-size: 14px;
            opacity: 0.9;
        }

        .feature-icon {
            width: 24px;
            height: 24px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        @media (max-width: 768px) {
            .register-card {
                grid-template-columns: 1fr;
            }

            .register-image-section {
                display: none;
            }

            .register-form-section {
                padding: 40px 30px;
            }
        }

        /* Password strength indicator */
        .password-strength {
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
            display: none;
        }

        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .form-input:focus ~ .password-strength {
            display: block;
        }
    </style>
</head>

<body>
    <div class="register-container">
        <!-- Animated background shapes -->
        <div class="bg-shape"></div>
        <div class="bg-shape"></div>
        <div class="bg-shape"></div>

        <div class="register-card">
            <!-- Left side - Form section -->
            <div class="register-form-section">
                <div class="form-header">
                    <h1>Daftar Akun</h1>
                    <p>Buat akun baru untuk Anda</p>
                </div>

                <form method="POST" action="/register">
                    @csrf

                    <div class="form-group">
                        <label for="name">Nama Lengkap</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="form-input" 
                            placeholder="Masukkan nama lengkap Anda" 
                            required
                            value="{{ old('name') }}"
                        />
                        @error('name')
                            <div class="error-message">
                                <span>⚠</span>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="email">Alamat Email</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input" 
                            placeholder="nama@email.com" 
                            required
                            value="{{ old('email') }}"
                        />
                        @error('email')
                            <div class="error-message">
                                <span>⚠</span>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="Minimal 8 karakter" 
                            required
                        />
                        @error('password')
                            <div class="error-message">
                                <span>⚠</span>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <button type="submit" class="btn-register">
                        Daftar Sekarang
                    </button>
                </form>

                <div class="login-link">
                    <p>Sudah punya akun? <a href="/login">Masuk di sini</a></p>
                </div>
            </div>

            <!-- Right side - Image section -->
            <div class="register-image-section">
                <div class="image-content">
                    <img src="{{ asset('media/icon.png') }}" alt="Logo">
                    <h2>Selamat Bergabung dengan NOVA!</h2>
                    <p>Mulai pengalaman terbaik Anda hari ini</p>
                </div>
            </div>
        </div>
    </div>
</body>

</html>