<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Cashier\Http\Controllers\WebhookController;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::middleware(ProtectAgainstSpam::class)->group(function () {
    Auth::routes();
});

// Routes for marketing
Route::get('/', 'HomeController@index')->name('home');
Route::get('pricing', 'HomeController@pricing')->name('pricing');
//Route::get('contact', 'HomeController@contact')->name('contact');
//Route::post('contact', 'HomeController@createContact')->middleware(ProtectAgainstSpam::class);
Route::get('privacy', 'HomeController@privacy')->name('privacy');
Route::get('faq', 'HomeController@faq')->name('faq');
Route::get('terms', 'HomeController@terms')->name('terms');
Route::post('newsletter', 'NewsletterController@store')->name('newsletter')->middleware(ProtectAgainstSpam::class);

// Stripe webhook
Route::post('/stripe/webhook', [WebhookController::class, 'handleWebhook']);

// Routes for blog
Route::prefix('blog')->group(function () {
    Route::get('/', 'BlogController@index')->name('blog.index');
    Route::get('{blog:slug}', 'BlogController@show')->name('blog.show');
});

// Routes for authorized active users
Route::group(['middleware' => ['auth', 'active']], function () {
    Route::prefix('account')->group(function () {
        Route::get('subscription', 'SubscriptionController@index')->name('account.subscription');
        Route::get('subscription/invoices', 'SubscriptionController@invoices')->name('subscription.invoices');
        Route::get('subscription/invoices/{invoice}', 'SubscriptionController@pdfDownload')->name('subscription.invoice');
        Route::get('subscription/subscribed', 'SubscriptionController@subscribed')->name('subscribed');
        Route::post('subscription/subscription', 'SubscriptionController@create')->name('subscription.create');
        Route::get('subscription/update-card', 'SubscriptionController@creditCard')->name('subscription.card');
        Route::post('subscription/updated-card', 'SubscriptionController@updateCreditCard')->name('subscription.updateCard');
        Route::get('subscription/cancel', 'SubscriptionController@cancel')->name('subscription.cancel');
        Route::get('subscription/resume', 'SubscriptionController@resume')->name('subscription.resume');
        Route::get('subscription/change-plan', 'SubscriptionController@listPlanChange')->name('subscription.change');
        Route::post('subscription/changed', 'SubscriptionController@changePlan')->name('subscription.changed');
        Route::get('profile', 'SubscriptionController@profile')->name('account.profile');
        Route::post('update-profile', 'SubscriptionController@updateProfile')->name('account.updateProfile');
    });
    // Subscribed teacher users
    Route::group(['middleware' => ['subscribed']], function () {
        // lessons
        Route::prefix('lessons')->group(function () {
            Route::view('/', 'webapp.lessons.index')->name('complete.lessons');
            Route::get('list/{fromDate}/{toDate}', 'LessonController@list');
            Route::patch('update/{lesson}', 'LessonController@update');
            Route::put('update/past', 'LessonController@completePast');
            Route::patch('bulk-update', 'LessonController@bulkUpdate');
        });
        // messages
        Route::prefix('messages')->group(function () {
            Route::view('/', 'webapp.messages.index')->name('message.index');
        });
        // web api endpoints
        Route::prefix('web')->group(function () {
            Route::get('messages/inbox', 'MessagesController@index');
            Route::get('messages/index/{id}', 'MessagesController@show');
            Route::get('messages/status/{status?}', 'MessagesController@status');
            Route::post('messages/store', 'MessagesController@store');
            Route::get('payments', 'PaymentController@index');
            Route::get('lesson/get/{id}', 'ParentController@getLesson');
            Route::patch('lesson/cancel', 'ParentController@cancelLesson');
        });
    });
    // parent or student
    Route::prefix('payments')->group(function () {
        Route::view('/', 'webapp.payments.payments')->name('payment.index');
        Route::get('/download/pdf/{invoice:id}', 'InvoiceController@downloadPDF')->name('payments.download.pdf');
        Route::get('/invoice/show/{invoice:id}', 'InvoiceController@show')->name('payments.show');
    });
    // student calendar lesson
    Route::prefix('calendar')->group(function () {
        Route::get('student', 'StudentUserController@calendar')->name('student.calendar');
        Route::view('lesson/get/{id}', 'webapp.lesson.cancel')->name('lesson.cancel');
    });
    // support
    Route::get('support', 'SupportUserController@index')->name('support');
    Route::post('support', 'SupportUserController@store')->middleware(ProtectAgainstSpam::class);
    // parent household
    Route::group(['middleware' => ['household']], function () {
        Route::prefix('household')->group(function () {
            Route::get('/', 'ParentController@household')->name('parent.household');
            Route::get('calendar', 'ParentController@calendar')->name('parent.calendar');
            Route::view('lesson/get/{id}', 'webapp.lesson.cancel')->name('household.lesson.cancel');
        });
    });
});
