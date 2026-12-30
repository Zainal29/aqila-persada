<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\StudentReport;
use App\Models\User;
use App\Services\ReportQrService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ReportVerificationController extends Controller
{
    public function verify(string $token): Response
    {
        $report = StudentReport::query()
            ->with(['student', 'order'])
            ->where('qr_token', $token)
            ->first();

        if (! $report instanceof StudentReport) {
            abort(404);
        }

        $student = $report->student;
        $order = $report->order;

        return response()->view('reports.verify', [
            'report' => $report,
            'studentName' => $student instanceof User ? $student->name : '-',
            'gradeLevel' => $order instanceof Order ? $order->grade_level : '-',
            'orderStatus' => $order instanceof Order ? $order->status : '-',
            'issuedAt' => $report->issued_at,
        ], 200, [
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function downloadQr(StudentReport $report, ReportQrService $qrService): Response
    {
        Gate::authorize('view', $report);

        $svg = $qrService->svg($report, 320);
        $filename = 'rapor-qr-'.$report->id.'.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
