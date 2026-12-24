<x-guest-layout>
    <x-auth-session-status class="mb-gutter-md" :status="session('status')" />
    <header class="flex flex-col gap-gutter-xs">
        <h2 class="font-headline text-headline-lg text-light-on-surface">Masuk ke Workspace</h2>
        <p class="font-body text-body-md text-light-on-surface-variant">Gunakan email kampus terdaftar untuk mengakses periode aktif organisasi Anda.</p>
    </header>
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-gutter-md">
        @csrf
        <div class="flex flex-col gap-gutter-xs">
            <x-input-label for="email" value="Email Mahasiswa" />
            <div class="relative flex items-center">
                <span aria-hidden="true" class="material-symbols-outlined absolute left-gutter-md text-light-on-surface-variant text-[18px] pointer-events-none">mail</span>
                <x-text-input id="email" class="w-full" style="padding-left: 2.75rem;" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nim@student.ums.ac.id" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <div class="flex flex-col gap-gutter-xs" x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata Sandi" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="font-label text-label-md text-light-primary hover:underline">Lupa kata sandi?</a>
                @endif
            </div>
            <div class="relative flex items-center">
                <x-text-input id="password" class="w-full pr-10" ::type="show ? 'text' : 'password'" name="password" required autocomplete="current-password" />
                <button type="button" aria-label="Tampilkan kata sandi" @click="show = !show" class="absolute right-gutter-sm p-gutter-xs text-light-on-surface-variant hover:text-light-on-surface">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-show="!show">visibility</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-show="show" x-cloak>visibility_off</span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <div class="flex items-center justify-between pt-gutter-xs">
            <label for="remember_me" class="inline-flex items-center gap-gutter-sm cursor-pointer">
                <input id="remember_me" type="checkbox" class="rounded-sm border-light-outline-variant text-light-primary focus:ring-light-primary" name="remember">
                <span class="font-body text-body-sm text-light-on-surface-variant">Ingat sesi perangkat ini</span>
            </label>
        </div>
        <x-primary-button class="w-full">Masuk ke Workspace</x-primary-button>
    </form>
</x-guest-layout>
