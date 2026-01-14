<!DOCTYPE html>
<html>

<head>
    @include('layouts.head', ['title' => 'Login'])
</head>

<body>

    {{-- <form method="POST" action="/login">
        @csrf
        <input type="email" name="email" placeholder="Email" required>
        <br><br>

        <input type="password" name="password" placeholder="Password" required>
        <br><br>

        <button type="submit">Login</button>

        @error('email')
            <p style="color:red">{{ $message }}</p>
        @enderror
    </form> --}}

    <section class="vh-100" style="background-color: #eeeeee;">
        <div class="container py-5 h-100">
            <div class="row d-flex justify-content-center align-items-center h-100">
                <div class="col col-xl-10">
                    <div class="card shadow-lg p-3 mb-5 bg-white rounded  " style="border-radius: 1rem;">
                        <div class="row g-0">
                            <div class="col-md-6 col-lg-5 d-none d-md-block">
                                <img src="{{ asset('media/icon.png') }}" alt="login form" class="img-fluid"
                                    style="border-radius: 1rem 0 0 1rem;" />
                            </div>
                            <div class="col-md-6 col-lg-7 d-flex align-items-center">
                                <div class="card-body p-4 p-lg-5 text-black">

                                    <form method="POST" action="/login">
                                        @csrf
                                        {{-- <div class="d-flex align-items-center mb-3 pb-1">
                                            <img src="" alt="">
                                            <span class="h1 fw-bold mb-0">Logo</span>
                                        </div> --}}

                                        <h5 class="fw-normal mb-3 pb-3" style="letter-spacing: 1px;">Silahkan kamu untuk
                                            ogin</h5>
                                        <div data-mdb-input-init class="form-outline mb-4">
                                            <label class="form-label" for="form2Example17">Email address</label>
                                            <input type="email" id="form2Example17"
                                                class="form-control form-control-lg" name="email" placeholder="email"
                                                required />
                                        </div>

                                        @error('email')
                                            <p style="color:red">{{ $message }}</p>
                                        @enderror
                                        <div data-mdb-input-init class="form-outline mb-4">
                                            <label class="form-label" for="form2Example27">Password</label>
                                            <input type="password" id="form2Example27"
                                                class="form-control form-control-lg" name="password"
                                                placeholder="Password" required />
                                        </div>

                                        <div class="pt-1 mb-4">
                                            <button type="submit" data-mdb-button-init data-mdb-ripple-init
                                                class="btn btn-primary btn-lg   ">Login</button>
                                        </div>
                                    </form>
                                    <div class="">
                                        <p>belum punya akun ?</p>
                                        <a href="/register">Daftar</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</body>

</html>
