<x-guest-layout>
    <header class="flex flex-col gap-gutter-xs">
        <h2 class="font-headline text-headline-lg text-light-on-surface">Konfirmasi Kata Sandi</h2>
        <p class="font-body text-body-md text-light-on-surface-variant">Ini adalah area aman aplikasi. Konfirmasi kata sandi Anda sebelum melanjutkan.</p>
    </header>
    <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-gutter-md">
        @csrf
        <div class="flex flex-col gap-gutter-xs" x-data="{ show: false }">
            <x-input-label for="password" value="Kata Sandi" />
            <div class="relative flex items-center">
                <x-text-input id="password" class="w-full pr-10" ::type="show ? 'text' : 'password'" name="password" required autocomplete="current-password" />
                <button type="button" aria-label="Tampilkan kata sandi" @click="show = !show" class="absolute right-gutter-sm p-gutter-xs text-light-on-surface-variant hover:text-light-on-surface"><span class="material-symbols-outlined text-[18px]" x-show="!show">visibility</span><span class="material-symbols-outlined text-[18px]" x-show="show" x-cloak>visibility_off</span></button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
        <x-primary-button class="w-full">Konfirmasi</x-primary-button>
    </form>
</x-guest-layout>
