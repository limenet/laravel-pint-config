<?php

namespace Limenet\LaravelPintConfig\Commands;

use Illuminate\Console\Command;

class PublishConfig extends Command
{
    public $signature = 'laravel-pint-config:publish';

    public $description = 'Publishes the Laravel Pint config';

    public function handle(): int
    {
        $dist = json_decode(file_get_contents($this->filename('pint.dist.json')), true);
        $local = file_exists(base_path('pint.local.json'))
            ? json_decode(file_get_contents(base_path('pint.local.json')), true)
            : [];

        $merged = $dist;
        $merged['rules'] = array_merge(
            $merged['rules'],
            $local['rules'] ?? [],
        );
        $merged['exclude'] = $local['exclude'] ?? [];
        $merged['notName'] = $local['notName'] ?? [];
        $merged['notPath'] = $local['notPath'] ?? [];

        file_put_contents(base_path('pint.json'), $this->encode($merged));

        $this->info('✔ Successfully published pint.json');

        return self::SUCCESS;
    }

    /**
     * Encode the config, keeping the indentation and final newline of the existing pint.json.
     *
     * @param  array<string, mixed>  $config
     */
    private function encode(array $config): string
    {
        $existing = file_exists(base_path('pint.json'))
            ? (string) file_get_contents(base_path('pint.json'))
            : null;

        $json = (string) json_encode($config, JSON_PRETTY_PRINT);

        $indent = $this->detectIndent();
        if ($indent !== '    ') {
            $json = (string) preg_replace_callback(
                '/^(?: {4})+/m',
                fn (array $matches): string => str_repeat($indent, intdiv(strlen($matches[0]), 4)),
                $json,
            );
        }

        $finalNewline = $existing === null || $existing === '' || str_ends_with($existing, "\n");

        return $finalNewline ? $json."\n" : $json;
    }

    /**
     * Detect the indentation of one level from the existing pint.json, falling back to pint.local.json and then 4 spaces.
     */
    private function detectIndent(): string
    {
        foreach (['pint.json', 'pint.local.json'] as $name) {
            $path = base_path($name);

            if (! file_exists($path)) {
                continue;
            }

            if (preg_match('/^([ \t]+)\S/m', (string) file_get_contents($path), $matches) === 1) {
                return $matches[1];
            }
        }

        return '    ';
    }

    private function filename(string $name): string
    {
        return sprintf(__DIR__.'/../../%s', $name);
    }
}
