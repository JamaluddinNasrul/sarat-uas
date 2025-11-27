<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\UserShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Attendance::with(['user', 'shift']);

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('check_in', [$request->start_date, $request->end_date]);
        }

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter today
        if ($request->has('today') && $request->today) {
            $query->whereDate('check_in', today());
        }

        $attendances = $query->orderBy('check_in', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($attendances);
    }

    public function checkIn(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'location' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if already checked in today
        $existingAttendance = Attendance::where('user_id', $request->user_id)
            ->whereDate('check_in', today())
            ->whereNull('check_out')
            ->first();

        if ($existingAttendance) {
            return response()->json([
                'message' => 'Already checked in today'
            ], 422);
        }

        // Get user's shift for today
        $userShift = UserShift::where('user_id', $request->user_id)
            ->where('date', today())
            ->where('is_active', true)
            ->with('shift')
            ->first();

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('attendance/check-in', 'public');
        }

        $attendance = Attendance::create([
            'user_id' => $request->user_id,
            'shift_id' => $userShift ? $userShift->shift_id : null,
            'check_in' => now(),
            'check_in_location' => $request->location,
            'check_in_photo' => $photoPath,
            'notes' => $request->notes,
            'status' => 'on-duty',
        ]);

        // Calculate late duration
        if ($userShift) {
            $lateDuration = $attendance->calculateLateDuration();
            $attendance->late_duration = $lateDuration;
            
            if ($lateDuration > 0) {
                $attendance->status = 'late';
            } else {
                $attendance->status = 'present';
            }
            
            $attendance->save();
        }

        return response()->json([
            'message' => 'Check-in successful',
            'data' => $attendance->load(['user', 'shift'])
        ], 201);
    }

    public function checkOut(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'location' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $attendance = Attendance::findOrFail($id);

        if ($attendance->check_out) {
            return response()->json([
                'message' => 'Already checked out'
            ], 422);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('attendance/check-out', 'public');
        }

        $attendance->check_out = now();
        $attendance->check_out_location = $request->location;
        $attendance->check_out_photo = $photoPath;
        
        // Calculate durations
        $attendance->work_duration = $attendance->calculateWorkDuration();
        $attendance->overtime_duration = $attendance->calculateOvertimeDuration();
        
        if ($attendance->status !== 'late') {
            $attendance->status = 'present';
        }

        if ($request->notes) {
            $attendance->notes = ($attendance->notes ? $attendance->notes . ' | ' : '') . $request->notes;
        }

        $attendance->save();

        return response()->json([
            'message' => 'Check-out successful',
            'data' => $attendance->load(['user', 'shift'])
        ]);
    }

    public function show($id)
    {
        $attendance = Attendance::with(['user', 'shift'])->findOrFail($id);
        return response()->json($attendance);
    }

    public function myAttendance(Request $request)
    {
        $userId = $request->user()->id;
        
        $query = Attendance::where('user_id', $userId)
            ->with('shift');

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('check_in', [$request->start_date, $request->end_date]);
        } else {
            // Default to current month
            $query->whereMonth('check_in', now()->month)
                  ->whereYear('check_in', now()->year);
        }

        $attendances = $query->orderBy('check_in', 'desc')->get();

        // Calculate statistics
        $totalPresent = $attendances->whereIn('status', ['present', 'late'])->count();
        $totalLate = $attendances->where('status', 'late')->count();
        $totalWorkHours = $attendances->sum('work_duration') / 60;
        $totalOvertime = $attendances->sum('overtime_duration') / 60;

        return response()->json([
            'attendances' => $attendances,
            'statistics' => [
                'total_present' => $totalPresent,
                'total_late' => $totalLate,
                'total_work_hours' => round($totalWorkHours, 2),
                'total_overtime' => round($totalOvertime, 2),
            ]
        ]);
    }

    public function todayAttendance()
    {
        $attendances = Attendance::with(['user', 'shift'])
            ->whereDate('check_in', today())
            ->get();

        $stats = [
            'total' => $attendances->count(),
            'on_duty' => $attendances->whereNull('check_out')->count(),
            'completed' => $attendances->whereNotNull('check_out')->count(),
            'late' => $attendances->where('status', 'late')->count(),
        ];

        return response()->json([
            'attendances' => $attendances,
            'statistics' => $stats
        ]);
    }

    public function attendanceReport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $query = Attendance::with(['user', 'shift'])
            ->whereBetween('check_in', [$request->start_date, $request->end_date]);

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $attendances = $query->get();

        $report = [
            'period' => [
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
            ],
            'summary' => [
                'total_days' => $attendances->groupBy(function($item) {
                    return $item->check_in->format('Y-m-d');
                })->count(),
                'total_present' => $attendances->whereIn('status', ['present', 'late'])->count(),
                'total_late' => $attendances->where('status', 'late')->count(),
                'total_absent' => $attendances->where('status', 'absent')->count(),
                'total_work_hours' => round($attendances->sum('work_duration') / 60, 2),
                'total_overtime_hours' => round($attendances->sum('overtime_duration') / 60, 2),
                'average_late_minutes' => round($attendances->where('late_duration', '>', 0)->avg('late_duration'), 2),
            ],
            'attendances' => $attendances,
        ];

        return response()->json($report);
    }

    public function update(Request $request, $id)
    {
        $attendance = Attendance::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'status' => 'nullable|in:present,late,absent,half-day,sick,on-duty',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $attendance->update($request->only(['status', 'notes']));

        return response()->json([
            'message' => 'Attendance updated successfully',
            'data' => $attendance->load(['user', 'shift'])
        ]);
    }

    public function destroy($id)
    {
        $attendance = Attendance::findOrFail($id);
        
        // Delete photos if exist
        if ($attendance->check_in_photo) {
            Storage::disk('public')->delete($attendance->check_in_photo);
        }
        if ($attendance->check_out_photo) {
            Storage::disk('public')->delete($attendance->check_out_photo);
        }
        
        $attendance->delete();

        return response()->json([
            'message' => 'Attendance deleted successfully'
        ]);
    }
}
