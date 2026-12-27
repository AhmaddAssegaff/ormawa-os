<x-guest-layout>
    <header class="flex flex-col gap-gutter-xs">
        <h2 class="font-headline text-headline-lg text-light-on-surface">Buat Akun Pengurus</h2>
        <p class="font-body text-body-md text-light-on-surface-variant">Daftarkan email kampus agar dapat diundang ke organisasi atau membuat workspace Ormawa baru.</p>
    </header>
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-gutter-md">
        @csrf
        <div class="flex flex-col gap-gutter-xs">
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Contoh: Ahmad Assegaff" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>
        <div class="flex flex-col gap-gutter-xs">
            <x-input-label for="email" value="Email Mahasiswa" />
            <div class="relative flex items-center">
                <span aria-hidden="true" class="material-symbols-outlined absolute left-gutter-md text-light-on-surface-variant text-[18px] pointer-events-none">mail</span>
                <x-text-input id="email" class="w-full pl-10" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="l200250034@student.ums.ac.id" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <div class="flex flex-col gap-gutter-xs" x-data="{ show: false }">
            <x-input-label for="password" value="Kata Sandi" />
            <div class="relative flex items-center">
                <x-text-input id="password" class="w-full pr-10" ::type="show ? 'text' : 'password'" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
                <button type="button" aria-label="Tampilkan kata sandi" @click="show = !show" class="absolute right-gutter-sm p-gutter-xs text-light-on-surface-variant hover:text-light-on-surface"><span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-show="!show">visibility</span><span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-show="show" x-cloak>visibility_off</span></button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <div class="flex flex-col gap-gutter-xs" x-data="{ show: false }">
            <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
            <div class="relative flex items-center">
                <x-text-input id="password_confirmation" class="w-full pr-10" ::type="show ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" />
                <button type="button" aria-label="Tampilkan kata sandi" @click="show = !show" class="absolute right-gutter-sm p-gutter-xs text-light-on-surface-variant hover:text-light-on-surface"><span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-show="!show">visibility</span><span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-show="show" x-cloak>visibility_off</span></button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>
        <x-primary-button class="w-full">Daftar &amp; Masuk</x-primary-button>
    </form>
</x-guest-layout>
