<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardControllerv2;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\BudgetItemController;
use App\Http\Controllers\CalendarBillingController;
use App\Http\Controllers\GoogleCalendarController;
use App\Http\Controllers\WishlistCategoryController;
use App\Http\Controllers\WishlistGroupController;
use App\Http\Controllers\Auth\PinLoginController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::get('/login/pin', [PinLoginController::class, 'showPinLogin'])->name('login.pin');
Route::post('/login/pin', [PinLoginController::class, 'login'])->name('login.pin.submit');

Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::middleware('auth:web')->group(function(){

    $modules = [
        'dashboard' => [],
        'monthly-dashboard' => [],
        'year-end-review' => [],
        'reports' => [],
        'settings' => [],
        'transactions' => [
            'controller' => TransactionController::class,
            'list' => true, 'show' => true,'store' => true, 'update' => true, 'destroy' => true
        ],
        'categories' => [
            'controller' => CategoryController::class,
            'list' => true, 'show' => true,'store' => true, 'update' => true, 'destroy' => true
        ],
        'sub-categories' => [
            'controller' => SubCategoryController::class,
            'list' => true, 'show' => true,'store' => true, 'update' => true, 'destroy' => true
        ],
        'wishlists' => [
            'controller' => WishlistController::class,
            'list' => true, 'show' => true,'store' => true, 'update' => true, 'destroy' => true
        ],
        'wishlist-groups' => [
            'controller' => WishlistGroupController::class,
            'list' => true, 'show' => true, 'store' => true, 'update' => true, 'destroy' => true
        ],
        'budgets' => [
            'controller' => BudgetController::class,
            'list' => true, 'show' => true,'store' => true, 'update' => true, 'destroy' => true
        ],
        'budget-items' => [
            'controller' => \App\Http\Controllers\BudgetItemController::class,
            'show' => true,'store' => true, 'update' => true, 'destroy' => true
        ],
        'calendar' => [
            'controller' => CalendarBillingController::class,
            'list' => true, 'show' => true, 'store' => true, 'update' => true, 'destroy' => true
        ],
    ];

    // Calendar occurrence & Google Calendar routes (must precede dynamic /api/calendar/{id} routes)
    Route::get('/api/calendar/occurrences', [CalendarBillingController::class, 'occurrences'])->name('calendar.occurrences');
    Route::post('/api/calendar/{id}/occurrence-status', [CalendarBillingController::class, 'updateOccurrenceStatus'])->name('calendar.occurrenceStatus');
    Route::get('/api/calendar/google/status', [GoogleCalendarController::class, 'status'])->name('calendar.google.status');
    Route::get('/api/calendar/google/connect', [GoogleCalendarController::class, 'connect'])->name('calendar.google.connect');
    Route::get('/api/calendar/google/callback', [GoogleCalendarController::class, 'callback'])->name('calendar.google.callback');
    Route::get('/api/calendar/google/calendars', [GoogleCalendarController::class, 'calendars'])->name('calendar.google.calendars');
    Route::put('/api/calendar/google/settings', [GoogleCalendarController::class, 'updateSettings'])->name('calendar.google.settings');
    Route::post('/api/calendar/google/sync', [GoogleCalendarController::class, 'syncAll'])->name('calendar.google.sync');
    Route::post('/api/calendar/google/disconnect', [GoogleCalendarController::class, 'disconnect'])->name('calendar.google.disconnect');

    // Repeating budget item discovery (must precede dynamic /api/budget-items/{id} routes)
    Route::get('/api/budget-items/recurring', [BudgetItemController::class, 'recurringTemplates'])->name('budgetItems.recurring');

    // build the routes dynamically
    foreach ($modules as $module => $data){
        Route::get('/'.$module, function () {
            return view('app');
        })->name($module.'.index');
        if ($data['list'] ?? false) Route::get('/api/'.$module, [$data['controller'], 'list'])->name($module.'.list');
        if ($data['show'] ?? false) Route::get('/api/'.$module.'/{id}', [$data['controller'], 'show'])->name($module.'.show');
        if ($data['store'] ?? false) Route::post('/api/'.$module, [$data['controller'], 'store'])->name($module.'.store');
        if ($data['update'] ?? false) Route::put('/api/'.$module.'/{id}', [$data['controller'], 'update'])->name($module.'.update');
        if ($data['destroy'] ?? false) Route::delete('/api/'.$module.'/{id}', [$data['controller'], 'destroy'])->name($module.'.destroy');
    }

    // Dashboard routes
    Route::get('/api/dashboard/finance-overview', [DashboardController::class, 'getFinanceOverview'])->name('dashboard.overview');
    Route::get('/api/dashboard/recent-transactions', [DashboardController::class, 'getRecentTransactions'])->name('dashboard.transactions');
    Route::get('/api/dashboard/monthly-income', [DashboardController::class, 'getMonthlyIncome'])->name('dashboard.monthlyIncome');
    Route::get('/api/dashboard/monthly-expenses', [DashboardController::class, 'getMonthlyExpenses'])->name('dashboard.monthlyExpenses');
    Route::get('/api/dashboard/spending-categories', [DashboardController::class, 'getSpendingCategories'])->name('dashboard.spendingCategories');
    // v2
    Route::get('/dashboard/current-month-expenses', [DashboardControllerv2::class, 'getCurrentMonthExpenses'])->name('dashboard.currentMonthExpenses');
    Route::get('/dashboard/overall-expenses', [DashboardControllerv2::class, 'getOverallExpenses'])->name('dashboard.overallExpenses');
    Route::get('/dashboard/current-month-income', [DashboardControllerv2::class, 'getCurrentMonthIncome'])->name('dashboard.currentMonthIncome');
    Route::get('/dashboard/overall-income', [DashboardControllerv2::class, 'getOverallIncome'])->name('dashboard.overallIncome');
    Route::get('/dashboard/expense-trend', [DashboardControllerv2::class, 'getExpenseTrend'])->name('dashboard.expenseTrend');

    // Monthly Dashboard routes
    Route::get('/api/monthly-dashboard/data', [DashboardController::class, 'getMonthlyDashboardData'])->name('monthlyDashboard.data');
    Route::get('/api/monthly-dashboard/summary', [DashboardController::class, 'getMonthFinancialSummary'])->name('monthlyDashboard.summary');
    Route::get('/api/monthly-dashboard/budget-status', [DashboardController::class, 'getBudgetStatus'])->name('monthlyDashboard.budgetStatus');
    Route::get('/api/monthly-dashboard/top-spending-categories', [DashboardController::class, 'getTopSpendingCategories'])->name('monthlyDashboard.topSpendingCategories');
    

    // Reports routes
    Route::get('/api/reports/monthly-income-expenses', [ReportController::class, 'getMonthlyIncomeExpenses'])->name('reports.monthlyIncomeExpenses');
    Route::get('/api/reports/spending-breakdown', [ReportController::class, 'getSpendingBreakdown'])->name('reports.spendingBreakdown');
    Route::post('/api/reports/export-transactions', [App\Exports\TransactionExport::class, 'exportCsv'])->name('reports.exportTransactions');

    // Year-End Review & Analytics routes
    Route::get('/api/year-end-review', [ReportController::class, 'getYearEndReview'])->name('reports.yearEndReview');
    Route::get('/api/year-end-review/export', [ReportController::class, 'exportYearEndCsv'])->name('reports.yearEndReviewExport');

    // Budget Items routes
    Route::get('/budget-items/{id}', [BudgetItemController::class, 'list'])->name('budgetItems.list');

    // Budget routes
    Route::get('/budgets/comparison/{id}', [BudgetController::class, 'getBudgetItemComparison'])->name('budgets.comparison');
    Route::get('/budgets/active', [BudgetController::class, 'getActiveBudgets'])->name('budgets.active');
    Route::get('/budgets/last-month', [BudgetController::class, 'getLastMonthTotalBudget'])->name('budgets.lastMonth');
    Route::post('/api/budgets/{id}/import-recurring', [BudgetController::class, 'importRecurringItems'])->name('budgets.importRecurring');
    Route::patch('/api/budget-items/{id}/toggle-recurring', [BudgetItemController::class, 'toggleRecurring'])->name('budgetItems.toggleRecurring');

    // Wishlist Categories Routes
    Route::get('/wishlist-categories/{type}', [WishlistCategoryController::class, 'list'])->whereNumber('type');

    // Wishlist Quick Actions & Savings History
    Route::get('/api/wishlists/{id}/savings', [WishlistController::class, 'savingsHistory'])->name('wishlists.savingsHistory');
    Route::patch('/api/wishlists/{id}/savings', [WishlistController::class, 'addSavings'])->name('wishlists.addSavings');
    Route::delete('/api/wishlists/{id}/savings/{savingId}', [WishlistController::class, 'deleteSaving'])->name('wishlists.deleteSaving');
    Route::patch('/api/wishlists/{id}/complete', [WishlistController::class, 'complete'])->name('wishlists.complete');

    // Wishlist Groups Quick Actions
    Route::patch('/api/wishlist-groups/{id}/budget', [WishlistGroupController::class, 'updateBudget'])->name('wishlistGroups.updateBudget');
    Route::patch('/api/wishlist-groups/{id}/toggle', [WishlistGroupController::class, 'toggleStatus'])->name('wishlistGroups.toggle');

    // Profile, Security & PIN Settings Routes
    Route::get('/api/settings/pin-status', [SettingsController::class, 'pinStatus'])->name('settings.pinStatus');
    Route::post('/api/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profileUpdate');
    Route::post('/api/settings/pin', [SettingsController::class, 'updatePin'])->name('settings.pinUpdate');
    Route::delete('/api/settings/pin', [SettingsController::class, 'removePin'])->name('settings.pinDelete');
});

