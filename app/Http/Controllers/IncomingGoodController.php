<?php

namespace App\Http\Controllers;

use App\Actions\ExportIncomingGoods;
use App\Actions\SaveIncomingGood;
use App\Http\Requests\IncomingGoodFilterRequest;
use App\Http\Requests\IncomingGoodRequest;
use App\Models\Category;
use App\Models\IncomingGood;
use App\Models\IncomingGoodItem;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncomingGoodController extends Controller
{
    /**
     * Display a filtered, paginated list of incoming goods.
     */
    public function index(IncomingGoodFilterRequest $request): Response
    {
        $user = $request->user();
        $filters = $request->filters();

        $incomingGoods = IncomingGood::query()
            ->visibleTo($user)
            ->with(['operator:id,name', 'subCategory.category', 'items'])
            ->withSum('items as grand_total', 'total')
            ->filter($filters)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (IncomingGood $incomingGood): array => $this->listItem($incomingGood, $user));

        return Inertia::render('incoming-goods/index', [
            'incomingGoods' => $incomingGoods,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(['id', 'code', 'name']),
            'subCategories' => SubCategory::query()->orderBy('name')->get(['id', 'category_id', 'name', 'price_limit']),
            'years' => $this->availableYears($user),
        ]);
    }

    /**
     * Download the filtered incoming goods as an Excel file.
     */
    public function export(IncomingGoodFilterRequest $request, ExportIncomingGoods $exportIncomingGoods): BinaryFileResponse
    {
        $query = IncomingGood::query()
            ->visibleTo($request->user())
            ->with(['operator:id,name', 'subCategory', 'items'])
            ->withSum('items as grand_total', 'total')
            ->filter($request->filters());

        return response()
            ->download($exportIncomingGoods->handle($query), 'barang-masuk-'.now()->format('Ymd-His').'.xlsx')
            ->deleteFileAfterSend();
    }

    /**
     * Show the printable incoming goods letter.
     */
    public function print(IncomingGood $incomingGood): View
    {
        Gate::authorize('view', $incomingGood);

        $incomingGood->load(['operator', 'subCategory.category', 'items']);

        return view('incoming-goods.print', [
            'incomingGood' => $incomingGood,
            'grandTotal' => $incomingGood->items->sum('total'),
        ]);
    }

    /**
     * Show the form for creating incoming goods.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('incoming-goods/form', [
            ...$this->formOptions($request->user()),
            'incomingGood' => null,
        ]);
    }

    /**
     * Store newly created incoming goods.
     */
    public function store(IncomingGoodRequest $request, SaveIncomingGood $saveIncomingGood): RedirectResponse
    {
        $saveIncomingGood->handle(new IncomingGood, $request->incomingGoodData(), $request->file('attachment'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data barang masuk berhasil disimpan.']);

        return to_route('incoming-goods.index');
    }

    /**
     * Show the form for editing the given incoming goods.
     */
    public function edit(Request $request, IncomingGood $incomingGood): Response
    {
        Gate::authorize('update', $incomingGood);

        $incomingGood->load(['subCategory', 'items']);

        return Inertia::render('incoming-goods/form', [
            ...$this->formOptions($request->user(), $incomingGood),
            'incomingGood' => [
                'id' => $incomingGood->id,
                'operator_id' => $incomingGood->operator_id,
                'category_id' => $incomingGood->subCategory->category_id,
                'sub_category_id' => $incomingGood->sub_category_id,
                'origin' => $incomingGood->origin,
                'letter_number' => $incomingGood->letter_number,
                'attachment_name' => $incomingGood->attachment_name,
                'items' => $incomingGood->items->map(fn (IncomingGoodItem $item): array => [
                    'name' => $item->name,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'expired_at' => $item->expired_at?->toDateString(),
                ]),
            ],
        ]);
    }

    /**
     * Update the given incoming goods.
     */
    public function update(IncomingGoodRequest $request, IncomingGood $incomingGood, SaveIncomingGood $saveIncomingGood): RedirectResponse
    {
        $saveIncomingGood->handle($incomingGood, $request->incomingGoodData(), $request->file('attachment'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data barang masuk berhasil diperbarui.']);

        return to_route('incoming-goods.index');
    }

    /**
     * Delete the given incoming goods and their attachment.
     */
    public function destroy(IncomingGood $incomingGood): RedirectResponse
    {
        Gate::authorize('delete', $incomingGood);

        $attachmentPath = $incomingGood->attachment_path;

        $incomingGood->delete();

        if ($attachmentPath) {
            Storage::disk('local')->delete($attachmentPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data barang masuk berhasil dihapus.']);

        return back();
    }

    /**
     * Toggle the verification status of the given incoming goods.
     */
    public function toggleVerification(IncomingGood $incomingGood): RedirectResponse
    {
        Gate::authorize('verify', $incomingGood);

        $incomingGood->update(['is_verified' => ! $incomingGood->is_verified]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $incomingGood->is_verified ? 'Data barang masuk telah diverifikasi.' : 'Verifikasi data barang masuk dibatalkan.',
        ]);

        return back();
    }

    /**
     * Download the attachment of the given incoming goods.
     */
    public function attachment(IncomingGood $incomingGood): StreamedResponse
    {
        Gate::authorize('view', $incomingGood);

        abort_unless($incomingGood->attachment_path && Storage::disk('local')->exists($incomingGood->attachment_path), 404);

        return Storage::disk('local')->download($incomingGood->attachment_path, $incomingGood->attachment_name);
    }

    /**
     * Shape a record for the list table.
     *
     * @return array<string, mixed>
     */
    private function listItem(IncomingGood $incomingGood, User $user): array
    {
        return [
            'id' => $incomingGood->id,
            'created_at' => $incomingGood->created_at?->format('d/m/y H:i:s'),
            'origin' => $incomingGood->origin,
            'letter_number' => $incomingGood->letter_number,
            'operator' => $incomingGood->operator->name,
            'category' => $incomingGood->subCategory->category->name,
            'sub_category' => $incomingGood->subCategory->name,
            'has_attachment' => $incomingGood->attachment_path !== null,
            'is_verified' => $incomingGood->is_verified,
            'grand_total' => (int) $incomingGood->grand_total,
            'items' => $incomingGood->items->map(fn (IncomingGoodItem $item): array => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'price' => $item->price,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'total' => $item->total,
            ]),
            'can' => [
                'update' => $user->can('update', $incomingGood),
                'delete' => $user->can('delete', $incomingGood),
                'verify' => $user->can('verify', $incomingGood),
            ],
        ];
    }

    /**
     * Get every year that has incoming goods visible to the user, newest first.
     *
     * @return list<int>
     */
    private function availableYears(User $user): array
    {
        $range = IncomingGood::query()
            ->visibleTo($user)
            ->toBase()
            ->selectRaw('MIN(created_at) as first_date, MAX(created_at) as last_date')
            ->first();

        if (! $range?->first_date) {
            return [now()->year];
        }

        return range(Carbon::parse($range->last_date)->year, Carbon::parse($range->first_date)->year);
    }

    /**
     * Get the select options used by the incoming goods form.
     *
     * @return array<string, mixed>
     */
    private function formOptions(User $user, ?IncomingGood $incomingGood = null): array
    {
        $operators = $user->isAdmin()
            ? User::query()
                ->operators()
                ->where(fn ($query) => $query
                    ->where('is_locked', false)
                    ->when($incomingGood, fn ($query) => $query->orWhere('id', $incomingGood?->operator_id)))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect([$user->only(['id', 'name'])]);

        return [
            'operators' => $operators,
            'categories' => Category::query()->orderBy('name')->get(['id', 'code', 'name']),
            'subCategories' => SubCategory::query()->orderBy('name')->get(['id', 'category_id', 'name', 'price_limit']),
        ];
    }
}
