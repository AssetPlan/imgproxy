<?php

namespace Assetplan\Imgproxy;

class UrlBuilder
{
    protected string $originalUrl;

    protected bool $isInsecure = false;

    protected bool $resize = false;

    protected bool $gravity = false;

    protected bool $plain = true;

    protected $width;

    protected $height;

    protected $resizingType;

    protected $gravityType;

    protected ?string $format = null;

    public function __construct(
        protected string $imgproxyUrl,
        protected string $imgproxyKey,
        protected string $imgproxySalt
    ) {
    }

    public function setImageUrl(string $url)
    {
        $this->originalUrl = $url;

        return $this;
    }

    public function insecure()
    {
        $this->isInsecure = true;

        return $this;
    }

    public function encode()
    {
        $this->plain = false;

        return $this;
    }

    public function resize(int $width, int $height, ResizingType $resizingType)
    {
        $this->resize = true;
        $this->width = $width;
        $this->height = $height;

        $this->resizingType = $resizingType;

        return $this;
    }

    public function gravity(GravityType $gravityType)
    {
        $this->gravity = true;
        $this->gravityType = $gravityType;

        return $this;
    }

    /**
     * Output format imgproxy should convert the image to (e.g. "webp").
     * When not set, the source image extension is used.
     */
    public function format(string $extension)
    {
        $extension = ltrim(trim($extension), '.');

        $this->format = $extension === '' ? null : $extension;

        return $this;
    }

    public function getUrl(): string
    {

        if ($this->isInsecure) {
            return $this->buildUrlFromParts($this->baseUrl(), $this->insecurePath());
        }

        return $this->buildUrlFromParts($this->baseUrl(), $this->securePath());
    }

    protected function buildPath(string $pathOptions, string $url)
    {
        $pathOptions = trim($pathOptions, '/');
        $url = trim($url, '/');

        return '/' . $this->buildUrlFromParts($pathOptions, $url);
    }

    protected function insecurePath(): string
    {
        $signature = 'insecure';
        $options = $this->buildPathOptions();
        if ($this->plain) {
            return $this->buildUrlFromParts($signature, $this->buildPath($options, $this->plainUrl()));
        }

        return $this->buildUrlFromParts($signature, $this->buildPath($options, $this->encodedUrl()));
    }

    protected function securePath(): string
    {
        $options = $this->buildPathOptions();
        if ($this->plain) {
            $path = $this->buildPath($options, $this->plainUrl());
        } else {
            $path = $this->buildPath($options, $this->encodedUrl());
        }

        $signature = $this->sign($path);

        return $this->buildUrlFromParts($signature, $path);
    }

    protected function buildPathOptions(): string
    {
        $path = '';
        if ($this->resize) {
            $path = '/rs:' . $this->resizingType->value . ':' . $this->width . ':' . $this->height;
        }

        if ($this->gravity) {
            $path .= '/g:' . $this->gravityType->value;
        }

        return $path;
    }

    protected function plainUrl(): string
    {
        $plainUrl = 'plain/' . $this->originalUrl;

        if ($this->format === null) {
            return $plainUrl;
        }

        return $plainUrl . '@' . $this->format;
    }

    protected function encodedUrl()
    {
        $encodedUrl = rtrim(strtr(base64_encode($this->originalUrl), '+/', '-_'), '=');

        $extension = $this->format ?? $this->sourceExtension();

        if ($extension === null) {
            return $encodedUrl;
        }

        return $encodedUrl . '.' . $extension;
    }

    protected function sourceExtension(): ?string
    {
        $extension = pathinfo($this->originalUrl, PATHINFO_EXTENSION);

        if ($extension === '') {
            return null;
        }

        if ($extension === 'jfif') {
            return 'jpg';
        }

        return $extension;
    }

    protected function sign(string $path): string
    {
        $keyBin = pack('H*', $this->imgproxyKey);
        $saltBin = pack('H*', $this->imgproxySalt);

        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $saltBin . $path, $keyBin, true)), '+/', '-_'), '=');

        return $signature;
    }

    protected function buildUrlFromParts(...$parts): string
    {
        $parts = array_map(function ($part) {
            return trim($part, '/');
        }, $parts);

        return implode('/', $parts);
    }

    protected function baseUrl(): string
    {
        return $this->imgproxyUrl;
    }
}
