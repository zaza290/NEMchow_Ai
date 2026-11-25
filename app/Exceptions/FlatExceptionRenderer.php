<?php

namespace App\Exceptions;

use Illuminate\Contracts\Foundation\ExceptionRenderer;

/**
 * Lightweight replacement for Laravel's built-in debug exception page.
 *
 * Why this exists
 * ---------------
 * Laravel's stock renderer (`laravel-exceptions-renderer`) builds its page from
 * ~95 Blade components and, while building the stack trace, runs `realpath()`
 * over the entire Composer class map (~7,000 entries) plus a Blade source
 * mapper. Measured on this project:
 *
 *   HtmlErrorRenderer::render ........ 0.02s
 *   BladeMapper::map ................. 0.06s
 *   Exception::frames() (cold) ....... 11.57s   <-- class-map realpath()
 *   markdown + show Blade compiles ...  5.00s   <-- ~95 vendor views compiled
 *
 * A cold error therefore spends ~17s inside the error page itself. Combined
 * with the request lifecycle that blows past PHP's 30s `max_execution_time`,
 * so the original error is replaced by
 * "Maximum execution time of 30 seconds exceeded" pointing at a compiled
 * vendor Blade file (`routing-parameter.blade.php`) — a misleading symptom.
 *
 * This renderer shows the same essential information (exception class, message,
 * file, line, HTTP status, request, and the application frames of the trace)
 * using plain escaped HTML and inline styles: no Blade, no class-map scan, no
 * external assets. It renders in milliseconds.
 *
 * It only ever runs while `config('app.debug')` is true — Laravel's handler
 * falls back to the plain Symfony renderer otherwise.
 */
class FlatExceptionRenderer implements ExceptionRenderer
{
    /** Maximum number of trace frames rendered. */
    private const MAX_FRAMES = 30;

    public function render($throwable)
    {
        $class = get_class($throwable);
        $message = $throwable->getMessage() !== '' ? $throwable->getMessage() : '(no message)';
        $file = $this->relativePath($throwable->getFile());
        $line = $throwable->getLine();
        $status = method_exists($throwable, 'getStatusCode') ? $throwable->getStatusCode() : 500;
        $request = app()->runningInConsole() ? null : request();

        $rows = $this->traceRows($throwable->getTrace());

        $title = e($class);
        $message = e($message);
        $location = e($file).':'.(int) $line;
        $requestLine = $request ? e($request->getMethod().' '.$request->fullUrl()) : 'CLI';

        $frameHtml = '';
        foreach ($rows as $i => $row) {
            $isApp = ! $this->isVendor($row['rawFile']);
            $bg = $isApp ? 'background:#E8F2FB;' : '';
            $frameHtml .= sprintf(
                '<tr style="%s">'
                .'<td style="padding:8px 10px;color:#4A5B70;border-bottom:1px solid #CFE0EF;white-space:nowrap;">#%d</td>'
                .'<td style="padding:8px 10px;color:#1B2A41;border-bottom:1px solid #CFE0EF;font-weight:600;">%s%s</td>'
                .'<td style="padding:8px 10px;color:#4A5B70;border-bottom:1px solid #CFE0EF;">%s</td>'
                .'</tr>',
                $bg,
                $i,
                e($row['call']),
                $row['line'] === '' ? '' : ' <span style="color:#4A5B70;font-weight:400;">line '.e((string) $row['line']).'</span>',
                e($row['file'])
            );
        }

        $advice = $this->advice($throwable);

        return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>'.$title.'</title></head>'
            .'<body style="margin:0;padding:32px 16px;background:#F7FAFD;color:#1B2A41;'
            .'font-family:Inter,Segoe UI,system-ui,sans-serif;font-size:14px;line-height:1.6;">'
            .'<div style="max-width:960px;margin:0 auto;">'
            .'<div style="background:#FFFFFF;border:1px solid #CFE0EF;border-left:4px solid #B91C1C;'
            .'border-radius:8px;padding:20px 24px;">'
            .'<div style="font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#B91C1C;">'
            .'HTTP '.e((string) $status).' &middot; '.$title.'</div>'
            .'<h1 style="margin:10px 0 0;font-size:19px;font-weight:700;color:#1B2A41;word-break:break-word;">'.$message.'</h1>'
            .'<p style="margin:12px 0 0;color:#4A5B70;">at <strong style="color:#1B2A41;">'.$location.'</strong></p>'
            .'<p style="margin:4px 0 0;color:#4A5B70;">'.$requestLine.'</p>'
            .$advice
            .'</div>'
            .'<h2 style="font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;'
            .'color:#4A5B70;margin:24px 0 8px;">Stack trace</h2>'
            .'<div style="background:#FFFFFF;border:1px solid #CFE0EF;border-radius:8px;overflow:hidden;">'
            .'<table style="width:100%;border-collapse:collapse;font-family:Consolas,Menlo,monospace;font-size:12.5px;">'
            .$frameHtml
            .'</table></div>'
            .'<p style="margin:16px 0 0;color:#4A5B70;font-size:12.5px;">'
            .'Highlighted rows are application code. This lightweight page replaces Laravel&rsquo;s debug page, '
            .'which exceeded the PHP execution time limit on this machine.</p>'
            .'</div></body></html>';
    }

    /**
     * @param  array<int, array<string, mixed>>  $trace
     * @return array<int, array{file: string, rawFile: string, line: int|string, call: string}>
     */
    private function traceRows(array $trace): array
    {
        $rows = [];

        foreach (array_slice($trace, 0, self::MAX_FRAMES) as $frame) {
            $raw = (string) ($frame['file'] ?? '');
            $call = ($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? '').'()';

            $rows[] = [
                'file' => $raw === '' ? '[internal]' : $this->relativePath($raw),
                'rawFile' => $raw,
                'line' => $frame['line'] ?? '',
                'call' => trim($call, '()') === '' ? '[internal]' : $call,
            ];
        }

        return $rows;
    }

    private function advice($throwable): string
    {
        if (! $throwable instanceof \Illuminate\Database\QueryException) {
            return '';
        }

        return '<p style="margin:12px 0 0;padding:10px 12px;background:#E8F2FB;border:1px solid #CFE0EF;'
            .'border-radius:8px;color:#1B2A41;font-size:12.5px;">'
            .'This is a database error. Check that the value written by the application is allowed by the '
            .'PostgreSQL CHECK constraint (Laravel <code>enum()</code> columns become CHECK constraints).'
            .'</p>';
    }

    private function relativePath(string $path): string
    {
        $base = base_path().DIRECTORY_SEPARATOR;

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }

    private function isVendor(string $path): bool
    {
        return $path === '' || str_contains($path, DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR);
    }
}
