<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_SjHrcReceiptItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class C_ApiDashboard extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $totalReceipts = M_SjHrcReceipt::count();
        $todayReceipts = M_SjHrcReceipt::whereDate('arrival_date', today())->count();
        $totalItems = M_SjHrcReceiptItem::count();
        $totalImages = M_SjHrcReceiptImage::count();

        $recentReceipts = M_SjHrcReceipt::with(['supplier:id,company_name', 'creator:id,name'])
            ->withCount(['items', 'images'])
            ->latest('arrival_date')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(static fn (M_SjHrcReceipt $r): array => [
                'id' => $r->id,
                'document_number' => $r->document_number,
                'arrival_date' => $r->arrival_date?->format('Y-m-d'),
                'supplier_name' => $r->supplier?->company_name,
                'creator_name' => $r->creator?->name,
                'items_count' => $r->items_count,
                'images_count' => $r->images_count,
            ]);

        $chartDaily = collect(range(6, 0))->map(function (int $daysAgo): array {
            $date = now()->subDays($daysAgo);
            return [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('d/m'),
                'count' => M_SjHrcReceipt::whereDate('arrival_date', $date->toDateString())->count(),
            ];
        })->values();

        return response()->json([
            'stats' => [
                'total_receipts' => $totalReceipts,
                'today_receipts' => $todayReceipts,
                'total_items' => $totalItems,
                'total_images' => $totalImages,
            ],
            'chart_daily' => $chartDaily,
            'recent_receipts' => $recentReceipts,
        ]);
    }
}
