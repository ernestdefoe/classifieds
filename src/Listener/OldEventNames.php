<?php

namespace ErnestDefoe\Classifieds\Listener;

use Illuminate\Contracts\Events\Dispatcher;

/**
 * Classifieds's namespace was Flarum\Classifieds\ before this release, and listener names match an event's class letter for
 * letter. Code written for that spelling still hears each event, once: it is dispatched again under the
 * old name, with the same object, while something listens to that name.
 */
class OldEventNames
{
    public function __construct(private readonly Dispatcher $events)
    {
    }

    public function __invoke(object $event): void
    {
        $old = 'Flarum\\Classifieds\\'.substr($event::class, 24); // standards-ok: the spelling before this release
        $listened = method_exists($this->events, 'getRawListeners')
            ? isset($this->events->getRawListeners()[$old])
            : $this->events->hasListeners($old);

        if ($listened) {
            $this->events->dispatch($old, [$event]);
        }
    }
}
