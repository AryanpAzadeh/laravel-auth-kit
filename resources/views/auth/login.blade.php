<x-auth-kit.layout title="ورود به حساب کاربری">
    <x-slot:header>
        <h1 class="auth-kit__title" id="login-title">وارد حساب کاربری شوید</h1>
        <p class="auth-kit__description">برای ادامه، اطلاعات حساب کاربری‌تان را وارد کنید.</p>
    </x-slot:header>

    <section class="auth-kit__card" aria-labelledby="login-title">
        @if (session('status'))
            <p class="auth-kit__status" role="status">{{ session('status') }}</p>
        @endif

        <form class="auth-kit__form" method="POST" action="{{ route('login') }}">
            @csrf

            <div class="auth-kit__fields">
                <div class="auth-kit__field">
                    <label class="auth-kit__label" for="email">ایمیل</label>
                    <input
                        class="auth-kit__input"
                        id="email"
                        type="email"
                        dir="ltr"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p class="auth-kit__error" id="email-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-kit__field">
                    <label class="auth-kit__label" for="password">گذرواژه</label>
                    <input
                        class="auth-kit__input"
                        id="password"
                        type="password"
                        dir="ltr"
                        name="password"
                        required
                        autocomplete="current-password"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p class="auth-kit__error" id="password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="auth-kit__form-options">
                <label class="auth-kit__remember" for="remember">
                    <input class="auth-kit__checkbox" id="remember" type="checkbox" name="remember">
                    مرا به خاطر بسپار
                </label>

                @if (Route::has('password.request'))
                    <a class="auth-kit__link" href="{{ route('password.request') }}">گذرواژه را فراموش کرده‌اید؟</a>
                @endif
            </div>

            <button class="auth-kit__button auth-kit__button--full" type="submit">ورود</button>
        </form>

        @if (Route::has('register'))
            <div class="auth-kit__footer">
                <a class="auth-kit__link" href="{{ route('register') }}">ساخت حساب کاربری</a>
            </div>
        @endif
    </section>
</x-auth-kit.layout>
