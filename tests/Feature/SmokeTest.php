<?php

declare(strict_types=1);

it('boots the application and answers the health check', function (): void {
    $this->get('/up')->assertOk();
});
