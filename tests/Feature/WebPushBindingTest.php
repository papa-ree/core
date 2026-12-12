<?php

use Minishlink\WebPush\WebPush;
use NotificationChannels\WebPush\WebPushChannel;

it('menyediakan WebPush dengan logger untuk channel webpush', function () {
    $channel = app(WebPushChannel::class);

    $webPush = (new ReflectionProperty($channel, 'webPush'))->getValue($channel);

    expect($webPush)->toBeInstanceOf(WebPush::class)
        ->and((new ReflectionProperty($webPush, 'logger'))->getValue($webPush))->not->toBeNull();
});
