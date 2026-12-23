<?php

it('shows the login page', function () {
    $response = $this->get('login');

    $response->assertOk()
        ->assertSee(__('auth.forgot'))
        ->assertSee(route('password.request'));
});
