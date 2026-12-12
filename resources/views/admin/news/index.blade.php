@extends('layouts.dashboard')

@section('title', 'Berita BKK | Lacak.app Admin')
@section('page_title', 'Manajemen Berita & Info BKK')

@section('content')
<div class="space-y-5" x-data="{ showForm: {{ $errors->any() ? 'true' : 'false' }}, editingId: null }">
    <div class="bg-white border border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-[#0f172a]">Daftar Berita &amp; Pengumuman BKK</h2>
            <p class="text-xs text-[#64748b]">Berita yang diterbitkan akan tampil di halaman publik <strong>/berita</strong>.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.news.interactions') }}" class="inline-flex items-center gap-1.5 border border-slate-300 bg-white hover:border-[#0084f4] hover:text-[#0084f4] px-3.5 py-2 text-xs font-semibold text-[#0f172a] transition">
                <i data-lucide="message-square" class="h-3.5 w-3.5 text-[#0084f4]"></i>
                <span>Kelola Like &amp; Komentar</span>
            </a>
            <button type="button" @click="showForm = !showForm" class="inline-flex items-center gap-1.5 bg-[#0084f4] hover:bg-[#0267c1] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                <span x-text="showForm ? 'Tutup Form' : 'Tulis Berita'">Tulis Berita</span>
            </button>
        </div>
    </div>

    <div x-show="showForm" x-cloak class="bg-white border border-slate-300 p-6">
        <h3 class="text-sm font-bold text-[#0f172a] mb-4 pb-3 border-b border-slate-200">Form Tulis Berita Baru</h3>
        <form method="POST" action="{{ route('admin.news.store') }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
            @csrf
            @if(auth()->user()->isSuperAdmin())
                <div>
                    <label class="block text-xs font-bold text-[#0f172a] mb-1">Lingkup Sekolah</label>
                    <x-ui.dropdown-select
                        name="school_id"
                        :value="old('school_id', '')"
                        placeholder="BKK Pusat (Semua SMK)"
                        :options="$schools->pluck('name', 'id')->all()"
                        size="lg"
                    />
                </div>
            @endif
            <div>
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Kategori *</label>
                <x-ui.dropdown-select
                    name="category"
                    :value="old('category', array_key_first(\App\Models\News::categoryLabels()))"
                    :options="\App\Models\News::categoryLabels()"
                    size="lg"
                />
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Berita *</label>
                <input type="text" name="title" required placeholder="Judul berita atau pengumuman..." class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Ringkasan Singkat *</label>
                <input type="text" name="summary" required maxlength="500" placeholder="1-2 kalimat ringkasan untuk kartu berita..." class="w-full border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Gambar Thumbnail (Opsional)</label>
                <input type="file" name="thumbnail" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-[#fafbfc] file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-[#0f172a] mb-1">Isi Lengkap Berita *</label>
                <textarea name="content" rows="5" required class="w-full border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                    <input type="checkbox" name="is_published" value="1" checked class="border-slate-300 text-[#0084f4]">
                    <span>Langsung publikasikan ke halaman Berita</span>
                </label>
                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-5 py-2 text-xs font-semibold transition cursor-pointer">Simpan Berita</button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-300">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-slate-300 text-sm">
                <thead class="bg-[#fafbfc] text-[11px] font-bold uppercase text-[#64748b]">
                    <tr>
                        <th class="px-5 py-3 text-left">Berita</th>
                        <th class="px-5 py-3 text-left">Kategori</th>
                        <th class="px-5 py-3 text-left">Lingkup</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($articles as $article)
                        @php $canEdit = auth()->user()->isSuperAdmin() || $article->school_id === auth()->user()->school_id; @endphp
                        <tr class="hover:bg-[#fafbfc]">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('public.news.show', $article->slug) }}" target="_blank" class="font-bold text-[#0f172a] hover:text-[#0084f4]">{{ $article->title }}</a>
                                <p class="text-xs text-[#64748b] line-clamp-1 mt-0.5">{{ $article->summary }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-[#be123c]">
                                        <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                                        <span class="tabular-nums">{{ (int) ($article->likes_count ?? 0) }} Like</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-2 py-0.5 text-[11px] font-semibold text-[#0084f4]">
                                        <i data-lucide="message-square" class="h-3 w-3 shrink-0"></i>
                                        <span class="tabular-nums">{{ (int) ($article->root_comments_count ?? 0) }} Komentar</span>
                                    </span>
                                    @if($canEdit)
                                        <a href="{{ route('admin.news.interactions', ['news_id' => $article->id]) }}"
                                            class="inline-flex items-center gap-1 border border-slate-300 bg-white hover:border-[#0084f4] hover:bg-[#f2f6fb] hover:text-[#0084f4] px-2 py-0.5 text-[11px] font-semibold text-[#0f172a] transition">
                                            <span>Kelola &amp; Balas</span>
                                            <i data-lucide="arrow-up-right" class="h-3 w-3 shrink-0"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-semibold text-[#0084f4]">{{ $article->categoryLabel() }}</td>
                            <td class="px-5 py-3.5 font-mono text-xs">{{ $article->school?->code ?? 'PUSAT' }}</td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="border px-2 py-0.5 text-[11px] font-bold {{ $article->is_published ? 'border-emerald-300 bg-emerald-50 text-[#16a34a]' : 'border-slate-300 bg-slate-100 text-[#64748b]' }}">
                                    {{ $article->is_published ? 'Tayang' : 'Draft' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($canEdit)
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click="editingId = editingId === {{ $article->id }} ? null : {{ $article->id }}" class="inline-flex items-center gap-1 border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#0f172a] hover:border-[#0084f4] hover:text-[#0084f4] transition cursor-pointer">
                                            <i data-lucide="pencil" class="h-3 w-3"></i>
                                            <span x-text="editingId === {{ $article->id }} ? 'Tutup' : 'Edit'">Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('admin.news.toggle', $article) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 border border-sky-200 bg-[#f2f6fb] px-2.5 py-1.5 text-xs font-semibold text-[#0084f4] hover:bg-[#0084f4] hover:text-white hover:border-[#0084f4] transition cursor-pointer">{{ $article->is_published ? 'Sembunyikan' : 'Tayangkan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.news.destroy', $article) }}" data-confirm="Hapus berita ini?" data-confirm-title="Hapus Berita" data-confirm-label="Ya, Hapus" class="inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-[#be123c] hover:bg-[#be123c] hover:text-white hover:border-[#be123c] transition cursor-pointer">
                                                <i data-lucide="trash-2" class="h-3 w-3"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="border border-slate-200 bg-[#fafbfc] px-2.5 py-1 text-[11px] font-semibold text-slate-400">Read-only (Pusat)</span>
                                @endif
                            </td>
                        </tr>
                        @if($canEdit)
                            <tr x-show="editingId === {{ $article->id }}" x-cloak class="bg-[#fafbfc]">
                                <td colspan="5" class="p-5 border-t border-slate-300">
                                    <form method="POST" action="{{ route('admin.news.update', $article) }}" enctype="multipart/form-data" class="grid sm:grid-cols-2 gap-4">
                                        @csrf @method('PUT')
                                        @if(auth()->user()->isSuperAdmin())
                                            <div>
                                                <label class="block text-xs font-bold text-[#0f172a] mb-1">Lingkup Sekolah</label>
                                                <x-ui.dropdown-select
                                                    name="school_id"
                                                    :value="(string) ($article->school_id ?? '')"
                                                    placeholder="BKK Pusat (Semua SMK)"
                                                    :options="$schools->pluck('name', 'id')->all()"
                                                    size="lg"
                                                />
                                            </div>
                                        @endif
                                        <div>
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Kategori *</label>
                                            <x-ui.dropdown-select
                                                name="category"
                                                :value="$article->category"
                                                :options="\App\Models\News::categoryLabels()"
                                                size="lg"
                                            />
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Judul Berita *</label>
                                            <input type="text" name="title" required value="{{ $article->title }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Ringkasan Singkat *</label>
                                            <input type="text" name="summary" required maxlength="500" value="{{ $article->summary }}" class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Ganti Thumbnail (Opsional)</label>
                                            <input type="file" name="thumbnail" accept="image/*" class="text-xs text-[#64748b] file:mr-2 file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:font-semibold file:text-[#0f172a]">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-[#0f172a] mb-1">Isi Lengkap Berita *</label>
                                            <textarea name="content" rows="4" required class="w-full border border-slate-300 bg-white px-3 py-2 text-sm">{{ $article->content }}</textarea>
                                        </div>
                                        <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                                            <label class="flex items-center gap-2 text-xs text-[#64748b] cursor-pointer">
                                                <input type="checkbox" name="is_published" value="1" @checked($article->is_published) class="border-slate-300 text-[#0084f4]">
                                                <span>Publikasikan di halaman Berita</span>
                                            </label>
                                            <div class="flex items-center gap-2">
                                                <button type="button" @click="editingId = null" class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#64748b] hover:text-[#0f172a] cursor-pointer">Batal</button>
                                                <button type="submit" class="bg-[#0f172a] hover:bg-[#0084f4] text-white px-4 py-2 text-xs font-semibold transition cursor-pointer">Simpan Perubahan</button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-xs text-[#64748b]">Belum ada berita.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($articles->hasPages())
            <div class="p-4 border-t border-slate-200 bg-[#fafbfc]">{{ $articles->links() }}</div>
        @endif
    </div>
</div>
@endsection
