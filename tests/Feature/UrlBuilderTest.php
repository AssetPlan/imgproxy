<?php

use Assetplan\Imgproxy\GravityType;
use Assetplan\Imgproxy\ResizingType;
use Assetplan\Imgproxy\UrlBuilder;

it('can generate plain url', function () {

    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('https://example.com/image.jpg')->insecure()->resize(100, 100, ResizingType::Fill)->getUrl();

    $this->assertEquals(getUrl().'/insecure/rs:fill:100:100/plain/https://example.com/image.jpg', $url);
});

it('can generate encoded url', function () {

    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('https://example.com/image.jpg')
        ->insecure()
        ->encode()
        ->resize(100, 100, ResizingType::Fill)
        ->getUrl();

    $base64Url = base64_encode('https://example.com/image.jpg');
    $base64Url = rtrim(strtr($base64Url, '+/', '-_'), '=');

    $this->assertEquals(getUrl().'/insecure/rs:fill:100:100/'.$base64Url.'.jpg', $url);
});

it('can generate signed url', function () {

    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $signedUrl = $builder->setImageUrl(getExampleImageUrl())
        ->resize(100, 100, ResizingType::Fill)
        ->getUrl();

    $this->assertMatchesRegularExpression('/^'.preg_quote(getUrl(), '/').'\/[^\/]+\/rs:fill:100:100\/plain\/https:\/\/example.com\/image.jpg$/', $signedUrl);
});

it('can change format to jpg when jfif', function(){
    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('https://example.com/image.jfif')
        ->insecure()
        ->encode()
        ->resize(100, 100, ResizingType::Fill)
        ->getUrl();

    $base64Url = base64_encode('https://example.com/image.jfif');
    $base64Url = rtrim(strtr($base64Url, '+/', '-_'), '=');

    $this->assertEquals(getUrl().'/insecure/rs:fill:100:100/'.$base64Url.'.jpg', $url);
});

it('can set the output format on encoded urls', function () {
    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('https://example.com/image.jpg')
        ->insecure()
        ->encode()
        ->resize(100, 100, ResizingType::Fill)
        ->format('webp')
        ->getUrl();

    $this->assertEquals(getUrl().'/insecure/rs:fill:100:100/'.encodeSource('https://example.com/image.jpg').'.webp', $url);
});

it('can set the output format on plain urls', function () {
    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('https://example.com/image.jpg')
        ->insecure()
        ->resize(100, 100, ResizingType::Fill)
        ->format('webp')
        ->getUrl();

    $this->assertEquals(getUrl().'/insecure/rs:fill:100:100/plain/https://example.com/image.jpg@webp', $url);
});

it('signs the path that includes the output format', function () {
    $source = 'https://example.com/image.jpg';

    $encoded = (new UrlBuilder(getUrl(), getKey(), getSalt()))->setImageUrl($source)
        ->resize(100, 100, ResizingType::Fill)
        ->gravity(GravityType::Center)
        ->encode()
        ->format('webp')
        ->getUrl();

    $path = '/rs:fill:100:100/g:ce/'.encodeSource($source).'.webp';
    $this->assertEquals(getUrl().'/'.signPath($path).$path, $encoded);

    $plain = (new UrlBuilder(getUrl(), getKey(), getSalt()))->setImageUrl($source)
        ->resize(100, 100, ResizingType::Fill)
        ->format('webp')
        ->getUrl();

    $path = '/rs:fill:100:100/plain/'.$source.'@webp';
    $this->assertEquals(getUrl().'/'.signPath($path).$path, $plain);
});

it('keeps urls built without a format identical to 0.0.3', function () {
    $source = 'https://example.com/image.jpg';

    $encoded = (new UrlBuilder(getUrl(), getKey(), getSalt()))->setImageUrl($source)
        ->resize(100, 100, ResizingType::Fill)
        ->gravity(GravityType::Center)
        ->encode()
        ->getUrl();

    $this->assertEquals(
        'https://imgproxy.example.com/bbl2FFWC5kMTj78bvZY2SS4GD5Mwt2cYgP1_tM7zQfY/rs:fill:100:100/g:ce/aHR0cHM6Ly9leGFtcGxlLmNvbS9pbWFnZS5qcGc.jpg',
        $encoded
    );

    $plain = (new UrlBuilder(getUrl(), getKey(), getSalt()))->setImageUrl($source)
        ->resize(100, 100, ResizingType::Fill)
        ->getUrl();

    $this->assertEquals(
        'https://imgproxy.example.com/Z0d9yeoT2AgS2M723rKLxW5nH3EPrBt2KfgdnnDttf4/rs:fill:100:100/plain/https://example.com/image.jpg',
        $plain
    );
});

it('prefers the output format over the jfif mapping', function () {
    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('https://example.com/image.jfif')
        ->insecure()
        ->encode()
        ->format('webp')
        ->getUrl();

    $this->assertEquals(getUrl().'/insecure/'.encodeSource('https://example.com/image.jfif').'.webp', $url);
});

it('omits the extension when the source has none and no format is set', function () {
    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('s3://bucket/some/key')
        ->insecure()
        ->encode()
        ->getUrl();

    $this->assertEquals(getUrl().'/insecure/'.encodeSource('s3://bucket/some/key'), $url);
});

it('applies the output format when the source has no extension', function () {
    $builder = new UrlBuilder(getUrl(), getKey(), getSalt());

    $url = $builder->setImageUrl('s3://bucket/some/key')
        ->insecure()
        ->encode()
        ->format('.webp')
        ->getUrl();

    $this->assertEquals(getUrl().'/insecure/'.encodeSource('s3://bucket/some/key').'.webp', $url);
});

function encodeSource(string $url): string
{
    return rtrim(strtr(base64_encode($url), '+/', '-_'), '=');
}

function signPath(string $path): string
{
    $signature = hash_hmac('sha256', pack('H*', getSalt()).$path, pack('H*', getKey()), true);

    return rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
}

function getExampleImageUrl(): string
{
    return 'https://example.com/image.jpg';
}

function getKey() : string
{
    return '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
}

function getSalt() : string
{
    return '0123456789abcdef0123456789abcdef';
}

function getUrl() : string {
    return 'https://imgproxy.example.com';
}
