<x-guest-layout>
    <header class="flex flex-col gap-gutter-xs">
        <h2 class="font-headline text-headline-lg text-light-on-surface">Lupa Kata Sandi</h2>
        <p class="font-body text-body-md text-light-on-surface-variant">Tidak masalah. Masukkan email kampus Anda dan kami akan mengirim tautan untuk memilih kata sandi baru.</p>
    </header>
    <x-auth-session-status class="mb-gutter-md" :status="session('status')" />
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-gutter-md">
        @csrf
        <div class="flex flex-col gap-gutter-xs">
            <x-input-label for="email" value="Email Mahasiswa" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>
        <x-primary-button class="w-full">Kirim Tautan Atur Ulang Kata Sandi</x-primary-button>
        <a href="{{ route('login') }}" class="font-label text-label-md text-light-primary hover:underline text-center">Kembali masuk</a>
    </form>
</x-guest-layout>
