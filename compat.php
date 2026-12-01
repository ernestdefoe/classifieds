<?php

// standards-ok: the namespace was Flarum\Classifieds\ until this release. Code, other extensions and stored strings
// (queued jobs) that still use that name keep working: each old name becomes an alias of the new class.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Flarum\\Classifieds\\', 19) === 0) {
        $current = 'ErnestDefoe\\Classifieds\\'.substr($class, 19);
        if (class_exists($current) || interface_exists($current) || trait_exists($current) || enum_exists($current)) {
            class_alias($current, $class);
        }
    }
});
