<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $query = Shift::query();

        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        $shifts = $query->paginate($request->per_page ?? 15);

        return response()->json($shifts);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:shifts',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'tolerance_late' => 'nullable|integer|min:0',
            'tolerance_early' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $shift = Shift::create($request->all());

        return response()->json([
            'message' => 'Shift created successfully',
            'data' => $shift
        ], 201);
    }

    public function show($id)
    {
        $shift = Shift::findOrFail($id);
        return response()->json($shift);
    }

    public function update(Request $request, $id)
    {
        $shift = Shift::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:shifts,name,' . $id,
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'tolerance_late' => 'nullable|integer|min:0',
            'tolerance_early' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $shift->update($request->all());

        return response()->json([
            'message' => 'Shift updated successfully',
            'data' => $shift
        ]);
    }

    public function destroy($id)
    {
        $shift = Shift::findOrFail($id);
        $shift->delete();

        return response()->json([
            'message' => 'Shift deleted successfully'
        ]);
    }

    public function all()
    {
        $shifts = Shift::where('is_active', true)->get();
        return response()->json($shifts);
    }
}
