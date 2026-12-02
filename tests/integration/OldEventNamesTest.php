<?php

namespace ErnestDefoe\Classifieds\Tests\integration;

use ErnestDefoe\Classifieds\Listener\CreatePostWhenListingStatusChanges;
use Flarum\Extend;
use Flarum\Testing\integration\TestCase;
use Illuminate\Contracts\Events\Dispatcher;
use PHPUnit\Framework\Attributes\Test;

/**
 * Classifieds's namespace was Flarum\Classifieds\ before this release. A listener written for the old spelling of an event
 * still hears it exactly once, beside a listener on the new name.
 */
class OldEventNamesTest extends TestCase
{
    #[Test]
    public function each_event_is_heard_once_under_its_old_name_too(): void
    {
        $pairs = [
            [\ErnestDefoe\Classifieds\Event\ListingWasBumped::class, 'Flarum\\Classifieds\\Event\\ListingWasBumped'],
            [\ErnestDefoe\Classifieds\Event\ListingWasMarkedSold::class, 'Flarum\\Classifieds\\Event\\ListingWasMarkedSold'],
            [\ErnestDefoe\Classifieds\Event\ListingWasReopened::class, 'Flarum\\Classifieds\\Event\\ListingWasReopened'],
        ];
        $heard = [];
        $event = new Extend\Event();
        foreach ($pairs as [$current, $previous]) {
            $event->listen($current, function () use (&$heard, $current) {
                $heard[$current][] = 'new';
            });
            $event->listen($previous, function (object $e) use (&$heard, $current) {
                $heard[$current][] = $e::class === $current ? 'old' : 'wrong object';
            });
        }
        $this->extend($event);
        $this->extension('flarum-tags', 'ernestdefoe-classifieds');

        $container = $this->app()->getContainer();
        // Classifieds' own listener posts a status reply and needs a real listing: stand it in, as this
        // test only checks that each event reaches its old name as well.
        $container->instance(CreatePostWhenListingStatusChanges::class, new class {
            public function __call(string $method, array $arguments): void
            {
            }
        });
        $events = $container->make(Dispatcher::class);
        foreach ($pairs as [$current]) {
            $events->dispatch((new \ReflectionClass($current))->newInstanceWithoutConstructor());
            $this->assertEqualsCanonicalizing(['new', 'old'], $heard[$current] ?? [], $current);
        }
    }
}
