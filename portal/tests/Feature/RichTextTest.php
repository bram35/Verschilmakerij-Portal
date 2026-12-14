<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\RichText;

test('normal formatting is kept', function () {
    $html = '<h2>Kop</h2><p><strong>vet</strong> <em>schuin</em> <u>onder</u> <s>door</s></p><ul><li>een</li></ul><ol><li>twee</li></ol><blockquote><p>citaat</p></blockquote><p>regel<br>regel</p>';

    expect(RichText::sanitize($html))->toBe($html);
});

test('dangerous html is removed', function (string $input, string $expected) {
    expect(RichText::sanitize($input))->toBe($expected);
})->with([
    'script' => ['<p>hoi</p><script>alert(1)</script>', '<p>hoi</p>'],
    'event handler' => ['<p onclick="alert(1)">hoi</p>', '<p>hoi</p>'],
    'img onerror' => ['<p>hoi<img src=x onerror=alert(1)></p>', '<p>hoi</p>'],
    'javascript link' => ['<p><a href="javascript:alert(1)">klik</a></p>', '<p>klik</p>'],
    'encoded javascript link' => ['<p><a href="&#106;avascript:alert(1)">klik</a></p>', '<p>klik</p>'],
    'data link' => ['<p><a href="data:text/html,x">klik</a></p>', '<p>klik</p>'],
    'style attribute' => ['<p style="color:red">hoi</p>', '<p>hoi</p>'],
    'iframe' => ['<iframe src="https://evil.example"></iframe><p>hoi</p>', '<p>hoi</p>'],
    'svg' => ['<svg onload=alert(1)><p>x</p></svg><p>hoi</p>', '<p>hoi</p>'],
    'unknown tag keeps text' => ['<div><span class="x">hoi</span></div>', 'hoi'],
    'escaped text stays escaped' => ['<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>', '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>'],
    'attribute breakout' => ['<p><a href="https://x.nl/&quot; onmouseover=&quot;alert(1)">x</a></p>', '<p><a href="https://x.nl/&quot; onmouseover=&quot;alert(1)" target="_blank" rel="noopener noreferrer nofollow">x</a></p>'],
]);

test('safe links get a new tab and are kept', function () {
    expect(RichText::sanitize('<p><a href="https://example.com" class="x">site</a></p>'))
        ->toBe('<p><a href="https://example.com" target="_blank" rel="noopener noreferrer nofollow">site</a></p>');
});

test('empty paragraphs at the end are removed', function () {
    expect(RichText::sanitize('<p>hoi</p><p></p><p></p>'))->toBe('<p>hoi</p>');
});

test('an empty editor is stored as no text', function () {
    expect(RichText::sanitize('<p></p>'))->toBeNull()
        ->and(RichText::sanitize('  '))->toBeNull();
});

test('plain text is turned into paragraphs', function () {
    expect(RichText::fromPlainText("Regel 1\nRegel 2\n\n<b>Nieuw</b>"))
        ->toBe('<p>Regel 1<br>Regel 2</p><p>&lt;b&gt;Nieuw&lt;/b&gt;</p>');
});

test('posts are cleaned when they are saved', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('posts.store'), [
        'title' => 'Test',
        'category_id' => Category::factory()->create()->id,
        'body' => '<p><strong>Belangrijk</strong></p><script>alert(1)</script>',
    ]);

    expect(Post::sole()->body)->toBe('<p><strong>Belangrijk</strong></p>');
});

test('the list shows a plain text preview', function () {
    Post::factory()->create(['body' => '<h2>Kop</h2><p>Tekst &amp; meer</p>']);

    $this->actingAs(User::factory()->create())->get(route('posts.index'))
        ->assertInertia(fn ($page) => $page->where('posts.data.0.excerpt', 'Kop Tekst & meer'));
});
