<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AudioStreamController extends Controller
{
    public function song(Request $request, Song $song)
    {
        if (! $song->audio_path) {
            return response()->json(['message' => 'Esta música não possui áudio completo.'], 404);
        }

        $path = str_starts_with($song->audio_path, 'audio/')
            ? public_path($song->audio_path)
            : Storage::disk('public')->path($song->audio_path);

        return $this->streamFile($request, $path);
    }

    public function publicFile(Request $request, string $filename)
    {
        $allowed = ['i-will-find.mp3', 'highest-in-the-room.mp3', 'hotline-bling.mp3', 'anos-luz.mp3'];
        if (! in_array($filename, $allowed, true)) {
            return response()->json(['message' => 'Áudio não encontrado.'], 404);
        }

        return $this->streamFile($request, public_path('audio/'.$filename));
    }

    private function streamFile(Request $request, string $path)
    {
        if (! is_file($path)) {
            return response()->json(['message' => 'Áudio não encontrado.'], 404);
        }

        $size = filesize($path);
        $start = 0;
        $end = $size - 1;
        $status = 200;
        $headers = [
            'Accept-Ranges' => 'bytes',
            'Content-Type' => 'audio/mpeg',
            'Cache-Control' => 'public, max-age=3600',
        ];

        $range = $request->header('Range');
        if ($range !== null) {
            if (! preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $matches) || ($matches[1] === '' && $matches[2] === '')) {
                return response('', 416, ['Content-Range' => "bytes */{$size}", 'Accept-Ranges' => 'bytes']);
            }

            if ($matches[1] === '') {
                $suffixLength = (int) $matches[2];
                $start = max(0, $size - $suffixLength);
            } else {
                $start = (int) $matches[1];
                $end = $matches[2] === '' ? $size - 1 : min((int) $matches[2], $size - 1);
            }

            if ($start >= $size || $start > $end) {
                return response('', 416, ['Content-Range' => "bytes */{$size}", 'Accept-Ranges' => 'bytes']);
            }

            $status = 206;
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        $length = $end - $start + 1;
        $headers['Content-Length'] = (string) $length;

        return new StreamedResponse(function () use ($path, $start, $length) {
            $handle = fopen($path, 'rb');
            fseek($handle, $start);
            $remaining = $length;
            while ($remaining > 0 && ! feof($handle)) {
                $chunk = fread($handle, min(8192, $remaining));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                $remaining -= strlen($chunk);
                flush();
            }
            fclose($handle);
        }, $status, $headers);
    }
}
