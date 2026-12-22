<?php
use Core\Router;

return function (Router $r) {

    $r->get('/gn/dashboard', 'HomeController@dashboard', ['auth', 'role:grama_niladhari']);

    $r->post('/settings', 'ProfileController@saveSettings', ['auth', 'csrf']);

    $r->post('/settings/close', 'ProfileController@closeAccount', ['auth', 'block_role:admin', 'csrf']);
    $r->post('/settings/password', 'ProfileController@changePassword', ['auth', 'csrf']);

    $r->post('/profile/avatar', 'ProfileController@updateAvatar', ['auth', 'csrf']);
    $r->post('/profile/avatar/remove', 'ProfileController@removeAvatar', ['auth', 'csrf']);
    $r->get('/avatar/{id}', 'ProfileController@avatar');

    $r->post('/notifications/{id}/open', 'NotificationController@open', ['auth', 'csrf']);

    $r->get('/messages/{id}',  'GroupChatController@show', ['auth']);
    $r->post('/messages/{id}', 'GroupChatController@send', ['auth', 'csrf']);

    $r->get('/verify-email/{token}/resend',  'AuthController@showResendEmail');
    $r->post('/verify-email/{token}/resend', 'AuthController@resendEmail', ['csrf']);

    $r->get('/user-agreement', 'HomeController@agreement');

    $r->get('/report',  'ReportController@problem',       ['auth']);
    $r->post('/report', 'ReportController@submitProblem', ['auth', 'csrf']);

    $r->get('/dengue',  'DengueController@index', ['auth']);
    $r->post('/dengue', 'DengueController@store', ['auth', 'csrf']);
    $r->get('/dengue/image/{id}', 'DengueController@image', ['auth']);

    $r->post('/support/donate', 'SupportController@donate', ['auth', 'csrf']);
    $r->get('/checkout',          'CheckoutController@show',    ['auth']);
    $r->post('/checkout',         'CheckoutController@pay',     ['auth', 'csrf']);
    $r->get('/checkout/receipt',  'CheckoutController@receipt', ['auth']);

    $r->group('/gn/disasters', ['auth', 'role:grama_niladhari,admin'], function (Router $r) {
        $r->get('',        'GnDisasterController@index');
        $r->get('/create', 'GnDisasterController@create');
        $r->post('',       'GnDisasterController@store', ['csrf']);
        $r->get('/{id}',   'GnDisasterController@show');
        $r->get('/photo/{id}', 'GnDisasterController@photo');
    });
};
