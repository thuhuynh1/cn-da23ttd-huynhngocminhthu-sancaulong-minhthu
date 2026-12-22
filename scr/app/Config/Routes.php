<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// === Trang lỗi 404 ===
$routes->set404Override('\App\Controllers\Public\Home::notFound');

// === Trang chủ ===
$routes->get('/', '\App\Controllers\Public\Home::index', ['filter' => 'publicRoleRedirect']);

// === Auth Routes ===
$routes->get('auth/login', '\App\Controllers\Auth\Auth::login', ['filter' => 'publicRoleRedirect', 'as' => 'auth.login']);
$routes->post('auth/login', '\App\Controllers\Auth\Auth::attemptLogin', ['filter' => 'publicRoleRedirect', 'as' => 'auth.attemptLogin']);
$routes->get('auth/logout', '\App\Controllers\Auth\Auth::logoutRedirect', ['as' => 'auth.logout']);
$routes->post('auth/logout', '\App\Controllers\Auth\Auth::logout', ['as' => 'auth.logout.post']);
$routes->get('auth/signup', '\App\Controllers\Auth\Auth::signup', ['filter' => 'publicRoleRedirect', 'as' => 'auth.signup']);
$routes->post('auth/signup', '\App\Controllers\Auth\Auth::attemptSignup', ['filter' => 'publicRoleRedirect', 'as' => 'auth.attemptSignup']);
$routes->get('auth/forgot', '\App\Controllers\Auth\Auth::forgotPassword', ['filter' => 'publicRoleRedirect', 'as' => 'auth.forgotPassword']);
$routes->post('auth/forgot', '\App\Controllers\Auth\Auth::attemptForgotPassword', ['filter' => 'publicRoleRedirect', 'as' => 'auth.attemptForgotPassword']);
$routes->get('auth/forgot/verify', '\App\Controllers\Auth\Auth::forgotPasswordVerify', ['filter' => 'publicRoleRedirect', 'as' => 'auth.forgotPasswordVerify']);
$routes->post('auth/forgot/verify', '\App\Controllers\Auth\Auth::attemptForgotPasswordVerify', ['filter' => 'publicRoleRedirect', 'as' => 'auth.attemptForgotPasswordVerify']);
$routes->get('auth/forgot/reset', '\App\Controllers\Auth\Auth::forgotPasswordReset', ['filter' => 'publicRoleRedirect', 'as' => 'auth.forgotPasswordReset']);
$routes->post('auth/forgot/reset', '\App\Controllers\Auth\Auth::attemptForgotPasswordReset', ['filter' => 'publicRoleRedirect', 'as' => 'auth.attemptForgotPasswordReset']);
$routes->get('auth/profile', '\App\Controllers\Auth\Auth::profile', ['as' => 'auth.profile']);
$routes->post('auth/profile', '\App\Controllers\Auth\Auth::updateProfile', ['as' => 'auth.updateProfile']);
$routes->post('auth/change-password', '\App\Controllers\Auth\Auth::changePassword', ['as' => 'auth.changePassword']);
$routes->get('notifications/unread-count', '\App\Controllers\Notifications::unreadCount', ['as' => 'notifications.unreadCount']);
$routes->post('notifications/(:num)/read', '\App\Controllers\Notifications::markRead/$1', ['as' => 'notifications.markRead']);
$routes->post('notifications/read-all', '\App\Controllers\Notifications::markAllRead', ['as' => 'notifications.readAll']);
$routes->get('customer/notifications', '\App\Controllers\Notifications::index', ['filter' => 'customer', 'as' => 'customer.notifications']);
$routes->get('admin/notifications', '\App\Controllers\Notifications::index', ['filter' => 'admin', 'as' => 'admin.notifications']);

// === Customer Routes ===
$routes->get('customer/', '\App\Controllers\Customer\Dashboard::index', ['filter' => 'customer', 'as' => 'customer.dashboard']);
$routes->get('customer/chat', '\App\Controllers\ChatController::customerIndex', ['filter' => 'customer', 'as' => 'customer.chat']);
$routes->get('customer/chat/(:num)', '\App\Controllers\ChatController::customerConversation/$1', ['filter' => 'customer', 'as' => 'customer.chat.conversation']);
$routes->post('customer/chat/send', '\App\Controllers\ChatController::customerSend', ['filter' => 'customer', 'as' => 'customer.chat.send']);
$routes->get('customer/chat/poll', '\App\Controllers\ChatController::customerPoll', ['filter' => 'customer', 'as' => 'customer.chat.poll']);

// === Admin Routes ===
$routes->get('admin/', '\App\Controllers\Admin\Dashboard::index', ['filter' => 'admin', 'as' => 'admin.dashboard']);
$routes->get('admin/chat', '\App\Controllers\ChatController::adminIndex', ['filter' => 'admin', 'as' => 'admin.chat']);
$routes->get('admin/chat/poll', '\App\Controllers\ChatController::adminPoll', ['filter' => 'admin', 'as' => 'admin.chat.poll']);
$routes->get('admin/chat/unread-count', '\App\Controllers\ChatController::adminUnreadCount', ['filter' => 'admin', 'as' => 'admin.chat.unreadCount']);
$routes->get('admin/chat/(:num)', '\App\Controllers\ChatController::adminConversation/$1', ['filter' => 'admin', 'as' => 'admin.chat.conversation']);
$routes->post('admin/chat/send', '\App\Controllers\ChatController::adminSend', ['filter' => 'admin', 'as' => 'admin.chat.send']);
$routes->get('admin/dashboard', '\App\Controllers\Admin\Dashboard::index', ['filter' => 'admin', 'as' => 'admin.dashboard.admin']);
$routes->post('admin/mail-queue/run', '\App\Controllers\Admin\MailQueueManager::run', ['filter' => 'admin', 'as' => 'admin.mailQueue.run']);
$routes->get('admin/reports/revenue', '\App\Controllers\Admin\ReportManager::revenue', ['filter' => 'adminOnly', 'as' => 'admin.reports.revenue']);
$routes->get('admin/reports/customers', '\App\Controllers\Admin\ReportManager::customers', ['filter' => 'adminOnly', 'as' => 'admin.reports.customers']);
$routes->get('admin/reports/revenue/csv/(:segment)', '\App\Controllers\Admin\ReportManager::revenueCsv/$1', ['filter' => 'adminOnly', 'as' => 'admin.reports.revenue.csv']);
$routes->get('admin/reports/customers/csv/(:segment)', '\App\Controllers\Admin\ReportManager::customersCsv/$1', ['filter' => 'adminOnly', 'as' => 'admin.reports.customers.csv']);
$routes->get('admin/today', '\App\Controllers\Admin\TodayManager::index', ['filter' => 'admin', 'as' => 'admin.today']);
$routes->post('admin/today/check-in/(:num)', '\App\Controllers\Admin\TodayManager::checkIn/$1', ['filter' => 'admin', 'as' => 'admin.today.checkIn']);
$routes->post('admin/today/complete/(:num)', '\App\Controllers\Admin\TodayManager::complete/$1', ['filter' => 'admin', 'as' => 'admin.today.complete']);
$routes->get('admin/bookings', '\App\Controllers\Admin\BookingManager::index', ['filter' => 'admin', 'as' => 'admin.bookings']);
$routes->get('admin/bookings/create', '\App\Controllers\Admin\BookingManager::createForm', ['filter' => 'admin', 'as' => 'admin.bookings.create']);
$routes->get('admin/bookings/availability', '\App\Controllers\Admin\BookingManager::availability', ['filter' => 'admin', 'as' => 'admin.bookings.availability']);
$routes->get('admin/bookings/customers', '\App\Controllers\Admin\BookingManager::searchCustomers', ['filter' => 'admin', 'as' => 'admin.bookings.customers']);
$routes->post('admin/bookings/store', '\App\Controllers\Admin\BookingManager::store', ['filter' => 'admin', 'as' => 'admin.bookings.store']);
$routes->get('admin/bookings/(:num)', '\App\Controllers\Admin\BookingManager::detail/$1', ['filter' => 'admin', 'as' => 'admin.bookings.detail']);
$routes->post('admin/bookings/(:num)/confirm', '\App\Controllers\Admin\BookingManager::confirm/$1', ['filter' => 'admin', 'as' => 'admin.bookings.confirm']);
$routes->post('admin/bookings/(:num)/check-in', '\App\Controllers\Admin\BookingManager::checkIn/$1', ['filter' => 'admin', 'as' => 'admin.bookings.checkIn']);
$routes->post('admin/bookings/(:num)/complete', '\App\Controllers\Admin\BookingManager::complete/$1', ['filter' => 'admin', 'as' => 'admin.bookings.complete']);
$routes->post('admin/bookings/(:num)/cancel', '\App\Controllers\Admin\BookingManager::cancel/$1', ['filter' => 'admin', 'as' => 'admin.bookings.cancel']);
$routes->post('admin/bookings/(:num)/release-slots', '\App\Controllers\Admin\BookingManager::releaseSlots/$1', ['filter' => 'admin', 'as' => 'admin.bookings.releaseSlots']);
$routes->post('admin/bookings/(:num)/restore', '\App\Controllers\Admin\BookingManager::restore/$1', ['filter' => 'admin', 'as' => 'admin.bookings.restore']);
$routes->get('admin/payments', '\App\Controllers\Admin\PaymentManager::index', ['filter' => 'admin', 'as' => 'admin.payments']);
$routes->get('admin/payments/(:num)', '\App\Controllers\Admin\PaymentManager::payment/$1', ['filter' => 'admin', 'as' => 'admin.payments.form']);
$routes->get('admin/payments/(:num)/qr', '\App\Controllers\Admin\PaymentManager::qr/$1', ['filter' => 'admin', 'as' => 'admin.payments.qr']);
$routes->post('admin/payments/save', '\App\Controllers\Admin\PaymentManager::save', ['filter' => 'admin', 'as' => 'admin.payments.save']);
$routes->post('admin/payments/refund', '\App\Controllers\Admin\PaymentManager::refund', ['filter' => 'admin', 'as' => 'admin.payments.refund']);
$routes->post('admin/booking-services/add', '\App\Controllers\Admin\BookingServiceManager::add', ['filter' => 'admin', 'as' => 'admin.bookingServices.add']);
$routes->post('admin/booking-services/update', '\App\Controllers\Admin\BookingServiceManager::update', ['filter' => 'admin', 'as' => 'admin.bookingServices.update']);
$routes->post('admin/booking-services/remove', '\App\Controllers\Admin\BookingServiceManager::remove', ['filter' => 'admin', 'as' => 'admin.bookingServices.remove']);
$routes->get('admin/invoices/(:num)', '\App\Controllers\Admin\InvoiceController::view/$1', ['filter' => 'admin', 'as' => 'admin.invoices.view']);
$routes->get('admin/users', '\App\Controllers\Admin\UserManager::index', ['filter' => 'admin', 'as' => 'admin.users']);
$routes->get('admin/users/(:num)', '\App\Controllers\Admin\UserManager::detail/$1', ['filter' => 'admin', 'as' => 'admin.users.detail']);
$routes->get('admin/users/create', '\App\Controllers\Admin\UserManager::create', ['filter' => 'adminOnly', 'as' => 'admin.users.create']);
$routes->post('admin/users/store', '\App\Controllers\Admin\UserManager::store', ['filter' => 'adminOnly', 'as' => 'admin.users.store']);
$routes->get('admin/users/edit/(:num)', '\App\Controllers\Admin\UserManager::edit/$1', ['filter' => 'adminOnly', 'as' => 'admin.users.edit']);
$routes->post('admin/users/update/(:num)', '\App\Controllers\Admin\UserManager::update/$1', ['filter' => 'adminOnly', 'as' => 'admin.users.update']);
$routes->post('admin/users/toggle-lock/(:num)', '\App\Controllers\Admin\UserManager::toggleLock/$1', ['filter' => 'adminOnly', 'as' => 'admin.users.toggleLock']);
$routes->post('admin/users/unlock-booking/(:num)', '\App\Controllers\Admin\UserManager::unlockBooking/$1', ['filter' => 'admin', 'as' => 'admin.users.unlockBooking']);
$routes->post('admin/users/delete/(:num)', '\App\Controllers\Admin\UserManager::delete/$1', ['filter' => 'adminOnly', 'as' => 'admin.users.delete']);
$routes->get('admin/users/delete/(:num)', '\App\Controllers\Admin\LegacyDeleteRedirect::users/$1', ['filter' => 'adminOnly']);

// === Court Management (Phase 4) ===
$routes->get('admin/courts', '\App\Controllers\Admin\CourtManager::index', ['filter' => 'adminOnly', 'as' => 'admin.courts']);
$routes->get('admin/courts/create', '\App\Controllers\Admin\CourtManager::create', ['filter' => 'adminOnly', 'as' => 'admin.courts.create']);
$routes->post('admin/courts', '\App\Controllers\Admin\CourtManager::store', ['filter' => 'adminOnly', 'as' => 'admin.courts.store']);
$routes->get('admin/courts/edit/(:num)', '\App\Controllers\Admin\CourtManager::edit/$1', ['filter' => 'adminOnly', 'as' => 'admin.courts.edit']);
$routes->post('admin/courts/update/(:num)', '\App\Controllers\Admin\CourtManager::update/$1', ['filter' => 'adminOnly', 'as' => 'admin.courts.update']);
$routes->post('admin/courts/delete/(:num)', '\App\Controllers\Admin\CourtManager::delete/$1', ['filter' => 'adminOnly', 'as' => 'admin.courts.delete']);
$routes->get('admin/courts/delete/(:num)', '\App\Controllers\Admin\LegacyDeleteRedirect::courts/$1', ['filter' => 'adminOnly']);

// === Service Management (Phase 4) ===
$routes->get('admin/services', '\App\Controllers\Admin\ServiceManager::index', ['filter' => 'adminOnly', 'as' => 'admin.services']);
$routes->get('admin/services/create', '\App\Controllers\Admin\ServiceManager::create', ['filter' => 'adminOnly', 'as' => 'admin.services.create']);
$routes->post('admin/services', '\App\Controllers\Admin\ServiceManager::store', ['filter' => 'adminOnly', 'as' => 'admin.services.store']);
$routes->get('admin/services/edit/(:num)', '\App\Controllers\Admin\ServiceManager::edit/$1', ['filter' => 'adminOnly', 'as' => 'admin.services.edit']);
$routes->post('admin/services/update/(:num)', '\App\Controllers\Admin\ServiceManager::update/$1', ['filter' => 'adminOnly', 'as' => 'admin.services.update']);
$routes->post('admin/services/delete/(:num)', '\App\Controllers\Admin\ServiceManager::delete/$1', ['filter' => 'adminOnly', 'as' => 'admin.services.delete']);
$routes->get('admin/services/delete/(:num)', '\App\Controllers\Admin\LegacyDeleteRedirect::services/$1', ['filter' => 'adminOnly']);
$routes->post('admin/services/add-stock/(:num)', '\App\Controllers\Admin\ServiceManager::addStock/$1', ['filter' => 'adminOnly', 'as' => 'admin.services.addStock']);

// === Time Slot Management (Phase 4) ===
$routes->get('admin/time-slots', '\App\Controllers\Admin\TimeSlotManager::index', ['filter' => 'adminOnly', 'as' => 'admin.timeSlots']);
$routes->post('admin/time-slots/toggle/(:num)', '\App\Controllers\Admin\TimeSlotManager::toggle/$1', ['filter' => 'adminOnly', 'as' => 'admin.timeSlots.toggle']);

// === Price Management (Phase 4) ===
$routes->get('admin/prices', '\App\Controllers\Admin\PriceManager::index', ['filter' => 'adminOnly', 'as' => 'admin.prices']);
$routes->post('admin/prices/update', '\App\Controllers\Admin\PriceManager::update', ['filter' => 'adminOnly', 'as' => 'admin.prices.update']);

// === Closure Management (Phase 5) ===
$routes->get('admin/closures', '\App\Controllers\Admin\ClosureManager::index', ['filter' => 'adminOnly', 'as' => 'admin.closures']);
$routes->get('admin/closures/create', '\App\Controllers\Admin\ClosureManager::create', ['filter' => 'adminOnly', 'as' => 'admin.closures.create']);
$routes->post('admin/closures', '\App\Controllers\Admin\ClosureManager::store', ['filter' => 'adminOnly', 'as' => 'admin.closures.store']);
$routes->post('admin/closures/delete/(:num)', '\App\Controllers\Admin\ClosureManager::delete/$1', ['filter' => 'adminOnly', 'as' => 'admin.closures.delete']);
$routes->post('admin/closures/delete-all/(:num)', '\App\Controllers\Admin\ClosureManager::deleteAll/$1', ['filter' => 'adminOnly', 'as' => 'admin.closures.deleteAll']);
$routes->get('admin/closures/delete/(:num)', '\App\Controllers\Admin\LegacyDeleteRedirect::closures/$1', ['filter' => 'adminOnly']);
$routes->get('admin/closures/delete-all/(:num)', '\App\Controllers\Admin\LegacyDeleteRedirect::closuresBulk/$1', ['filter' => 'adminOnly']);

// === Config Management (Phase 5) ===
$routes->get('admin/config', '\App\Controllers\Admin\ConfigManager::index', ['filter' => 'adminOnly', 'as' => 'admin.config']);
$routes->post('admin/config/update', '\App\Controllers\Admin\ConfigManager::update', ['filter' => 'adminOnly', 'as' => 'admin.config.update']);
$routes->get('admin/logs', '\App\Controllers\Admin\LogManager::index', ['filter' => 'adminOnly', 'as' => 'admin.logs']);
$routes->get('admin/pages', '\App\Controllers\Admin\StaticPageManager::index', ['filter' => 'adminOnly', 'as' => 'admin.pages']);
$routes->get('admin/pages/edit/(:segment)', '\App\Controllers\Admin\StaticPageManager::edit/$1', ['filter' => 'adminOnly', 'as' => 'admin.pages.edit']);
$routes->post('admin/pages/edit/(:segment)', '\App\Controllers\Admin\StaticPageManager::save/$1', ['filter' => 'adminOnly', 'as' => 'admin.pages.save']);

// === Public Pages (Phase 7: Refactored) ===
$routes->get('/', '\App\Controllers\Public\Home::index', ['filter' => 'publicRoleRedirect', 'as' => 'public.home']);
$routes->get('courts', '\App\Controllers\Public\Courts::index', ['filter' => 'publicRoleRedirect', 'as' => 'public.courts']);
$routes->get('courts/(:num)', '\App\Controllers\Public\Courts::detail/$1', ['filter' => 'publicRoleRedirect', 'as' => 'public.courts.detail']);
$routes->get('pricing', '\App\Controllers\Public\Pricing::index', ['filter' => 'publicRoleRedirect', 'as' => 'public.pricing']);
$routes->get('services', '\App\Controllers\Public\Services::index', ['filter' => 'publicRoleRedirect', 'as' => 'public.services']);
$routes->get('about', '\App\Controllers\Public\Pages::about', ['filter' => 'publicRoleRedirect', 'as' => 'public.about']);
$routes->get('policies', '\App\Controllers\Public\Pages::policies', ['filter' => 'publicRoleRedirect', 'as' => 'public.policies']);
$routes->get('contact', '\App\Controllers\Public\Contact::index', ['filter' => 'publicRoleRedirect', 'as' => 'public.contact']);

// === Calendar (Public, AJAX) ===
$routes->get('calendar', '\App\Controllers\Public\Calendar::index', ['filter' => 'publicRoleRedirect', 'as' => 'public.calendar']);
$routes->get('calendar/availability', '\App\Controllers\Public\Calendar::availability', ['as' => 'public.calendar.availability']);
$routes->get('calendar/price', '\App\Controllers\Public\Calendar::price', ['as' => 'public.calendar.price']);

// === Booking (Customer Only) ===
$routes->post('booking/create', '\App\Controllers\Customer\Booking::create', ['filter' => 'customer', 'as' => 'customer.booking.create']);
$routes->post('booking/hold-preview', '\App\Controllers\Customer\Booking::holdPreview', ['filter' => 'customer', 'as' => 'customer.booking.holdPreview']);
$routes->get('booking/history', '\App\Controllers\Customer\Booking::history', ['filter' => 'customer', 'as' => 'customer.booking.history']);
$routes->get('customer/bookings', '\App\Controllers\Customer\Booking::history', ['filter' => 'customer', 'as' => 'customer.bookings']);
$routes->get('customer/bookings/(:num)', '\App\Controllers\Customer\Booking::detailById/$1', ['filter' => 'customer', 'as' => 'customer.bookings.detail']);
$routes->get('booking/detail/(:any)', '\App\Controllers\Customer\Booking::detail/$1', ['filter' => 'customer', 'as' => 'customer.booking.detail']);
$routes->post('booking/cancel/(:any)', '\App\Controllers\Customer\Booking::cancel/$1', ['filter' => 'customer', 'as' => 'customer.booking.cancel']);
$routes->post('booking/report-transfer/(:num)', '\App\Controllers\Customer\Booking::reportTransfer/$1', ['filter' => 'customer', 'as' => 'customer.booking.reportTransfer']);
$routes->get('customer/bookings/(:num)/invoice', '\App\Controllers\Admin\InvoiceController::customerView/$1', ['filter' => 'customer', 'as' => 'customer.booking.invoice']);
