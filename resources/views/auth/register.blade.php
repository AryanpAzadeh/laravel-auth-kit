<x-auth-kit.layout title="ساخت حساب کاربری">
    <x-slot:header>
        <h1 class="auth-kit__title" id="register-title">حساب کاربری بسازید</h1>
        <p class="auth-kit__description">برای ساخت حساب، اطلاعات زیر را وارد کنید.</p>
    </x-slot:header>

    <section class="auth-kit__card" aria-labelledby="register-title">
        <form class="auth-kit__form" method="POST" action="{{ route('register') }}">
            @csrf

            <div class="auth-kit__fields">
                <div class="auth-kit__field">
                    <label class="auth-kit__label" for="name">نام</label>
                    <input
                        class="auth-kit__input"
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autocomplete="name"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    >
                    @error('name')
                        <p class="auth-kit__error" id="name-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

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
                        autocomplete="new-password"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p class="auth-kit__error" id="password-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="auth-kit__field">
                    <label class="auth-kit__label" for="password_confirmation">تکرار گذرواژه</label>
                    <input
                        class="auth-kit__input"
                        id="password_confirmation"
                        type="password"
                        dir="ltr"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
                    >
                    @error('password_confirmation')
                        <p class="auth-kit__error" id="password-confirmation-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button class="auth-kit__button auth-kit__button--full" type="submit">ساخت حساب</button>

            @if (Route::has('login'))
                <div class="auth-kit__footer">
                    <a class="auth-kit__link" href="{{ route('login') }}">از قبل حساب دارید؟ وارد شوید</a>
                </div>
            @endif
        </form>
    </section>
</x-auth-kit.layout>
