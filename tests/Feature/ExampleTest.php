<?php

test('the application returns a successful response', function () {
    // Skip Vite resolution: assets are built by `npm run build` outside the
    // PHP test run and are not part of this suite's scope.
    $this->withoutVite();

    $response = $this->get('/');

    $response->assertStatus(200);
});
