<?php

use Inertia\Testing\AssertableInertia;

test('a página inicial responde', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Home'));
});
