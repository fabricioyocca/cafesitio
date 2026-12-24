<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Changes values of the environment file and leaves the rest as it was.
 */
class EnvironmentFile
{
    /**
     * @param  array<string, string|int>  $values
     */
    public static function set(string $path, array $values): void
    {
        $content = File::get($path);

        foreach ($values as $name => $value) {
            $line = "{$name}={$value}";
            // A commented line is an example of that value, so it takes its place.
            $pattern = '/^#?[ \t]*'.preg_quote($name, '/').'=.*$/m';

            $content = preg_match($pattern, $content)
                ? preg_replace_callback($pattern, fn (): string => $line, $content, 1)
                : rtrim($content)."\n{$line}\n";
        }

        // Written apart and moved, so the site never reads half a file.
        $temporary = "{$path}.".bin2hex(random_bytes(4)).'.tmp';
        touch($temporary);
        chmod($temporary, 0600);
        File::put($temporary, $content);
        chmod($temporary, fileperms($path) & 0777);
        File::move($temporary, $path);
    }
}
