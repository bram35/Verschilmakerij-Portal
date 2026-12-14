<?php

test('guests are sent from the start page to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('guests are redirected to the login page', function () {
    $this->get(route('posts.index'))->assertRedirect(route('login'));
});

test('registration is turned off', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Test',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();
});
