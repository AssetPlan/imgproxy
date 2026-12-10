# Getting Started

```bash
composer require assetplan/imgproxy
```

# Building the URL
```php
<?php

$key = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
$salt = '0123456789abcdef0123456789abcdef';

$builder = new Assetplan\Imgproxy\UrlBuilder('https://imgproxy.example.com', $key, $salt);

$url = $builder->setImageUrl('https://example.com/image.jpg')->insecure()->resize(100, 100, ResizingType::Fill)->getUrl();

// https://imgproxy.example.com/insecure/rs:fill:100:100/plain/https://example.com/image.jpg
```

# Output format
By default the output format is the one of the source image. Use `format()` to convert it:

```php
<?php

// Encoded URL: the format is appended as the extension
$url = $builder->setImageUrl('https://example.com/image.jpg')->resize(100, 100, ResizingType::Fill)->encode()->format('webp')->getUrl();

// https://imgproxy.example.com/{signature}/rs:fill:100:100/aHR0cHM6Ly9leGFtcGxlLmNvbS9pbWFnZS5qcGc.webp

// Plain URL: the format is appended as an @ suffix
$url = $builder->setImageUrl('https://example.com/image.jpg')->insecure()->resize(100, 100, ResizingType::Fill)->format('webp')->getUrl();

// https://imgproxy.example.com/insecure/rs:fill:100:100/plain/https://example.com/image.jpg@webp
```
