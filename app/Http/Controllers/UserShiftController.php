<?php

namespace App\Http\Controllers;

use App\Models\UserShift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class UserShiftController extends Controller
{
    public function index(Request $request)
    {
        $query = UserShift::with(['user', 'shift']);

        // Filter by date
        if ($request->has('date')) {
            $query->where('date', $request->date);
        }

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by shift
        if ($request->has('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        $userShifts = $query->orderBy('date', 'desc')
            ->paginate($request->per_page ?? 15);

        return response()->json($userShifts);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'shift_id' => 'required|exists:shifts,id',
            'date' => 'required|date',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if shift already assigned for this user on this date
        $existing = UserShift::where('user_id', $request->user_id)
            ->where('date', $request->date)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Shift already assigned for this user on this date'
            ], 422);
        }

        $userShift = UserShift::create($request->all());

        return response()->json([
            'message' => 'User shift assigned successfully',
            'data' => $userShift->load(['user', 'shift'])
        ], 201);
    }

    public function bulkAssign(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'shift_id' => 'required|exists:shifts,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'days' => 'nullable|array',
            'days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
        $selectedDays = $request->days ?? ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        $created = 0;
        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            $dayName = strtolower($currentDate->format('l'));
            
            if (in_array($dayName, $selectedDays)) {
                // Check if already exists
                $existing = UserShift::where('user_id', $request->user_id)
                    ->where('date', $currentDate->format('Y-m-d'))
                    ->first();

                if (!$existing) {
                    UserShift::create([
                        'user_id' => $request->user_id,
                        'shift_id' => $request->shift_id,
                        'date' => $currentDate->format('Y-m-d'),
                        'is_active' => true,
                    ]);
                    $created++;
                }
            }
            
            $currentDate->addDay();
        }

        return response()->json([
            'message' => 'Shifts assigned successfully',
            'created' => $created
        ], 201);
    }

    public function show($id)
    {
        $userShift = UserShift::with(['user', 'shift'])->findOrFail($id);
        return response()->json($userShift);
    }

    public function update(Request $request, $id)
    {
        $userShift = UserShift::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'shift_id' => 'required|exists:shifts,id',
            'date' => 'required|date',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $userShift->update($request->all());

        return response()->json([
            'message' => 'User shift updated successfully',
            'data' => $userShift->load(['user', 'shift'])
        ]);
    }

    public function destroy($id)
    {
        $userShift = UserShift::findOrFail($id);
        $userShift->delete();

        return response()->json([
            'message' => 'User shift deleted successfully'
        ]);
    }

    public function mySchedule(Request $request)
    {
        $userId = $request->user()->id;
        $month = $request->month ?? now()->month;
        $year = $request->year ?? now()->year;

        $userShifts = UserShift::with('shift')
            ->where('user_id', $userId)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->where('is_active', true)
            ->orderBy('date')
            ->get();

        return response()->json($userShifts);
    }
}
