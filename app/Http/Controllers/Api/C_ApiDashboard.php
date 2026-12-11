<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class C_ApiDashboard extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $receiptQuery = M_SjHrcReceipt::query();
        if ($user->hasRoleType(M_Role::TYPE_VENDOR)) {
            $receiptQuery->where('created_by', $user->getKey());
        }

        $totalReceipts = (clone $receiptQuery)->count();
        $todayReceipts = (clone $receiptQuery)->whereDate('arrival_date', today())->count();
        $totalImages = M_SjHrcReceiptImage::whereIn('receipt_id', (clone $receiptQuery)->select('id'))->count();

        $recentReceipts = (clone $receiptQuery)->with(['supplier:id,company_name', 'creator:id,name'])
            ->withCount('images')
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
                'images_count' => $r->images_count,
                'created_at' => $r->created_at?->toIso8601String(),
            ]);

        $chartDaily = collect(range(6, 0))->map(function (int $daysAgo) use ($receiptQuery): array {
            $date = now()->subDays($daysAgo);
            return [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('d/m'),
                'count' => (clone $receiptQuery)->whereDate('arrival_date', $date->toDateString())->count(),
            ];
        })->values();

        return response()->json([
            'stats' => [
                'total_receipts' => $totalReceipts,
                'today_receipts' => $todayReceipts,
                'total_images' => $totalImages,
            ],
            'chart_daily' => $chartDaily,
            'recent_receipts' => $recentReceipts,
        ]);
    }
}
