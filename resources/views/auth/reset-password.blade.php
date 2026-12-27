<x-guest-layout>
    <header class="flex flex-col gap-gutter-xs">
        <h2 class="font-headline text-headline-lg text-light-on-surface">Atur Ulang Kata Sandi</h2>
        <p class="font-body text-body-md text-light-on-surface-variant">Pilih kata sandi baru untuk akun Anda.</p>
    </header>
    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-gutter-md">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="flex flex-col gap-gutter-xs">
            <x-input-label for="email" value="Email Mahasiswa" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <div class="flex flex-col gap-gutter-xs" x-data="{ show: false }">
            <x-input-label for="password" value="Kata Sandi Baru" />
            <div class="relative flex items-center">
                <x-text-input id="password" class="w-full pr-10" ::type="show ? 'text' : 'password'" name="password" required autocomplete="new-password" />
                <button type="button" aria-label="Tampilkan kata sandi" @click="show = !show" class="absolute right-gutter-sm p-gutter-xs text-light-on-surface-variant hover:text-light-on-surface"><span class="material-symbols-outlined text-[18px]" x-show="!show">visibility</span><span class="material-symbols-outlined text-[18px]" x-show="show" x-cloak>visibility_off</span></button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <div class="flex flex-col gap-gutter-xs" x-data="{ show: false }">
            <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
            <div class="relative flex items-center">
                <x-text-input id="password_confirmation" class="w-full pr-10" ::type="show ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" />
                <button type="button" aria-label="Tampilkan kata sandi" @click="show = !show" class="absolute right-gutter-sm p-gutter-xs text-light-on-surface-variant hover:text-light-on-surface"><span class="material-symbols-outlined text-[18px]" x-show="!show">visibility</span><span class="material-symbols-outlined text-[18px]" x-show="show" x-cloak>visibility_off</span></button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>
        <x-primary-button class="w-full">Atur Ulang Kata Sandi</x-primary-button>
    </form>
</x-guest-layout>
