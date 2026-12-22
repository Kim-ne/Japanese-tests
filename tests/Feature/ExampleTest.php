<?php

it('opens the site directly for guests', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertSee('Bạn đang truy cập với tư cách khách.');

    $this->assertGuest();
})->with(['/', '/dashboard']);

it('requires login to access the profile', function () {
    $this->get('/profile')->assertRedirect(route('login'));
});
