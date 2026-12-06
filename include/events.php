<?php
$GLOBALS['registeredEvents'] = [];

function registerEvent($eventName, callable $callback) {
    $GLOBALS['registeredEvents'][$eventName][] = $callback;
}

function triggerEvent($eventName, $data = []) {
    if (!empty($GLOBALS['registeredEvents'][$eventName])) {
        foreach ($GLOBALS['registeredEvents'][$eventName] as $callback) {
            $callback($data);
        }
    }
}
