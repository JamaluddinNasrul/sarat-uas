<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\UserShiftController;
use App\Http\Controllers\LeaveController;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Categories
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::get('/categories/all', [CategoryController::class, 'all']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    // Products
    Route::get('/products', [ProductController::class, 'index']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
    Route::get('/products/barcode/{barcode}', [ProductController::class, 'searchByBarcode']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);

    // Customers
    Route::get('/customers', [CustomerController::class, 'index']);
    Route::post('/customers', [CustomerController::class, 'store']);
    Route::get('/customers/phone/{phone}', [CustomerController::class, 'searchByPhone']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);
    Route::put('/customers/{id}', [CustomerController::class, 'update']);
    Route::delete('/customers/{id}', [CustomerController::class, 'destroy']);

    // Transactions
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::post('/transactions', [TransactionController::class, 'store']);
    Route::get('/transactions/today-sales', [TransactionController::class, 'todaySales']);
    Route::post('/transactions/sales-report', [TransactionController::class, 'salesReport']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show']);

    // Shifts
    Route::get('/shifts', [ShiftController::class, 'index']);
    Route::post('/shifts', [ShiftController::class, 'store']);
    Route::get('/shifts/all', [ShiftController::class, 'all']);
    Route::get('/shifts/{id}', [ShiftController::class, 'show']);
    Route::put('/shifts/{id}', [ShiftController::class, 'update']);
    Route::delete('/shifts/{id}', [ShiftController::class, 'destroy']);

    // User Shifts
    Route::get('/user-shifts', [UserShiftController::class, 'index']);
    Route::post('/user-shifts', [UserShiftController::class, 'store']);
    Route::post('/user-shifts/bulk-assign', [UserShiftController::class, 'bulkAssign']);
    Route::get('/user-shifts/my-schedule', [UserShiftController::class, 'mySchedule']);
    Route::get('/user-shifts/{id}', [UserShiftController::class, 'show']);
    Route::put('/user-shifts/{id}', [UserShiftController::class, 'update']);
    Route::delete('/user-shifts/{id}', [UserShiftController::class, 'destroy']);

    // Attendances
    Route::get('/attendances', [AttendanceController::class, 'index']);
    Route::post('/attendances/check-in', [AttendanceController::class, 'checkIn']);
    Route::post('/attendances/{id}/check-out', [AttendanceController::class, 'checkOut']);
    Route::get('/attendances/my-attendance', [AttendanceController::class, 'myAttendance']);
    Route::get('/attendances/today', [AttendanceController::class, 'todayAttendance']);
    Route::post('/attendances/report', [AttendanceController::class, 'attendanceReport']);
    Route::get('/attendances/{id}', [AttendanceController::class, 'show']);
    Route::put('/attendances/{id}', [AttendanceController::class, 'update']);
    Route::delete('/attendances/{id}', [AttendanceController::class, 'destroy']);

    // Leaves
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store']);
    Route::get('/leaves/my-leaves', [LeaveController::class, 'myLeaves']);
    Route::get('/leaves/{id}', [LeaveController::class, 'show']);
    Route::post('/leaves/{id}/approve', [LeaveController::class, 'approve']);
    Route::post('/leaves/{id}/reject', [LeaveController::class, 'reject']);
    Route::post('/leaves/{id}/cancel', [LeaveController::class, 'cancel']);
    Route::delete('/leaves/{id}', [LeaveController::class, 'destroy']);
});
