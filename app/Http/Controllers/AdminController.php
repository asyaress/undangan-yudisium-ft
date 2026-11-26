<?php

namespace App\Http\Controllers;

use App\Models\InvitationCategory;
use App\Models\InvitationRecipient;
use App\Models\YudisiumParticipant;
use App\Models\YudisiumPeriod;
use App\Support\AdminContext;
use App\Support\AdminDashboardCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $period = YudisiumPeriod::query()->find($request->integer('period_id'))
            ?? YudisiumPeriod::where('is_active', true)->latest('updated_at')->first();

        if (! $period) {
            return view('admin.dashboard', ['period' => null]);
        }

        $students = AdminDashboardCache::participantStats($period->id);
        $guestRow = InvitationRecipient::query()
            ->where('period_id', $period->id)
            ->toBase()
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN rsvp_status = 'attending' THEN 1 ELSE 0 END) as attending, SUM(CASE WHEN rsvp_status IN ('declined', 'represented') THEN 1 ELSE 0 END) as other")
            ->first();
        $guests = [
            'total' => (int) ($guestRow->total ?? 0),
            'attending' => (int) ($guestRow->attending ?? 0),
            'other' => (int) ($guestRow->other ?? 0),
        ];

        $categories = InvitationCategory::query()
            ->where('period_id', $period->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $studentCategory = $categories->first(fn (InvitationCategory $category) => $category->usesNimAccess());
        $guestCategories = $categories->filter(fn (InvitationCategory $category) => $category->usesRecipientDataAccess())->values();
        $firstGuestCategory = $guestCategories->first();

        $editUrl = route('admin.events.edit', $period);
        $checklist = [
            [
                'title' => 'Info acara',
                'text' => 'Tanggal, lokasi, dan penanda tangan undangan.',
                'done' => $period->event_date && $period->location && $period->signer_name,
                'url' => $editUrl,
                'cta' => 'Lengkapi info',
            ],
            [
                'title' => 'Kategori & teks undangan',
                'text' => $categories->count().' kategori · teks pembuka dan penutup tiap kategori.',
                'done' => $categories->isNotEmpty(),
                'url' => route('admin.categories.index'),
                'cta' => 'Atur kategori',
            ],
            [
                'title' => 'Data mahasiswa',
                'text' => number_format($students['total']).' yudisiawan terdaftar.',
                'done' => $students['total'] > 0,
                'url' => route('admin.participants.index', $students['total'] > 0 ? [] : ['tab' => 'import']),
                'cta' => $students['total'] > 0 ? 'Lihat data' : 'Import Excel',
            ],
            [
                'title' => 'Daftar tamu undangan',
                'text' => number_format($guests['total']).' tamu di '.$guestCategories->count().' kategori.',
                'done' => $guests['total'] > 0,
                'url' => $firstGuestCategory
                    ? route('admin.recipients.index', ['categorySlug' => $firstGuestCategory->slug])
                    : route('admin.categories.index'),
                'cta' => $guests['total'] > 0 ? 'Lihat tamu' : 'Tambah tamu',
            ],
            [
                'title' => 'Batas konfirmasi & jadwal check-in',
                'text' => $period->rsvp_deadline
                    ? 'Konfirmasi ditutup '.$period->rsvp_deadline->copy()->locale('id')->translatedFormat('d M Y H:i').'.'
                    : 'Batas konfirmasi dan jam buka check-in.',
                'done' => $period->rsvp_deadline && $period->checkin_opens_at,
                'url' => $editUrl.'#jadwal',
                'cta' => 'Atur jadwal',
            ],
            [
                'title' => 'Event aktif & dipublikasikan',
                'text' => 'Undangan bisa dibuka tamu dari halaman publik.',
                'done' => $period->is_active && $period->is_published,
                'url' => $editUrl.'#status',
                'cta' => 'Atur status',
            ],
        ];

        return view('admin.dashboard', [
            'period' => $period,
            'students' => $students,
            'guests' => $guests,
            'checklist' => $checklist,
            'guestCategories' => $guestCategories,
            'studentInvitationUrl' => $studentCategory
                ? route('home', ['event' => $period->slug, 'to' => $studentCategory->slug])
                : null,
        ]);
    }

    public function switchPeriod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period_id' => ['required', 'integer', 'exists:yudisium_periods,id'],
            'redirect' => ['nullable', 'string', 'max:2000'],
        ]);

        AdminContext::remember((int) $data['period_id']);

        $target = (string) ($data['redirect'] ?? '');
        $path = parse_url($target, PHP_URL_PATH) ?: '';

        // Halaman yang terikat ke satu event/data (edit) dikembalikan ke daftar.
        if ($path === '' || ! str_starts_with($target, url('/')) || preg_match('#/(edit|create)$#', $path)) {
            return redirect()->route('admin.dashboard');
        }

        // Kategori tamu yang sama belum tentu ada di event lain.
        if (preg_match('#/admin/recipients/([^/]+)$#', $path, $matches)) {
            $exists = InvitationCategory::query()
                ->where('period_id', (int) $data['period_id'])
                ->where('slug', urldecode($matches[1]))
                ->exists();

            if (! $exists) {
                return redirect()->route('admin.dashboard');
            }
        }

        $query = [];
        parse_str((string) parse_url($target, PHP_URL_QUERY), $query);
        unset($query['period_id'], $query['page']);

        return redirect()->to(url($path).($query ? '?'.http_build_query($query) : ''));
    }

    public function categories(Request $request): View
    {
        $periods = YudisiumPeriod::query()
            ->orderByDesc('event_year')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();
        $selectedPeriodId = $request->integer('period_id')
            ?: $periods->firstWhere('is_active', true)?->id
            ?: $periods->first()?->id;

        return view('admin.categories.index', [
            'periods' => $periods,
            'selectedPeriodId' => $selectedPeriodId,
            'selectedPeriod' => $periods->firstWhere('id', $selectedPeriodId),
            'categories' => InvitationCategory::query()
                ->when($selectedPeriodId, fn ($query) => $query->where('period_id', $selectedPeriodId))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function createCategory(Request $request): View
    {
        $periods = $this->categoryPeriods();
        $selectedPeriodId = $request->integer('period_id')
            ?: $periods->firstWhere('is_active', true)?->id
            ?: $periods->first()?->id;
        $selectedPeriod = $periods->firstWhere('id', $selectedPeriodId);
        $category = new InvitationCategory([
            'period_id' => $selectedPeriod?->id,
            'recipient_label' => 'Tamu Undangan',
            'cover_text' => $this->defaultCoverText($selectedPeriod),
            'invitation_text' => 'Dengan hormat, kami mengundang Bapak/Ibu/Saudara(i) untuk menghadiri acara Yudisium Fakultas Teknik Universitas Mulawarman.',
            'closing_text' => 'Atas kehadiran Bapak/Ibu/Saudara(i), kami ucapkan terima kasih.',
            'sort_order' => $this->nextCategorySortOrder($selectedPeriod?->id),
            'access_mode' => InvitationCategory::ACCESS_PRIVATE,
            'rsvp_enabled' => true,
        ]);

        return view('admin.categories.form', [
            'category' => $category,
            'periods' => $periods,
            'selectedPeriod' => $selectedPeriod,
            'mode' => 'create',
            'formAction' => route('admin.categories.store'),
            'method' => 'POST',
        ]);
    }

    public function editCategory(InvitationCategory $category): View
    {
        $periods = $this->categoryPeriods();

        return view('admin.categories.form', [
            'category' => $category,
            'periods' => $periods,
            'selectedPeriod' => $periods->firstWhere('id', $category->period_id),
            'mode' => 'edit',
            'formAction' => route('admin.categories.update', $category),
            'method' => 'PUT',
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validateCategoryData($request);
        $data['sort_order'] = $this->nextCategorySortOrder((int) $data['period_id']);
        $category = InvitationCategory::create($data);

        if ($request->expectsJson()) {
            return response()->json($this->categoryPayload($category, 'Kategori tersimpan otomatis.'), 201);
        }

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('success', 'Kategori ditambahkan.');
    }

    public function updateCategory(Request $request, InvitationCategory $category): RedirectResponse|JsonResponse
    {
        $data = $this->validateCategoryData($request, $category);
        $data['sort_order'] = $category->sort_order ?: $this->nextCategorySortOrder((int) $data['period_id']);

        $category->update($data);

        if ($request->expectsJson()) {
            return response()->json($this->categoryPayload($category, 'Perubahan kategori tersimpan otomatis.'));
        }

        return redirect()
            ->route('admin.categories.edit', $category)
            ->with('success', 'Kategori diperbarui.');
    }

    private function validateCategoryData(Request $request, ?InvitationCategory $category = null): array
    {
        $data = $request->validate([
            'period_id' => ['required', 'integer', 'exists:yudisium_periods,id'],
            'title' => ['required', 'string', 'max:255'],
            'recipient_label' => ['required', 'string', 'max:255'],
            'cover_text' => ['required', 'string'],
            'invitation_text' => ['required', 'string'],
            'closing_text' => ['nullable', 'string'],
            'access_mode' => ['required', 'in:nim,private,nip,name,public'],
            'rsvp_enabled' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = $category && $category->title === $data['title']
            ? $category->slug
            : $this->uniqueCategorySlug($data['title'], (int) $data['period_id'], $category?->id);
        $data['rsvp_enabled'] = $request->boolean('rsvp_enabled');

        return $data;
    }

    private function uniqueCategorySlug(string $title, int $periodId, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'kategori';
        $slug = $base;
        $suffix = 1;

        while (
            InvitationCategory::query()
                ->where('period_id', $periodId)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function categoryPayload(InvitationCategory $category, string $message): array
    {
        $period = $category->period;
        $invitationUrl = route('home', ['event' => $period?->slug, 'to' => $category->slug]);

        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'sort_order' => $category->sort_order,
            'message' => $message,
            'edit_url' => route('admin.categories.edit', $category),
            'update_url' => route('admin.categories.update', $category),
            'invitation_url' => $invitationUrl,
            'display_url' => $invitationUrl.($category->usesPrivateAccess() ? '&ref=TOKEN_UNIK' : ''),
        ];
    }

    private function categoryPeriods()
    {
        return YudisiumPeriod::query()
            ->orderByDesc('event_year')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();
    }

    private function nextCategorySortOrder(?int $periodId): int
    {
        if (! $periodId) {
            return 1;
        }

        return ((int) InvitationCategory::query()
            ->where('period_id', $periodId)
            ->max('sort_order')) + 1;
    }

    private function defaultCoverText(?YudisiumPeriod $period): string
    {
        if (! $period) {
            return 'Dengan hormat, Fakultas Teknik Universitas Mulawarman mengundang kehadiran Bapak/Ibu/Saudara(i) pada prosesi yudisium.';
        }

        $segments = array_filter([
            $period->cohort_label,
            $period->period_label,
            $period->event_year ? 'Tahun '.$period->event_year : null,
        ]);

        $prefix = $segments ? implode(' ', $segments).'. ' : '';

        return $prefix.'Dengan hormat, Fakultas Teknik Universitas Mulawarman mengundang kehadiran Bapak/Ibu/Saudara(i) pada prosesi yudisium.';
    }
}
