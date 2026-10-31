<?php
namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class BladeComponentsTest extends TestCase
{
    public function test_hero_escapes_text_and_keeps_the_home_breadcrumb(): void
    {
        $html = Blade::render('<x-hero :titulo="$titulo" :migas="$migas" />', [
            'titulo' => '<script>alert(1)</script> & Hotel',
            'migas' => [['Inicio', ''], ['Restaurante', null]],
        ]);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; &amp; Hotel', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('&amp;lt;', $html);
        $this->assertStringContainsString('href="'.url('').'"', $html);
        $this->assertStringContainsString('<span class="actual">Restaurante</span>', $html);
    }

    public function test_carousel_handles_missing_single_and_multiple_photos(): void
    {
        $render = fn(array $fotos) => Blade::render('<x-carrusel :fotos="$fotos" alt="Habitación" />', compact('fotos'));
        $empty = $render([]);
        $this->assertStringContainsString('role="img"', $empty);
        $this->assertStringNotContainsString('carousel-control', $empty);
        $single = $render(['assets/img/uno.jpg']);
        $this->assertStringContainsString('assets/img/uno.jpg', $single);
        $this->assertStringNotContainsString('carousel-control', $single);
        $multiple = $render(['assets/img/uno.jpg', 'assets/img/dos.jpg']);
        $this->assertSame(1, substr_count($multiple, 'carousel-item active'));
        $this->assertStringContainsString('aria-label="Foto 2"', $multiple);
        $this->assertStringContainsString('data-bs-slide="next"', $multiple);
    }

    public function test_validation_feedback_stays_available_to_javascript_and_escapes_errors(): void
    {
        $errors = new ViewErrorBag;
        view()->share('errors', $errors);
        $empty = Blade::render('<x-error-campo campo="nombre" />', compact('errors'));
        $this->assertStringContainsString('data-error="nombre"', $empty);
        $this->assertStringNotContainsString('d-block', $empty);
        $errors->put('default', new MessageBag(['nombre' => '<b>Nombre requerido</b>']));
        $invalid = Blade::render('<x-error-campo campo="nombre" />', compact('errors'));
        $this->assertStringContainsString('invalid-feedback d-block', $invalid);
        $this->assertStringContainsString('&lt;b&gt;Nombre requerido&lt;/b&gt;', $invalid);
        $this->assertStringNotContainsString('<b>', $invalid);
    }
}
