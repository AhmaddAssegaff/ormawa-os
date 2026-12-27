<x-app-layout>
    <div class="flex items-center justify-center py-gutter-xl">
        <div class="w-full max-w-3xl flex flex-col gap-gutter-lg">
            <section class="p-gutter-xl rounded-md bg-light-surface-container-lowest border border-light-outline-variant flex flex-col gap-gutter-md">
                <div class="flex items-start justify-between gap-gutter-md">
                    <div class="w-11 h-11 rounded bg-light-surface-container text-light-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">domain_add</span>
                    </div>
                    <span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">{{ ($organizations ?? collect())->count() }} Organisasi Aktif</span>
                </div>
                <div class="flex flex-col gap-gutter-xs">
                    <h1 class="font-headline text-headline-lg text-light-on-surface text-balance">Anda belum tergabung di organisasi mana pun</h1>
                    <p class="font-body text-body-md text-light-on-surface-variant text-pretty max-w-prose">Buat workspace Ormawa baru untuk mengelola struktur divisi, jabatan fungsional, dan arsip lintas periode, atau masukkan kode undangan dari pengurus organisasi Anda. Anda juga dapat beralih organisasi kapan saja lewat pemilih di bilah kiri.</p>
                </div>

                @if(($organizations ?? collect())->isNotEmpty())
                    <div class="flex flex-col gap-gutter-sm">
                        <span class="font-label text-label-md text-light-on-surface">Organisasi Anda</span>
                        @foreach($organizations as $orgItem)
                            <a href="{{ route('workspace.dashboard', $orgItem) }}" class="card-interactive">
                                <div class="flex items-center gap-gutter-sm min-w-0">
                                    <div class="w-8 h-8 shrink-0 rounded bg-light-primary text-light-on-primary flex items-center justify-center font-label text-label-sm">{{ collect(explode(' ', $orgItem->abbreviation ?? $orgItem->name ?? ''))->filter()->take(2)->map(fn ($x) => strtoupper(substr($x, 0, 1)))->implode('') ?: '+' }}</div>
                                    <div class="flex flex-col min-w-0"><span class="font-headline text-title-md text-light-on-surface truncate">{{ $orgItem->abbreviation ?? $orgItem->name }}</span><span class="font-body text-body-sm text-light-on-surface-variant truncate">{{ $orgItem->name }}</span></div>
                                </div>
                                <span class="material-symbols-outlined text-light-on-surface-variant text-[18px]" aria-hidden="true">chevron_right</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                <div x-data="{ tab: 'create' }">
                    <div class="grid grid-cols-2 p-gutter-xs rounded bg-light-surface-container border border-light-outline-variant" role="tablist" aria-label="Pilih cara memulai workspace">
                        <button type="button" role="tab" :aria-selected="tab === 'create'" @click="tab = 'create'" :class="tab === 'create' ? 'px-gutter-md py-gutter-sm rounded-sm bg-light-surface-container-lowest text-light-primary font-label text-label-lg flex items-center justify-center gap-gutter-sm' : 'px-gutter-md py-gutter-sm rounded-sm text-light-on-surface-variant font-label text-label-lg flex items-center justify-center gap-gutter-sm hover:text-light-on-surface'">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span><span>Buat Ormawa Baru</span>
                        </button>
                        <button type="button" role="tab" :aria-selected="tab === 'join'" @click="tab = 'join'" :class="tab === 'join' ? 'px-gutter-md py-gutter-sm rounded-sm bg-light-surface-container-lowest text-light-primary font-label text-label-lg flex items-center justify-center gap-gutter-sm' : 'px-gutter-md py-gutter-sm rounded-sm text-light-on-surface-variant font-label text-label-lg flex items-center justify-center gap-gutter-sm hover:text-light-on-surface'">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">link</span><span>Gabung Kode Undangan</span>
                        </button>
                    </div>

                    <form id="panel-create" method="POST" action="{{ route('onboarding.store') }}" x-show="tab === 'create'" class="flex flex-col gap-gutter-md pt-gutter-md">
                        @csrf
                        @if($errors->any())
                            <div class="px-gutter-md py-gutter-sm rounded-sm bg-light-error-container text-light-on-error-container font-body text-body-sm">
                                <ul class="list-disc ps-gutter-md">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                            </div>
                        @endif
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-md">
                            <label class="flex flex-col gap-gutter-xs md:col-span-2">
                                <span class="font-label text-label-md text-light-on-surface">Nama Lengkap Organisasi</span>
                                <input type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Himpunan Mahasiswa Teknik Informatika UMS" required class="input">
                            </label>
                            <label class="flex flex-col gap-gutter-xs">
                                <span class="font-label text-label-md text-light-on-surface">Singkatan Workspace</span>
                                <input type="text" name="abbreviation" value="{{ old('abbreviation') }}" placeholder="Contoh: HIMATIF UMS" class="input">
                            </label>
                            <label class="flex flex-col gap-gutter-xs">
                                <span class="font-label text-label-md text-light-on-surface">Periode Kepengurusan Awal</span>
                                <input type="text" name="period_name" value="{{ old('period_name', '2026/2027') }}" required class="input font-mono tabular-nums">
                            </label>
                        </div>
                        <label class="flex flex-col gap-gutter-xs">
                            <span class="font-label text-label-md text-light-on-surface">Jabatan Anda di Periode Ini</span>
                            <input type="text" name="job_title" value="{{ old('job_title', 'Ketua Umum') }}" required class="input">
                        </label>
                        <div class="pt-gutter-xs flex items-center justify-end">
                            <x-primary-button class="w-full sm:w-auto px-gutter-lg"><span>Buat Workspace &amp; Mulai</span><span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span></x-primary-button>
                        </div>
                    </form>

                    <form id="panel-join" method="POST" action="{{ route('onboarding.join') }}" x-show="tab === 'join'" x-cloak class="flex flex-col gap-gutter-md pt-gutter-md">
                        @csrf
                        <label class="flex flex-col gap-gutter-xs">
                            <span class="font-label text-label-md text-light-on-surface">Kode Undangan Organisasi</span>
                            <div class="relative flex items-center">
                                <span aria-hidden="true" class="material-symbols-outlined absolute left-gutter-md text-light-on-surface-variant text-[18px] pointer-events-none">key</span>
                                <input type="text" name="invite_code" value="{{ old('invite_code') }}" placeholder="Contoh: ORM-FKI-2026" required class="input pl-10 font-mono">
                            </div>
                        </label>
                        <p class="font-body text-body-sm text-light-on-surface-variant text-pretty">Minta kode undangan dari Ketua Umum atau Sekretaris organisasi Anda di menu Struktur &amp; Anggota.</p>
                        <x-input-error :messages="$errors->get('invite_code')" />
                        <div class="pt-gutter-xs flex items-center justify-end">
                            <x-primary-button class="w-full sm:w-auto px-gutter-lg"><span>Gabung Workspace</span><span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span></x-primary-button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
