<x-app-layout>
    @php $hist = $historyPeriods ?? $periodHistory ?? collect(); @endphp
    <div class="flex flex-col gap-gutter-lg">
        @if($errors->any())<div class="px-gutter-md py-gutter-sm rounded-sm bg-light-error-container text-light-on-error-container font-body text-body-sm"><ul class="list-disc ps-gutter-md">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <header class="flex flex-col gap-gutter-xs">
            <h1 class="font-headline text-headline-lg text-light-on-surface">Serah Terima Jabatan &amp; Riwayat Periode</h1>
            <p class="font-body text-body-md text-light-on-surface-variant">Tunjuk Ketua Umum penerus untuk menutup periode aktif, mengunci arsip lama sebagai read-only, dan membuka periode baru.</p>
        </header>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-lg items-start">
            <article class="lg:col-span-7 flex flex-col gap-gutter-lg p-gutter-lg rounded-md bg-light-surface-container-lowest border border-light-outline-variant">
                <header class="flex items-center justify-between gap-gutter-md pb-gutter-md border-b border-light-outline-variant">
                    <div class="flex flex-col gap-gutter-xs">
                        <h2 class="font-headline text-headline-md text-light-on-surface">Proses Serah Terima Periode {{ $activePeriod->name ?? '' }}</h2>
                        <span class="font-body text-body-sm text-light-on-surface-variant">Hanya dapat dieksekusi oleh Ketua Umum periode aktif</span>
                    </div>
                    <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-success-container text-on-success-container font-label text-label-sm">Aktif</span>
                </header>
                <form method="POST" action="{{ route('workspace.serah-terima.store', $organization) }}" class="flex flex-col gap-gutter-lg" onsubmit="return confirm('Sahkan serah terima dan kunci arsip periode ini?')">
                    @csrf
                    <div class="flex flex-col gap-gutter-md">
                        <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Nama Periode Baru</span><input type="text" name="period_name" value="{{ old('period_name') }}" placeholder="Kepengurusan 2027/2028" required class="input"><x-input-error :messages="$errors->get('period_name')" /></label>
                        <label class="flex flex-col gap-gutter-xs"><span class="font-label text-label-md text-light-on-surface">Email Ketua Umum Penerus</span>
                            <div class="relative flex items-center">
                                <span aria-hidden="true" class="material-symbols-outlined absolute left-gutter-md text-light-on-surface-variant text-[18px] pointer-events-none">person_search</span>
                                <input type="email" name="successor_email" value="{{ old('successor_email') }}" placeholder="Cari email mahasiswa terdaftar (mis. l200260015@student.ums.ac.id)" required class="input pl-10">
                            </div><x-input-error :messages="$errors->get('successor_email')" />
                        </label>
                        <div class="p-gutter-md rounded bg-light-surface-container-low border border-light-outline-variant flex flex-col gap-gutter-sm">
                            <span class="font-label text-label-md text-light-on-surface">Konsekuensi Serah Terima Jabatan</span>
                            <ul class="flex flex-col gap-gutter-xs font-body text-body-sm text-light-on-surface-variant">
                                <li class="flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[16px] text-light-primary" aria-hidden="true">check_circle</span><span>Seluruh {{ $activeDocCount ?? 0 }} dokumen periode {{ $activePeriod->name ?? 'aktif' }} terkunci otomatis sebagai Arsip Read-Only.</span></li>
                                <li class="flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[16px] text-light-primary" aria-hidden="true">check_circle</span><span>Templat jabatan fungsional &amp; jobdesc disalin ke periode baru.</span></li>
                                <li class="flex items-center gap-gutter-xs"><span class="material-symbols-outlined text-[16px] text-light-primary" aria-hidden="true">check_circle</span><span>Ketua Umum baru memperoleh kendali penuh atas workspace periode berikutnya.</span></li>
                            </ul>
                        </div>
                    </div>
                    <footer class="flex items-center justify-end gap-gutter-sm pt-gutter-md border-t border-light-outline-variant">
                        <x-primary-button><span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified_user</span><span>Sahkan Serah Terima &amp; Kunci Arsip</span></x-primary-button>
                    </footer>
                </form>
            </article>
            <section class="lg:col-span-5 flex flex-col gap-gutter-md">
                <h2 class="font-headline text-title-lg text-light-on-surface">Riwayat Periode Tersimpan</h2>
                <div class="flex flex-col gap-gutter-sm">
                    @forelse($hist as $period)
                        <article class="p-gutter-md rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col gap-gutter-sm">
                            <div class="flex items-center justify-between gap-gutter-md">
                                <span class="font-headline text-title-md text-light-on-surface tabular-nums">Periode {{ $period->name }}</span>
                                <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-sm bg-warning-container text-on-warning-container font-label text-label-sm"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span><span>Arsip Read-Only</span></span>
                            </div>
                            <p class="font-body text-body-sm text-light-on-surface-variant tabular-nums">Ketua: {{ $period->ketua_name ?? '-' }} · {{ $period->member_count ?? 0 }} anggota · {{ $period->doc_count ?? 0 }} dokumen arsip</p>
                            <a href="{{ route('workspace.arsip', ['organization' => $organization, 'period' => $period->id]) }}" class="font-label text-label-md text-light-primary hover:underline self-start">Buka Arsip Periode</a>
                        </article>
                    @empty
                        <p class="font-body text-body-md text-light-on-surface-variant">Belum ada riwayat periode.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
