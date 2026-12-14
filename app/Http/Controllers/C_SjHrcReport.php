<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexSjHrcReportRequest;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_Supplier;
use App\Models\M_User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class C_SjHrcReport extends Controller
{
    public function index(IndexSjHrcReportRequest $request): View
    {
        $filters = $request->validated();
        $suppliers = M_Supplier::orderBy('company_name')->get();
        $receipts = $this->filteredReceiptQuery($filters)
            ->with(['supplier', 'creator', 'images'])
            ->latest('arrival_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view($this->viewName('V_report'), compact('filters', 'receipts', 'suppliers'));
    }

    public function show(M_SjHrcReceipt $receipt): View
    {
        $this->authorizeVendorReceipt($receipt);
        $receipt->load(['supplier', 'creator', 'images']);

        return view($this->viewName('V_report_show'), compact('receipt'));
    }

    public function image(M_SjHrcReceipt $receipt, M_SjHrcReceiptImage $image)
    {
        $this->authorizeVendorReceipt($receipt);
        abort_unless($image->receipt_id === $receipt->id, 404);
        abort_unless($image->fileExists(), 404);

        return response()->file($image->resolveFullPath(), [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline; filename="'.basename($image->path).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function filteredReceiptQuery(array $filters): Builder
    {
        $query = M_SjHrcReceipt::query();
        $this->applyHeaderFilters($query, $filters);

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $this->applyReceiptSearch($searchQuery, $search);
            });
        }

        return $query;
    }

    private function applyReceiptSearch(Builder $query, string $search): void
    {
        $query
            ->where('document_number', 'like', "%{$search}%")
            ->orWhere('arrival_date', 'like', "%{$search}%")
            ->orWhereHas('supplier', fn (Builder $supplierQuery) => $supplierQuery
                ->where('company_name', 'like', "%{$search}%"))
            ->orWhereHas('creator', fn (Builder $creatorQuery) => $creatorQuery
                ->where('name', 'like', "%{$search}%"));
    }

    private function applyHeaderFilters(Builder $query, array $filters): void
    {
        $user = auth()->user();
        if ($user instanceof M_User && $user->hasRoleType(M_Role::TYPE_VENDOR)) {
            $query->where('created_by', $user->getKey());
        }

        if (isset($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (isset($filters['arrival_from'])) {
            $query->whereDate('arrival_date', '>=', $filters['arrival_from']);
        }

        if (isset($filters['arrival_to'])) {
            $query->whereDate('arrival_date', '<=', $filters['arrival_to']);
        }
    }

    private function viewName(string $view): string
    {
        $user = auth()->user();
        $folder = $user instanceof M_User && $user->hasRoleType(M_Role::TYPE_VENDOR)
            ? 'vendor'
            : 'admin';

        return "{$folder}.sj-hrc.{$view}";
    }

    private function authorizeVendorReceipt(M_SjHrcReceipt $receipt): void
    {
        $user = auth()->user();
        abort_unless(
            ! ($user instanceof M_User && $user->hasRoleType(M_Role::TYPE_VENDOR))
                || (int) $receipt->created_by === (int) $user->getKey(),
            404
        );
    }
}
