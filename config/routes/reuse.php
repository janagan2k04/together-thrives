<?php
use Core\Router;

return function (Router $r) {

    $r->get('/reuse',      'Reuse\ItemListingController@index', ['block_role:blood_bank,organization']);
    $r->get('/reuse/image/{id}', 'Reuse\ItemListingController@image', ['block_role:blood_bank,organization']);
    $r->get('/reuse/{id}', 'Reuse\ItemListingController@show', ['block_role:blood_bank,organization']);

    $r->get('/reuse/donor/{id}', 'Reuse\ItemListingController@donor', ['block_role:blood_bank,organization']);

    $r->group('/my/reuse', ['auth', 'block_role:blood_bank,organization'], function (Router $r) {
        $r->get('',           'Reuse\ItemListingController@manage');
        $r->get('/create',    'Reuse\ItemListingController@create');
        $r->post('',          'Reuse\ItemListingController@store', ['csrf']);
        $r->get('/{id}/edit', 'Reuse\ItemListingController@edit');
        $r->put('/{id}',      'Reuse\ItemListingController@update', ['csrf']);
        $r->delete('/{id}',   'Reuse\ItemListingController@destroy', ['csrf']);
        $r->post('/{id}/relist', 'Reuse\ItemListingController@relist', ['csrf']);
        $r->get('/{id}/requests', 'Reuse\ItemRequestController@index');

        $r->get('/requests/{id}/letter',    'Reuse\ItemRequestController@letter');
        $r->post('/requests/{id}/select',   'Reuse\ItemRequestController@select',   ['csrf']);
        $r->post('/requests/{id}/reject',   'Reuse\ItemRequestController@reject',   ['csrf']);
        $r->post('/requests/{id}/handover', 'Reuse\ItemRequestController@handover', ['csrf']);
    });

    $r->group('/reuse/requests', ['auth', 'block_role:blood_bank,organization'], function (Router $r) {
        $r->post('/{id}/received', 'Reuse\ItemRequestController@received', ['csrf']);
        $r->get('/{id}/messages',  'Reuse\ItemMessageController@show');
        $r->post('/{id}/messages', 'Reuse\ItemMessageController@send', ['csrf']);
    });

    $r->post('/reuse/{id}/request', 'Reuse\ItemRequestController@store',
             ['auth', 'csrf', 'block_role:blood_bank,organization']);

    $r->group('/my/activities', ['auth'], function (Router $r) {
        $r->get('', 'Reuse\MyActivityController@index');
        $r->post('/{id}/feedback', 'Reuse\ItemRequestController@feedback', ['csrf']);
    });

};
