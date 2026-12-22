<?php

beforeEach(fn () => $this->withoutVite());

it('shows the home page', function () {
    $this->get('/')->assertOk()->assertSee('The shop is being set up');
});

it('renders every shared component', function () {
    $this->get('/styleguide')
        ->assertOk()
        ->assertSee('KES 125,000')
        ->assertSee('Sold out')
        ->assertSee('aria-current="step"', false);
});
