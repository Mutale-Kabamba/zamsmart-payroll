<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwap;
use App\Services\AttendanceService;
use App\Services\RosterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/** Employee side of attendance: clock in / out with location, and shift swaps. */
class PortalAttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance, private readonly RosterService $roster) {}

    public function clockIn(Request $request): JsonResponse|RedirectResponse
    {
        return $this->punch($request, 'in');
    }

    public function clockOut(Request $request): JsonResponse|RedirectResponse
    {
        return $this->punch($request, 'out');
    }

    public function requestSwap(Request $request): RedirectResponse
    {
        $employee = $this->employee();
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'],
            'colleague_id' => ['required', 'integer'],
            'colleague_assignment_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $mine = ShiftAssignment::findOrFail($data['assignment_id']);
        $colleague = Employee::findOrFail($data['colleague_id']);
        $theirs = isset($data['colleague_assignment_id']) ? ShiftAssignment::findOrFail($data['colleague_assignment_id']) : null;

        try {
            $this->roster->requestSwap($employee, $mine, $colleague, $theirs, $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['swap' => $e->getMessage()]);
        }

        return back()->with('success', 'Swap request sent. Your colleague agrees first, then HR approves.');
    }

    public function respondSwap(Request $request, ShiftSwap $swap): RedirectResponse
    {
        $request->validate(['accept' => ['required', 'boolean']]);

        try {
            $this->roster->respond($swap, $this->employee(), $request->boolean('accept'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['swap' => $e->getMessage()]);
        }

        return back()->with('success', $request->boolean('accept') ? 'Thanks. HR will confirm the swap.' : 'Swap declined.');
    }

    private function punch(Request $request, string $direction): JsonResponse|RedirectResponse
    {
        $employee = $this->employee();
        $location = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'client_time' => ['nullable', 'date'],
        ]);

        try {
            $at = $this->attendance->offlineTime($location['client_time'] ?? null);
            unset($location['client_time']);
            $record = $direction === 'in'
                ? $this->attendance->clockIn($employee, $location, $at)
                : $this->attendance->clockOut($employee, $location, $at);
        } catch (RuntimeException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withErrors(['attendance' => $e->getMessage()]);
        }

        $within = $direction === 'in' ? $record->in_within_geofence : $record->out_within_geofence;
        $time = AttendanceService::local($direction === 'in' ? $record->clock_in_at : $record->clock_out_at)->format('H:i');
        $message = ($direction === 'in' ? 'Clocked in at ' : 'Clocked out at ').$time.'.'
            .($at ? ' Sent after you were offline, so HR will check it.' : '')
            .($within === false ? (isset($location['latitude'], $location['longitude'])
                ? ' You seem to be away from your work site, so HR will check this entry.'
                : ' Your location was not shared, so HR will check this entry.') : '')
            .($direction === 'out' && $record->hours_worked !== null ? ' '.number_format($record->hours_worked, 2).' hours today.' : '');

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'within_geofence' => $within])
            : back()->with('success', $message);
    }

    private function employee(): Employee
    {
        $employee = Auth::user()->employee;
        abort_unless($employee && $employee->status === 'active', 403);

        return $employee;
    }
}
