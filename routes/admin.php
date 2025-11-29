<?php



use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Institute;
use App\Http\Controllers\InstituteController;
use App\Http\Controllers\StudentController;

Route::middleware(['auth:sanctum'])->controller(InstituteController::class) ->prefix('institute')  ->group(function () {
        Route::get('get_all', 'get')->middleware('can:manage owner');
        Route::post('create', 'create')->middleware('can:manage owner');
        Route::put('update/{id}', 'update')->middleware('can:manage owner');
        Route::get('search', 'search')->middleware('can:manage owner');
    });

    


