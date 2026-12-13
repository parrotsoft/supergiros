<?php

namespace Mlopez\Supergiros\Tests;

use Mlopez\Supergiros\Supergiros;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class SupergirosTest extends TestCase
{
    public function test_it_parses_the_current_results_table()
    {
        $data = $this->transform($this->fixture('apuestas.html'));

        $this->assertCount(3, $data);

        $this->assertSame([
            'loteria' => '5ta-ANTIOQUEÑITA MAÑANA',
            'fecha' => '2026-12-12',
            'resultados' => '73708',
            'serie' => '',
        ], $data[0]);

        $this->assertSame([
            'loteria' => 'SAMAN',
            'fecha' => '2026-12-12',
            'resultados' => '0587',
            'serie' => '003',
        ], $data[1]);

        $this->assertSame([
            'loteria' => 'SUPER ASTRO SOL',
            'fecha' => '2026-12-12',
            'resultados' => '7359',
            'serie' => 'ARI',
        ], $data[2]);
    }

    public function test_it_falls_back_to_the_legacy_layout()
    {
        $data = $this->transform($this->fixture('tabla-resultados.html'));

        $this->assertCount(3, $data);

        $this->assertSame([
            'loteria' => 'AST-LUN 21:50',
            'fecha' => '2022-05-13',
            'resultados' => '5588',
            'serie' => 'ARI',
        ], $data[0]);

        $this->assertSame('CHONTICO', $data[2]['loteria']);
        $this->assertSame('3907', $data[2]['resultados']);
    }

    public function test_it_returns_an_empty_array_when_there_is_no_html()
    {
        $this->assertSame([], $this->transform(''));
        $this->assertSame([], $this->transform('<html><body></body></html>'));
    }

    public function test_it_returns_an_empty_array_when_the_date_has_no_results()
    {
        $this->assertSame([], $this->transform($this->fixture('sin-resultados.html')));
    }

    private function transform($html)
    {
        $method = new ReflectionMethod(Supergiros::class, 'transform');

        if (PHP_VERSION_ID < 80100) {
            $method->setAccessible(true);
        }

        return $method->invoke(new Supergiros(), $html);
    }

    private function fixture($name)
    {
        return file_get_contents(__DIR__ . '/fixtures/' . $name);
    }
}
