<?php

namespace App\Services;

/** The branded front end this deployment serves (config lisan.apps, picked by LISAN_APP). Unknown values fall back to the combined app. */
class AppProfile
{
    public function key(): string
    {
        $key = (string) config('lisan.app');

        return array_key_exists($key, config('lisan.apps')) ? $key : 'combined';
    }

    /** @return array{variant: string, name: string, accent: string, accent_hex: string, data_app: string} */
    public function toArray(): array
    {
        return ['variant' => $this->key(), ...config('lisan.apps.'.$this->key())];
    }

    /** Value for <html data-app="...">; the CSS in resources/css/app.css maps it to the accent. */
    public function dataApp(): string
    {
        return $this->toArray()['data_app'];
    }
}
