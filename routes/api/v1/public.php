<?
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\PublicController;

Route::prefix('v1')->group(function () {
    // Route::get('/home', [PublicController::class, 'home']);
    // Route::get('/contact', [PublicController::class, 'contact']);
    // Route::get('/setting', [PublicController::class, 'setting']);
});
