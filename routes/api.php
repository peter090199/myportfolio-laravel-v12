<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TodoController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\PublicApi;
use App\Services\AskPeds\AskPedsAiService;

/*
|--------------------------------------------------------------------------
| Legacy todo-app API (kept working; unrelated to the portfolio CMS)
|--------------------------------------------------------------------------
| Public registration is disabled for the portfolio (admin-only accounts).
| Set ALLOW_PUBLIC_REGISTRATION=true in .env only if the separate todo app needs it.
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', function (Request $request) {
        abort_unless(config('portfolio.allow_public_registration'), 403, 'Public registration is disabled.');
        return app(AuthController::class)->register($request);
    })->name('api.register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:admin-login')->name('api.login');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
        Route::get('/profile', [AuthController::class, 'profile'])->name('api.profile');
        Route::get('/user', fn (Request $request) => $request->user())->name('api.user');
        Route::post('/profile/update', [ProfileController::class, 'updateProfile']);
    });
});

Route::middleware('auth:sanctum')->prefix('todos')->group(function () {
    Route::post('/createTodo', [TodoController::class, 'createTodo']);
    Route::post('/updateTodo/{id}', [TodoController::class, 'updateTodo']);
    Route::get('/getTodo', [TodoController::class, 'index']);
    Route::get('/getTodoById/{id}', [TodoController::class, 'show']);
    Route::delete('/delete/{id}', [TodoController::class, 'deleteTodo']);
});

// Backwards-compatible chat endpoint, now served by the rule-based AskPeds engine (no paid AI API).
Route::post('/website-chat', function (Request $request, AskPedsAiService $ai) {
    $data = $request->validate(['message' => 'required|string|max:500']);
    $session = 'legacy-' . substr(hash('sha256', $request->ip() . $request->userAgent() . config('app.key')), 0, 32);
    $result = $ai->reply($data['message'], $session, $request->ip(), $request->userAgent());
    return response()->json(['success' => true, 'message' => $result['reply']]);
})->middleware('throttle:askpeds');

/*
|--------------------------------------------------------------------------
| Portfolio CMS — public, read-only (published content only)
|--------------------------------------------------------------------------
*/
Route::prefix('public')->middleware('throttle:public-api')->group(function () {
    Route::get('/site', [PublicApi\SiteController::class, 'bootstrap']);
    Route::get('/projects', [PublicApi\SiteController::class, 'projects']);
    Route::get('/projects/{slug}', [PublicApi\SiteController::class, 'project'])->where('slug', '[a-z0-9\-]+');
    Route::get('/pages/{slug}', [PublicApi\SiteController::class, 'page'])->where('slug', '[a-z0-9\-]+');
    Route::post('/contact', [PublicApi\ContactController::class, 'store'])->middleware('throttle:contact');
    Route::get('/askpeds/config', [PublicApi\AskPedsController::class, 'config']);
    Route::post('/askpeds/chat', [PublicApi\AskPedsController::class, 'chat'])->middleware('throttle:askpeds');
});

/*
|--------------------------------------------------------------------------
| Portfolio CMS — admin (authenticated admin only)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->group(function () {
    Route::post('/auth/login', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login');
    Route::post('/auth/forgot-password', [Admin\AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset');
    Route::post('/auth/reset-password', [Admin\AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');

    Route::middleware(['auth:sanctum', 'admin', 'throttle:admin-api'])->group(function () {
        Route::get('/auth/me', [Admin\AuthController::class, 'me']);
        Route::post('/auth/logout', [Admin\AuthController::class, 'logout']);
        Route::post('/auth/change-password', [Admin\AuthController::class, 'changePassword']);

        Route::get('/dashboard', Admin\DashboardController::class);

        // Templates
        Route::get('/templates', [Admin\TemplateController::class, 'index']);
        Route::get('/templates/history', [Admin\TemplateController::class, 'history']);
        Route::post('/templates/rollback', [Admin\TemplateController::class, 'rollback']);
        Route::get('/templates/{key}/draft', [Admin\TemplateController::class, 'draft']);
        Route::put('/templates/{key}/draft', [Admin\TemplateController::class, 'saveDraft']);
        Route::post('/templates/{key}/reset', [Admin\TemplateController::class, 'reset']);
        Route::post('/templates/{key}/publish', [Admin\TemplateController::class, 'publish']);

        // Menus
        Route::get('/menus', [Admin\MenuController::class, 'index']);
        Route::post('/menus', [Admin\MenuController::class, 'store']);
        Route::post('/menus/reorder', [Admin\MenuController::class, 'reorder']);
        Route::get('/menus/{id}', [Admin\MenuController::class, 'show']);
        Route::put('/menus/{id}', [Admin\MenuController::class, 'update']);
        Route::delete('/menus/{id}', [Admin\MenuController::class, 'destroy']);

        // Media
        Route::get('/media', [Admin\MediaController::class, 'index']);
        Route::get('/media/categories', [Admin\MediaController::class, 'categories']);
        Route::post('/media', [Admin\MediaController::class, 'store']);
        Route::put('/media/{id}', [Admin\MediaController::class, 'update']);
        Route::post('/media/{id}/replace', [Admin\MediaController::class, 'replace']);
        Route::delete('/media/{id}', [Admin\MediaController::class, 'destroy']);

        // Standard CRUD resources
        foreach ([
            'projects' => Admin\ProjectController::class,
            'clients' => Admin\ClientController::class,
            'skills' => Admin\SkillController::class,
            'experiences' => Admin\ExperienceController::class,
            'services' => Admin\ServiceController::class,
            'ai-intents' => Admin\AiIntentController::class,
            'ai-knowledge' => Admin\AiKnowledgeController::class,
        ] as $uri => $controller) {
            Route::get("/$uri", [$controller, 'index']);
            Route::post("/$uri", [$controller, 'store']);
            Route::post("/$uri/reorder", [$controller, 'reorder']);
            Route::get("/$uri/{id}", [$controller, 'show'])->whereNumber('id');
            Route::put("/$uri/{id}", [$controller, 'update'])->whereNumber('id');
            Route::delete("/$uri/{id}", [$controller, 'destroy'])->whereNumber('id');
        }

        // AskPeds analytics
        Route::get('/askpeds/analytics', [Admin\AiAnalyticsController::class, 'summary']);
        Route::get('/askpeds/conversations', [Admin\AiAnalyticsController::class, 'conversations']);
        Route::get('/askpeds/conversations/{id}', [Admin\AiAnalyticsController::class, 'conversation']);
        Route::delete('/askpeds/conversations/{id}', [Admin\AiAnalyticsController::class, 'destroyConversation']);
        Route::post('/askpeds/test', [Admin\AiAnalyticsController::class, 'test']);

        // Contact messages
        Route::get('/messages', [Admin\ContactMessageController::class, 'index']);
        Route::get('/messages/{id}', [Admin\ContactMessageController::class, 'show']);
        Route::patch('/messages/{id}', [Admin\ContactMessageController::class, 'update']);
        Route::delete('/messages/{id}', [Admin\ContactMessageController::class, 'destroy']);

        // Settings (general, seo, domain, contact, social, content, askpeds)
        Route::get('/settings', [Admin\SettingsController::class, 'index']);
        Route::put('/settings/{group}', [Admin\SettingsController::class, 'update']);
    });
});
