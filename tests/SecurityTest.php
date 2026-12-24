<?php

namespace DevTheorem\Handlebars\Test;

use DevTheorem\Handlebars\Handlebars;
use PHPUnit\Framework\TestCase;

class SecurityTest extends TestCase
{
    public function testPartialBlockCannotInjectRuntimeOptions(): void
    {
        $marker = 'marker-' . bin2hex(random_bytes(6));
        $payload = 'echo "' . $marker . '";';

        $template = <<<HBS
{{#*inline "a"}}{{> b partials=this}}{{/inline}}
{{#*inline "b"}}{{#> run o=this}}{{> evil}}{{/run}}{{/inline}}
{{#*inline "run"}}{{(@partial-block '$payload' o)}}{{/inline}}
{{> a evil="DevTheorem\\Handlebars\\Handlebars::template"}}
HBS;

        $error = null;
        ob_start();
        try {
            echo Handlebars::compile($template)(['name' => 'Jane']);
        } catch (\Throwable $e) {
            $error = $e;
        }
        $output = ob_get_clean();

        $this->assertIsString($output);
        $this->assertStringNotContainsString($marker, $output);
        $this->assertNotNull($error);
    }

    public function testNonClosurePartialIsRejected(): void
    {
        $template = Handlebars::compile('{{> evil}}');
        $options = [
            'partials' => [
                'evil' => 'DevTheorem\\Handlebars\\Handlebars::template',
            ],
        ];

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('The partial evil is not a compiled template');

        // Invoke through ReflectionFunction so static analysis permits testing an invalid runtime option.
        (new \ReflectionFunction($template))->invoke([], $options);
    }
}
