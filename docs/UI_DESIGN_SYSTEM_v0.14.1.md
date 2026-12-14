## Extension v0.14.2
Navigation taxonomy uses native group registration, stable keys and locale-deferred label closures. Each registered item has an appropriate outline Heroicon and explicit local order; no group-level icon that hides the item icons. No handcrafted URL or override of access checks. Semantic icon affixes are limited to appropriate TextInput/Select and Blade native wrappers; preserve field label, validation, state, and callback. Prefer icon + localized text (not unlabeled icon-only). Section headings use medium primary icons; status colors remain semantic. Form members/invitation two columns on desktop only. See v0.14.2 release notes, including 24 UAT and preview fixture.

# INSPECTRA Enterprise Design System — v0.14.1

## Prinsip
Utamakan pekerjaan operator: status inspeksi, aset, temuan, tindak lanjut, informasi paket yang benar. Hierarki jelas, teks mudah dipindai, satu tombol utama per tindakan yang sudah tersedia, pengelompokan natural, density sesuai preferensi. Filament 5 + Tailwind + Blade/Livewire tetap menjadi fondasi. Modern B2B industrial safety, bukan klon template pihak lain.

## Palet dan token
| Tujuan | Light | Dark |
|---|---|---|
| Canvas | #F1F5F9 | #0F172A |
| Surface | #FFFFFF | #182235 |
| Surface sekunder | #F8FAFC | #202D42 |
| Teks utama | #0F172A | #F1F5F9 |
| Teks sekunder | #475569 | #CBD5E1 |
| Garis | #DCE3EC | #34445B |
| Fokus keyboard | #2563EB | #93C5FD |

Primary **existing theme/tenant branding**, bukan warna yang dipaksa: corporate #1D4ED8, minimalist #0F766E, professional #4338CA, compact #334155; tenant custom tetap berasal dari backend yang tervalidasi. Gunakan semantic status Filament yang sudah ada, jangan mengubah warna sukses/gagal agar seragam. Status tidak boleh mengandalkan warna saja. Font mengikuti panel yang ada; public auth memakai system UI font tanpa network. Radius, padding dan spacing mengambil `--inspectra-radius`, `--inspectra-spacing`, `--inspectra-row-padding`, `--inspectra-control-padding`. Tidak mengganti ThemeRegistry.
 
## Penerapan
- `backend/resources/css/filament/inspectra.css` tetap Vite entrypoint, import design-tokens lalu enterprise-ui.
- `backend/resources/css/inspectra/enterprise-ui.css`: CSS screen-only, scoped body marker. Header/title, sidebar, kartu/filter, table, native inputs/buttons, simple-auth surfaces. No custom JS, no global visibility or interactivity override. Existing topbar uses theme accent and dropdown contrast; no native popover layout override.
- `inspectra-data-table`: hanya custom table yang sudah ada; header kontras, padding density, row boundary, tabular numbers. Existing `overflow-x-auto` tetap.
- `inspectra-action-form`: grouping form yang sudah ada tanpa reordering fields. `inspectra-empty-state`: existing shared empty message, tidak mengganti conditions.
- `backend/public/inspectra/public-ui.css`: khusus halaman registrasi, resend, undangan. Local CSS, light/dark dari OS, error/success text, focus ring, native form submit; no JS tambahan, no external font/image.
- Native Filament Resource, tabel, modal, dropdown, dan validation menikmati styling bersama. Tidak mengubah urutan menu atau data metric; tidak menambah nav shortcut yang melampaui role.
- `@media screen` melindungi print dari CSS baru. QR, PDF, dan export content tidak disentuh. Tetap uji output nyata.
 
## Preview
Buka [v0.14.1-preview.html](ui/v0.14.1-preview.html) setelah ZIP diekstrak, dari struktur folder root yang sama. Preview menggunakan CSS desain aktual dan markup fixture untuk mensimulasikan shell Filament; angka/menu/chart di preview hanya contoh komposisi, **tidak ditambahkan ke aplikasi**. Tambah `?mode=dark` pada URL file untuk preview dark, sempitkan jendela untuk mobile. Tidak ada backend, autentikasi, atau action di mockup. UI aktual mengikuti resource dan pengaturan user, bukan screenshot tetap.

## Standar perubahan selanjutnya
1. Gunakan existing Filament/resource, label terjemahan EN/ID, shared tokens; CSS class baru spesifik fitur bila perlu.
2. Jangan hapus/permutasi action, field, wire:model, wire:click, CSRF, rules, policy, commercial guard atau locale string saat redesign.
3. Jangan gunakan fixed container yang memotong dropdown/modal, `!important` global, hide action demi layout, custom JS yang mengambil alih Livewire, link eksternal tanpa kebutuhan, atau CSS yang menyembunyikan validasi.
4. Uji sidebar/top, light/dark/system, empat tema, tiga density, mobile/desktop, long labels, keyboard, forced colors/reduced motion; gunakan scrollbar table yang native.
5. Desain harus mengikuti data aktual, no fake KPI, no hardcoded status, no bypass RBAC. Maintain audit integrity, Blade cache, Vite compile dan automated regression sebelum tag.
6. Gunakan fixture visual hanya untuk desain, tambahkan screenshot browser real ke catatan UAT ketika sudah dijalankan. Simpan setiap release UI sebagai commit terisolasi agar bisa revert tanpa rollback DB.

Lihat [release notes](releases/v0.14.1.md) untuk panduan instalasi, 32 UAT, target tes dan commit.
