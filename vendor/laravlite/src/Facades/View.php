<?php

namespace LaravLite\Facades;

class View
{
    protected static $sections = [];
    protected static $sectionStack = [];
    protected static $pushStacks = [];

    public static function render(string $template, array $data = []): string
    {
        $path = base_path('resources/views/' . str_replace('.', '/', $template) . '.blade.php');
        if (!file_exists($path)) {
            $path = base_path('resources/views/' . str_replace('.', '/', $template) . '.php');
        }
        if (!file_exists($path)) {
            throw new \Exception("La vista '{$template}' no existe.");
        }

        extract($data);

        $content = file_get_contents($path);

        // 1. Procesar includes
        $content = self::compileIncludes($content);

        // 2. Procesar pushes y stacks (primero porque se usa en secciones/layout)
        $content = self::compilePushes($content);

        // 3. Procesar secciones y layouts
        $content = self::compileSections($content);

        // 4. Procesar stack para reemplazar @stack en layouts
        $content = self::compileStacks($content);

        // 5. Procesar echo {{ }} con htmlspecialchars
        $content = self::compileEchos($content);

        ob_start();
        eval('?>' . $content);
        return ob_get_clean();
    }

    protected static function compileIncludes(string $content): string
    {
        return preg_replace_callback('/@include\([\'"](.+)[\'"]\)/', function ($matches) {
            return self::render($matches[1]);
        }, $content);
    }

    protected static function compileEchos(string $content): string
    {
        return preg_replace('/{{\s*(.+?)\s*}}/', '<?= htmlspecialchars($1, ENT_QUOTES, \'UTF-8\') ?>', $content);
    }

    // Extraer y guardar contenido de los pushes
    protected static function compilePushes(string $content): string
    {
        $pattern = '/@push\([\'"](.+)[\'"]\)(.*?)@endpush/s';

        // Captura todos los pushes
        preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $stackName = $match[1];
            $pushContent = trim($match[2]);

            if (!isset(self::$pushStacks[$stackName])) {
                self::$pushStacks[$stackName] = '';
            }
            self::$pushStacks[$stackName] .= $pushContent . "\n";
        }

        // Remover pushes del contenido para que no se dupliquen
        return preg_replace($pattern, '', $content);
    }

    // Reemplazar @stack('nombre') por el contenido acumulado
    protected static function compileStacks(string $content): string
    {
        return preg_replace_callback('/@stack\([\'"](.+)[\'"]\)/', function ($matches) {
            $stackName = $matches[1];
            return self::$pushStacks[$stackName] ?? '';
        }, $content);
    }

    // Igual que antes, procesar secciones
    protected static function compileSections(string $content): string
    {
        if (preg_match('/@extends\([\'"](.+)[\'"]\)/', $content, $matches)) {
            $parent = $matches[1];
            $content = preg_replace('/@extends\([\'"].+[\'"]\)/', '', $content);
            self::parseSections($content);
            $layoutContent = self::render($parent);
            foreach (self::$sections as $name => $sectionContent) {
                $layoutContent = str_replace("@yield('{$name}')", $sectionContent, $layoutContent);
            }
            // Reemplazar stacks en layout también
            $layoutContent = self::compileStacks($layoutContent);
            self::$sections = [];
            self::$pushStacks = []; // Limpiar después de renderizar layout
            return $layoutContent;
        } else {
            $content = preg_replace('/@yield\([\'"](.+)[\'"]\)/', '', $content);
            $content = self::compileStacks($content);
            return $content;
        }
    }

    protected static function parseSections(string $content): void
    {
        $pattern = '/@section\([\'"](.+)[\'"]\)(.*?)@endsection/s';
        preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $name = $match[1];
            $sectionContent = trim($match[2]);
            self::$sections[$name] = $sectionContent;
        }
    }
}
